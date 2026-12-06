<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ListingPhotos
{
    public const MAX_KILOBYTES = 10240;

    private static function prefix(): string
    {
        return config('lapak.supabase_url').'/storage/v1/object/public/'.rawurlencode(config('lapak.photo_bucket')).'/';
    }

    private static function request()
    {
        if (! str_starts_with(config('lapak.supabase_url'), 'https://') || ! config('lapak.supabase_key')) {
            throw new RuntimeException('Konfigurasi penyimpanan foto belum lengkap.');
        }

        return Http::withToken(config('lapak.supabase_key'))->withHeaders(['apikey' => config('lapak.supabase_key')])->connectTimeout(5)->timeout(20)->withoutRedirecting();
    }

    public static function store(UploadedFile $file): string
    {
        $name = $file->hashName();
        if (config('lapak.photo_storage') === 'local') {
            $file->move(public_path('uploads/lapak'), $name);

            return '/uploads/lapak/'.$name;
        }
        if (config('lapak.photo_storage') !== 'supabase') {
            throw new RuntimeException('Penyimpanan foto tidak dikenali.');
        }
        $path = 'lapak/'.$name;
        $response = self::request()->withHeaders(['x-upsert' => 'false'])
            ->withBody(file_get_contents($file->getRealPath()), $file->getMimeType())
            ->post(config('lapak.supabase_url').'/storage/v1/object/'.rawurlencode(config('lapak.photo_bucket')).'/'.$path);
        if (! $response->successful()) {
            throw new RuntimeException('Unggah foto gagal. Silakan coba lagi.');
        }

        return self::prefix().$path;
    }

    private static function remotePath(string $url): ?string
    {
        if (! config('lapak.supabase_url') || ! str_starts_with($url, self::prefix())) {
            return null;
        }
        $path = substr($url, strlen(self::prefix()));

        return preg_match('~^lapak/[a-zA-Z0-9_-]+\.(jpg|jpeg|png)$~D', $path) ? $path : null;
    }

    public static function signedUpload(string $extension): array
    {
        $path = 'lapak/direct_'.Str::uuid().'.'.$extension;
        $endpoint = '/storage/v1/object/upload/sign/'.rawurlencode(config('lapak.photo_bucket')).'/'.$path;
        $response = self::request()->withHeaders(['x-upsert' => 'false'])
            ->post(config('lapak.supabase_url').$endpoint, []);
        $token = $response->json('token');
        // The REST API may return the token inside the signed URL instead.
        if (! is_string($token)) {
            parse_str(parse_url((string) $response->json('url'), PHP_URL_QUERY) ?? '', $query);
            $token = $query['token'] ?? null;
        }
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('Tautan unggah foto tidak bisa dibuat. Silakan coba lagi.');
        }

        return [self::prefix().$path, config('lapak.supabase_url').$endpoint.'?token='.rawurlencode($token)];
    }

    public static function validatePendingUpload(string $url): bool
    {
        $path = self::remotePath($url);
        if ($path === null || ! str_starts_with($path, 'lapak/direct_')) {
            return true;
        }

        $response = self::request()->get(config('lapak.supabase_url').'/storage/v1/object/authenticated/'.rawurlencode(config('lapak.photo_bucket')).'/'.$path);
        if (! $response->successful() || strlen($response->body()) > self::MAX_KILOBYTES * 1024) {
            return false;
        }

        $expected = str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg';
        $image = @getimagesizefromstring($response->body());

        return ($image['mime'] ?? null) === $expected
            && trim(explode(';', (string) $response->header('Content-Type'))[0]) === $expected;
    }

    public static function readable(string $url): bool
    {
        if (self::remotePath($url) !== null) {
            try {
                $response = Http::connectTimeout(3)->timeout(8)->withoutRedirecting()->head($url);

                return $response->successful() && str_starts_with((string) $response->header('Content-Type'), 'image/');
            } catch (Throwable) {
                return false;
            }
        }
        $root = realpath(public_path());
        $path = realpath(public_path(ltrim($url, '/')));

        return $path && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path) && (bool) @getimagesize($path);
    }

    public static function delete(string $url): bool
    {
        try {
            if (($path = self::remotePath($url)) !== null) {
                $response = self::request()->delete(config('lapak.supabase_url').'/storage/v1/object/'.rawurlencode(config('lapak.photo_bucket')), ['prefixes' => [$path]]);
                if (! $response->successful()) {
                    report(new RuntimeException('Penghapusan foto dari storage belum berhasil.'));
                }

                return $response->successful();
            } elseif (preg_match('~^/uploads/lapak/[a-zA-Z0-9_-]+\.(jpg|jpeg|png)$~D', $url)) {
                $path = public_path(ltrim($url, '/'));

                return ! is_file($path) || @unlink($path);
            }
        } catch (Throwable) {
            report(new RuntimeException('Penyimpanan foto tidak dapat dihubungi saat penghapusan.'));
        }

        return false;
    }
}
