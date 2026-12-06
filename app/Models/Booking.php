<?php

namespace App\Models;

use App\Support\BookingEstimate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'id_tempat', 'id_penyewa', 'tanggal_mulai', 'tanggal_selesai', 'status_booking', 'catatan', 'alasan_penolakan', 'ringkasan_sewa',
    ];

    protected $table = 'booking';

    protected $primaryKey = 'id_booking';

    protected function casts(): array
    {
        return [
            'ringkasan_sewa' => 'array',
            'pembayaran_dikonfirmasi_pada' => 'immutable_datetime',
        ];
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->peran === 'PEMILIK') {
            return $query->whereHas('tempat', fn ($q) => $q->where('id_pemilik', $user->id));
        }

        return $query->where('id_penyewa', $user->id);
    }

    public function rentalEstimate(): array
    {
        $estimate = $this->costEstimate();

        return ['units' => $estimate['units'], 'unit' => $estimate['unit'], 'total' => $estimate['rental_total']];
    }

    public function costEstimate(): array
    {
        $terms = $this->ringkasan_sewa ?? $this->tempat->bookingTerms();

        return $terms['estimate'] ?? BookingEstimate::calculate($this->tanggal_mulai, $this->tanggal_selesai, $terms);
    }

    public function paymentWhatsAppUrl(): ?string
    {
        if ($this->status_booking !== 'DIKONFIRMASI' || $this->pembayaran_dikonfirmasi_pada) {
            return null;
        }

        $number = preg_replace('/[\s()-]/', '', (string) $this->tempat->pemilik?->no_telepon);
        $number = match (true) {
            str_starts_with($number, '+') => substr($number, 1),
            str_starts_with($number, '00') => substr($number, 2),
            str_starts_with($number, '08') => '62'.substr($number, 1),
            str_starts_with($number, '62') => $number,
            default => '',
        };
        if (! preg_match('/^[1-9][0-9]{9,14}$/D', $number)
            || (str_starts_with($number, '62') && ! preg_match('/^628[1-9][0-9]{7,10}$/D', $number))) {
            return null;
        }

        $estimate = $this->costEstimate();
        $start = CarbonImmutable::parse($this->tanggal_mulai)->format('d/m/Y');
        $end = CarbonImmutable::parse($this->tanggal_selesai)->format('d/m/Y');
        $duration = $estimate['days'].' hari';
        if ($estimate['unit'] !== 'hari') {
            $duration .= ' (tagihan '.$estimate['units'].' '.$estimate['unit'].')';
        }
        $total = 'Rp '.number_format($estimate['total'], 0, ',', '.');
        if ($estimate['unknown_usage'] ?? false) {
            $total .= ' (belum termasuk biaya pemakaian yang belum diperkirakan)';
        }
        $message = implode("\n", [
            'Halo, saya ingin mengonfirmasi pembayaran sewa untuk booking TemuLapak berikut.',
            '',
            'Booking #'.$this->id_booking,
            'Nama penyewa: '.$this->penyewa->name,
            'Tempat: '.$this->tempat->nama_tempat,
            'Periode sewa: '.$start.' s.d. '.$end,
            'Durasi: '.$duration,
            'Estimasi total: '.$total,
            '',
            'Mohon dicek ya. Terima kasih.',
        ]);

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    public function tempat(): BelongsTo
    {
        return $this->belongsTo(Tempat::class, 'id_tempat');
    }

    public function penyewa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penyewa');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_booking');
    }
}
