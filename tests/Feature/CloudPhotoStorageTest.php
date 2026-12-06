<?php

use App\Support\ListingPhotos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

test('cloud photo storage uploads validates and deletes only configured bucket objects', function () {
    config(['lapak.photo_storage' => 'supabase', 'lapak.supabase_url' => 'https://example.supabase.co', 'lapak.supabase_key' => 'test-key', 'lapak.photo_bucket' => 'lapak-photos']);
    Http::preventStrayRequests();
    Http::fake(['https://example.supabase.co/*' => Http::response('image-bytes', 200, ['Content-Type' => 'image/png'])]);
    $file = UploadedFile::fake()->createWithContent('lapak.png', file_get_contents(public_path('media/imgFoto.png')));
    $url = ListingPhotos::store($file);
    expect($url)->toStartWith('https://example.supabase.co/storage/v1/object/public/lapak-photos/lapak/');
    Http::assertSent(fn ($request) => $request->method() === 'POST' && $request->hasHeader('Authorization', 'Bearer test-key') && $request->hasHeader('x-upsert', 'false'));
    expect(ListingPhotos::readable($url))->toBeTrue();
    ListingPhotos::delete($url);
    Http::assertSent(fn ($request) => $request->method() === 'DELETE' && $request['prefixes'][0] === 'lapak/'.$file->hashName());
    Http::fake();
    expect(ListingPhotos::readable('https://evil.example/lapak/test.png'))->toBeFalse();
    ListingPhotos::delete('https://evil.example/lapak/test.png');
    ListingPhotos::delete('https://example.supabase.co/storage/v1/object/public/lapak-photos/lapak/../../private.png');
    Http::assertNothingSent();
});

test('cloud upload failures do not return a saved url', function () {
    config(['lapak.photo_storage' => 'supabase', 'lapak.supabase_url' => 'https://example.supabase.co', 'lapak.supabase_key' => 'test-key', 'lapak.photo_bucket' => 'lapak-photos']);
    Http::fake(['*' => Http::response(['message' => 'denied'], 403)]);
    $file = UploadedFile::fake()->createWithContent('lapak.png', file_get_contents(public_path('media/imgFoto.png')));
    expect(fn () => ListingPhotos::store($file))->toThrow(RuntimeException::class, 'Unggah foto gagal');
});
