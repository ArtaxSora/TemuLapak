<?php

use App\Models\PendingPhoto;
use App\Models\Tempat;
use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['lapak.photo_storage' => 'supabase', 'lapak.supabase_url' => 'https://example.supabase.co', 'lapak.supabase_key' => 'test-key']);
    Http::preventStrayRequests();
    Http::fake(['https://example.supabase.co/*' => Http::response('image', 200, ['Content-Type' => 'image/png'])]);
});

test('eight separate photo uploads attach to one listing and cannot be reused', function () {
    $this->seed();
    $place = Tempat::with('rules', 'photos')->firstOrFail();
    $this->actingAs($place->pemilik);
    $ids = [];
    for ($i = 0; $i < 8; $i++) {
        $image = UploadedFile::fake()->createWithContent('lapak.png', file_get_contents(public_path('media/imgFoto.png')));
        $ids[] = $this->postJson('/pemilik/foto-sementara', ['foto' => $image])->assertCreated()->json('id');
    }
    $data = $place->only(['nama_tempat', 'jenis_tempat', 'lokasi', 'satuan_harga', 'kondisi_tempat', 'harga_sewa'])
        + $place->rules->only(['durasi_minimal', 'perpanjangan', 'sistem_pembayaran', 'ketentuan_pembatalan', 'denda_keterlambatan'])
        + ['uploaded_photos' => $ids, 'hapus' => $place->photos->pluck('id_foto')->all()];
    $this->postJson('/pemilik/tempat/'.$place->id_tempat, $data)->assertRedirect('/pemilik/tempat');
    expect($place->photos()->count())->toBe(8)->and(PendingPhoto::count())->toBe(0);
    $this->postJson('/pemilik/tempat/'.$place->id_tempat, $data)->assertUnprocessable()->assertJsonValidationErrors('uploaded_photos');
});

test('other owners and expired tokens cannot claim a pending upload', function () {
    $this->seed();
    $place = Tempat::with('rules')->firstOrFail();
    $owner = User::factory()->create(['peran' => 'PEMILIK']);
    $pending = PendingPhoto::create(['user_id' => $owner->id, 'url' => 'https://example.supabase.co/storage/v1/object/public/lapak-photos/lapak/test.png', 'expires_at' => now()->addHour()]);
    $data = $place->only(['nama_tempat', 'jenis_tempat', 'lokasi', 'satuan_harga', 'kondisi_tempat', 'harga_sewa'])
        + $place->rules->only(['durasi_minimal', 'perpanjangan', 'sistem_pembayaran', 'ketentuan_pembatalan', 'denda_keterlambatan'])
        + ['uploaded_photos' => [$pending->id]];
    $this->actingAs($place->pemilik)->postJson('/pemilik/tempat/'.$place->id_tempat, $data)->assertUnprocessable()->assertJsonValidationErrors('uploaded_photos');
    $pending->update(['user_id' => $place->id_pemilik, 'expires_at' => now()->subMinute()]);
    $this->postJson('/pemilik/tempat/'.$place->id_tempat, $data)->assertUnprocessable()->assertJsonValidationErrors('uploaded_photos');
    expect(PendingPhoto::count())->toBe(1);
});

test('upload rejects non owners and invalid files', function () {
    $tenant = User::factory()->create(['peran' => 'PENYEWA', 'aktif' => true]);
    $this->actingAs($tenant)->postJson('/pemilik/foto-sementara')->assertForbidden();
    $owner = User::factory()->create(['peran' => 'PEMILIK', 'aktif' => true]);
    $this->actingAs($owner)->postJson('/pemilik/foto-sementara', ['foto' => UploadedFile::fake()->create('fake.png', 10, 'text/plain')])->assertUnprocessable();
    Http::assertNothingSent();
});

test('a signed upload must contain a valid photo before it can be attached', function () {
    $this->seed();
    $place = Tempat::with('rules')->firstOrFail();
    $this->actingAs($place->pemilik);
    $image = null;
    Http::swap(new Factory);
    Http::fake([
        '*/object/upload/sign/*' => Http::response(['url' => '/object/upload/sign/test?token=test-token']),
        '*/object/authenticated/*' => function () use (&$image) {
            return $image === null ? Http::response('', 404) : Http::response($image, 200, ['Content-Type' => 'image/png']);
        },
    ]);
    $response = $this->postJson('/pemilik/foto-sementara', ['extension' => 'png'])->assertCreated();
    expect($response->json('upload_url'))->toStartWith('https://example.supabase.co/storage/v1/object/upload/sign/')
        ->toEndWith('?token=test-token');
    $id = $response->json('id');
    $data = $place->only(['nama_tempat', 'jenis_tempat', 'lokasi', 'satuan_harga', 'kondisi_tempat', 'harga_sewa'])
        + $place->rules->only(['durasi_minimal', 'perpanjangan', 'sistem_pembayaran', 'ketentuan_pembatalan', 'denda_keterlambatan'])
        + ['uploaded_photos' => [$id]];
    $path = '/pemilik/tempat/'.$place->id_tempat;
    $this->postJson($path, $data)->assertUnprocessable()->assertJsonValidationErrors('uploaded_photos');
    $image = 'not an image';
    $this->postJson($path, $data)->assertUnprocessable()->assertJsonValidationErrors('uploaded_photos');
    $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l2sAAAAASUVORK5CYII=');
    $this->postJson($path, $data)->assertRedirect('/pemilik/tempat');
    expect($place->photos()->count())->toBe(2)->and(PendingPhoto::find($id))->toBeNull();
});

test('cleanup is authenticated and retains records when remote deletion fails', function () {
    $owner = User::factory()->create(['peran' => 'PEMILIK']);
    $pending = PendingPhoto::create(['user_id' => $owner->id, 'url' => 'https://example.supabase.co/storage/v1/object/public/lapak-photos/lapak/test.png', 'expires_at' => now()->subHour()]);
    config(['lapak.cleanup_secret' => 'cleanup-test']);
    $this->getJson('/internal/cleanup-photos')->assertForbidden();
    Http::swap(new Factory);
    Http::fake(['*' => Http::response('', 503)]);
    $this->withToken('cleanup-test')->getJson('/internal/cleanup-photos')->assertOk()->assertJson(['removed' => 0]);
    expect($pending->fresh())->not->toBeNull();
    Http::swap(new Factory);
    Http::fake(['*' => Http::response('', 200)]);
    $this->withToken('cleanup-test')->getJson('/internal/cleanup-photos')->assertOk()->assertJson(['removed' => 1]);
    expect($pending->fresh())->toBeNull();
});
