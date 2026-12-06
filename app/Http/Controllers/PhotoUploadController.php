<?php

namespace App\Http\Controllers;

use App\Models\PendingPhoto;
use App\Models\User;
use App\Support\ListingPhotos;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PhotoUploadController extends Controller
{
    public function store(Request $request)
    {
        $direct = ! $request->hasFile('foto') && $request->has('extension');
        abort_if($direct && config('lapak.photo_storage') !== 'supabase', 404);
        $request->validate($direct
            ? ['extension' => 'required|in:jpg,png']
            : ['foto' => 'required|image|mimes:jpg,jpeg,png|max:'.ListingPhotos::MAX_KILOBYTES]);
        PendingPhoto::pruneExpired();
        $url = null;
        $uploadUrl = null;
        try {
            $photo = PendingPhoto::resolveConnection()->transaction(function () use ($request, $direct, &$url, &$uploadUrl) {
                User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                if (PendingPhoto::where('user_id', $request->user()->id)->count() >= 32) {
                    throw ValidationException::withMessages(['foto' => 'Terlalu banyak unggahan sementara. Coba lagi nanti.']);
                }
                if ($direct) {
                    [$url, $uploadUrl] = ListingPhotos::signedUpload($request->input('extension'));
                } else {
                    $url = ListingPhotos::store($request->file('foto'));
                }

                // Keep the record until the signed upload URL can no longer be used.
                return PendingPhoto::create(['user_id' => $request->user()->id, 'url' => $url, 'expires_at' => now()->addMinutes($direct ? 125 : 60)]);
            });
        } catch (\Throwable $exception) {
            if ($url) {
                ListingPhotos::delete($url);
            }
            throw $exception;
        }

        return response()->json(['id' => $photo->id, 'upload_url' => $uploadUrl], 201);
    }

    public function cleanup(Request $request)
    {
        $secret = (string) config('lapak.cleanup_secret');
        abort_unless($secret !== '' && hash_equals($secret, (string) $request->bearerToken()), 403);

        return response()->json(['removed' => PendingPhoto::pruneExpired()]);
    }
}
