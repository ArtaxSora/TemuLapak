<?php

use App\Models\Booking;
use App\Models\Notifikasi;
use App\Models\Tempat;
use App\Models\User;

test('owners and tenants can only process their own pending bookings', function () {
    $this->seed();
    $owner = User::where('peran', 'PEMILIK')->firstOrFail();
    $tenant = User::where('peran', 'PENYEWA')->firstOrFail();
    $item = Tempat::query()->first();
    $otherOwner = User::factory()->create(['peran' => 'PEMILIK'])->refresh();
    $dates = ['tanggal_mulai' => now()->addDay()->toDateString(), 'tanggal_selesai' => now()->addDays(3)->toDateString()];
    $this->actingAs($tenant)->post('/tempat/'.$item->id_tempat.'/booking', $dates)->assertSessionHasNoErrors();
    $bid = Booking::query()->value('id_booking');
    $this->actingAs($otherOwner)->post("/pemilik/booking/$bid/keputusan", ['status' => 'DIKONFIRMASI'])->assertForbidden();
    $this->get('/pemilik/tempat/'.$item->id_tempat.'/edit')->assertNotFound();
    $this->actingAs($owner)->get('/pemilik/booking/'.$bid)->assertOk();
    $this->post("/pemilik/booking/$bid/keputusan", ['status' => 'DITOLAK'])->assertSessionHasErrors('alasan');
    $this->post("/pemilik/booking/$bid/keputusan", ['status' => 'DITOLAK', 'alasan' => 'Renovasi'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('notifikasi', ['id_penerima' => $tenant->id, 'judul' => 'Booking ditolak']);
    $this->assertDatabaseHas('tempat', ['id_tempat' => $item->id_tempat, 'status_tempat' => 'TERSEDIA']);
    $this->actingAs($tenant)->post('/tempat/'.$item->id_tempat.'/booking', $dates)->assertSessionHasNoErrors();
    $next = Booking::query()->max('id_booking');
    $this->post("/booking/$next/batal")->assertSessionHasNoErrors();
    $this->assertDatabaseHas('booking', ['id_booking' => $next, 'status_booking' => 'DIBATALKAN']);
    $this->post('/notifikasi/baca')->assertSessionHasNoErrors();
    expect(Notifikasi::query()->where('id_penerima', $tenant->id)->whereNull('dibaca_pada')->count())->toBe(0);
    $this->actingAs($owner)->post("/pemilik/booking/$next/keputusan", ['status' => 'DIKONFIRMASI'])->assertSessionHasErrors('booking');
});

test('only the tenant can open a payment message for a confirmed booking', function () {
    $this->seed();
    $item = Tempat::query()->firstOrFail();
    $owner = $item->pemilik;
    $owner->forceFill(['no_telepon' => '0812-3456-7890'])->save();
    $tenant = User::where('peran', 'PENYEWA')->firstOrFail();
    $start = now('Asia/Jakarta')->addDays(2)->toDateString();
    $booking = Booking::create([
        'id_tempat' => $item->id_tempat,
        'id_penyewa' => $tenant->id,
        'tanggal_mulai' => $start,
        'tanggal_selesai' => $start,
        'status_booking' => 'MENUNGGU_KONFIRMASI',
        'ringkasan_sewa' => ['harga' => 125000, 'satuan' => 'hari'],
    ]);

    $this->actingAs($tenant)->get('/booking')->assertOk()->assertDontSee('wa.me');
    $this->actingAs($owner)->post("/pemilik/booking/{$booking->id_booking}/keputusan", ['status' => 'DIKONFIRMASI'])
        ->assertSessionHasNoErrors();

    $page = $this->actingAs($tenant)->get('/booking')->assertOk()->assertSee('Konfirmasi pembayaran via WhatsApp');
    expect(preg_match('~href="(https://wa\.me/6281234567890\?text=[^"]+)"~', $page->getContent(), $link))->toBe(1);
    expect(rawurldecode($link[1]))->toContain(
        'Booking #'.$booking->id_booking,
        'Nama penyewa: '.$tenant->name,
        'Tempat: '.$item->nama_tempat,
        'Periode sewa:',
        'Durasi: 1 hari',
        'Estimasi total: Rp 125.000',
    );
    $this->actingAs($owner)->get('/pemilik/booking')->assertOk()->assertDontSee('wa.me');
    $otherTenant = User::factory()->create(['peran' => 'PENYEWA'])->refresh();
    $this->actingAs($otherTenant)->get('/booking')->assertOk()->assertDontSee('wa.me');
    $owner->forceFill(['no_telepon' => '0000000000'])->save();
    $this->actingAs($tenant)->get('/booking')->assertOk()
        ->assertSee('Nomor WhatsApp pemilik belum tersedia.')->assertDontSee('wa.me');
});

test('only the listing owner can confirm payment and repeated requests preserve the timestamp', function () {
    $this->seed();
    $item = Tempat::query()->firstOrFail();
    $owner = $item->pemilik;
    $owner->forceFill(['no_telepon' => '081234567890'])->save();
    $tenant = User::where('peran', 'PENYEWA')->firstOrFail();
    $otherOwner = User::factory()->create(['peran' => 'PEMILIK'])->refresh();
    $day = now('Asia/Jakarta')->addDays(2)->toDateString();
    $booking = Booking::create([
        'id_tempat' => $item->id_tempat,
        'id_penyewa' => $tenant->id,
        'tanggal_mulai' => $day,
        'tanggal_selesai' => $day,
        'status_booking' => 'MENUNGGU_KONFIRMASI',
    ]);
    $path = "/pemilik/booking/{$booking->id_booking}/pembayaran";

    $this->actingAs($owner)->post($path)->assertSessionHasErrors('booking');
    $this->assertNull($booking->fresh()->pembayaran_dikonfirmasi_pada);
    $this->post("/pemilik/booking/{$booking->id_booking}/keputusan", ['status' => 'DIKONFIRMASI'])->assertSessionHasNoErrors();
    $this->get('/pemilik/booking')->assertSee('Tandai sudah dibayar')->assertSee('Menunggu pembayaran');
    $this->actingAs($tenant)->post($path)->assertForbidden();
    $this->get('/booking')->assertSee('Menunggu pembayaran')->assertSee('wa.me')->assertDontSee('Tandai sudah dibayar');
    $this->actingAs($otherOwner)->post($path)->assertNotFound();

    $this->actingAs($owner)->post($path)->assertSessionHasNoErrors();
    $paid = $booking->fresh();
    $this->assertNotNull($paid->pembayaran_dikonfirmasi_pada);
    $this->assertSame('DIKONFIRMASI', $paid->status_booking);
    $this->travel(1)->minutes();
    $this->post($path)->assertSessionHasNoErrors();
    $this->assertTrue($paid->pembayaran_dikonfirmasi_pada->equalTo($booking->fresh()->pembayaran_dikonfirmasi_pada));
    $this->get('/pemilik/booking')->assertSee('Sudah dibayar')->assertDontSee('Tandai sudah dibayar');
    $this->actingAs($tenant)->get('/booking')->assertSee('Sudah dibayar')->assertSee('WIB')->assertDontSee('wa.me');
    $this->get("/booking/{$booking->id_booking}")->assertSee('Sudah dibayar');
});
