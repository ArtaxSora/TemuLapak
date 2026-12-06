@if($booking->status_booking === 'DIKONFIRMASI')
    @php($paidAt = $booking->pembayaran_dikonfirmasi_pada?->setTimezone('Asia/Jakarta')->locale('id'))
    <span class="payment-status">
        <span class="badge {{ $paidAt ? 'payment-paid' : '' }}">{{ $paidAt ? 'Sudah dibayar' : 'Menunggu pembayaran' }}</span>
        @if($paidAt)
            <time datetime="{{ $paidAt->toIso8601String() }}" class="payment-time">Dikonfirmasi {{ $paidAt->format('d/m/Y, H:i') }} WIB</time>
        @endif
    </span>
@endif
