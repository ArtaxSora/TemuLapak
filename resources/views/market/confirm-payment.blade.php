@if($booking->status_booking === 'DIKONFIRMASI' && !$booking->pembayaran_dikonfirmasi_pada)
    <form method="post" action="{{ route('owner.booking.payment', $booking->id_booking) }}"
        data-confirm-title="Tandai pembayaran sudah diterima?"
        data-confirm-message="Pastikan dana sewa dari penyewa sudah benar-benar masuk sebelum menandai lunas."
        data-confirm-ok="Ya, tandai sudah dibayar"
        data-confirm-tone="primary">
        @csrf
        <button type="submit" class="secondary">Tandai sudah dibayar</button>
    </form>
@endif
