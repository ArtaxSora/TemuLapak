<div id="{{ $dropdownId }}" class="notif-dropdown" data-notif-panel role="region" aria-label="Notifikasi terbaru" hidden>
    <div class="notif-head">
        <div class="notif-head-title">
            <strong>Notifikasi</strong>
            @if($unreadCount > 0)
                <span class="notif-count">{{ $unreadCount }} baru</span>
            @endif
        </div>
        @if($unreadCount > 0)
            <form method="post" action="/notifikasi/baca">
                @csrf
                <button type="submit" class="notif-mark-read">Tandai dibaca</button>
            </form>
        @endif
    </div>

    <div class="notif-list">
        @forelse($recentNotifications as $n)
            <a class="notif-item{{ $n->dibaca_pada ? '' : ' is-unread' }}" href="/notifikasi">
                <div class="notif-item-top">
                    <span class="notif-item-title">{{ $n->judul }}</span>
                    @unless($n->dibaca_pada)
                        <span class="notif-dot" aria-label="Belum dibaca"></span>
                    @endunless
                </div>
                @if(filled($n->isi))
                    <p class="notif-item-body">{{ $n->isi }}</p>
                @endif
                <time class="notif-item-time" datetime="{{ $n->created_at?->toIso8601String() }}">{{ $n->created_at?->setTimezone('Asia/Jakarta')->format('d/m/Y, H:i') }} WIB</time>
            </a>
        @empty
            <p class="notif-empty">Belum ada notifikasi.</p>
        @endforelse
    </div>

    <div class="notif-foot">
        <a class="notif-all" href="/notifikasi">Lihat semua notifikasi →</a>
    </div>
</div>
