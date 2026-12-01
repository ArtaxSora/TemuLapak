@php
$user = auth()->user();
$role = $user?->peran;
$ownerLink = $user ? '/pemilik/tempat/baru' : '/daftar?peran=PEMILIK';
$unreadCount = $user ? $user->notifikasi()->whereNull('dibaca_pada')->count() : 0;
$hasUnread = $unreadCount > 0;
$recentNotifications = ($user && $role !== 'ADMIN')
    ? $user->notifikasi()->orderByDesc('id_notifikasi')->limit(3)->get()
    : collect();
$links = match($role) {
    'ADMIN' => ['/admin/verifikasi'=>'Antrean Verifikasi'],
    'PEMILIK' => ['/'=>'Beranda','/pemilik/tempat'=>'Tempat Saya','/pemilik/booking'=>'Booking Masuk'],
    'PENYEWA' => ['/'=>'Beranda','/cari'=>'Cari Lapak','/booking'=>'Booking Saya','/#cara'=>'Cara Sewa'],
    default => ['/'=>'Beranda','/cari'=>'Cari Lapak','/#cara'=>'Cara Sewa']
};
@endphp
<header class="sitehead" data-sitehead>
    <div class="frame nav">
        <div class="head-left">
            <a class="brand" href="/"><span class="brandmark"><img src="/media/imgIkonStore.svg" alt=""></span>TemuLapak</a>
            <nav class="desktop-nav" aria-label="Navigasi utama">
                @foreach($links as $url=>$label)
                    <a href="{{$url}}" @if(request()->getPathInfo()===$url) aria-current="page" @endif>{{$label}}</a>
                @endforeach
            </nav>
        </div>

        <div class="actions desktop-actions">
            @guest
                @unless(request()->is('masuk'))<a class="btn secondary" href="/masuk">Masuk / Daftar</a>@endunless
                @unless(request()->is('daftar'))<a class="btn" href="{{$ownerLink}}">Daftarkan Tempat</a>@endunless
            @else
                @if($role==='PEMILIK' && !request()->is('pemilik/tempat/baru'))<a class="btn" href="{{$ownerLink}}">Tambah Tempat</a>@endif
                @if($role!=='ADMIN')
                    <div class="notif-wrap" data-notif-wrap>
                        <button type="button" class="utility notif-trigger" data-notif-toggle aria-expanded="false" aria-controls="notif-dropdown-desktop">
                            <img src="/media/imgIkonBell.svg" alt="">Notifikasi @if($hasUnread)<span aria-label="Belum dibaca" class="unread"></span>@endif
                        </button>
                        @include('market.notif-dropdown', ['dropdownId' => 'notif-dropdown-desktop', 'recentNotifications' => $recentNotifications, 'unreadCount' => $unreadCount])
                    </div>
                @endif
                <details class="menu">
                    <summary class="account-link"><img src="/media/imgIkonUser.svg" alt=""><span>{{$user->name}}<small>{{ucfirst(strtolower($role))}}</small></span></summary>
                    <div>
                        <a href="/profil">Profil</a>
                        @if($role==='ADMIN')
                            <a href="/admin/pengguna">Kelola pengguna</a>
                            <a href="/notifikasi">Notifikasi</a>
                        @elseif($role==='PEMILIK')
                            <a href="/pemilik/laporan">Laporan booking</a>
                            <a href="/pemilik/ulasan">Ulasan tempat</a>
                        @endif
                    </div>
                </details>
                <form method="post" action="/keluar">@csrf<button class="secondary">Keluar</button></form>
            @endguest
        </div>

        <div class="mobile-triggers">
            @auth
                @if($role!=='ADMIN')
                    <div class="notif-wrap notif-wrap--mobile" data-notif-wrap>
                        <button type="button" class="mobile-icon-btn" data-notif-toggle aria-expanded="false" aria-controls="notif-dropdown-mobile" aria-label="Notifikasi{{ $hasUnread ? ' (ada yang belum dibaca)' : '' }}">
                            <img src="/media/imgIkonBell.svg" alt="">
                            @if($hasUnread)<span class="unread" aria-hidden="true"></span>@endif
                        </button>
                        @include('market.notif-dropdown', ['dropdownId' => 'notif-dropdown-mobile', 'recentNotifications' => $recentNotifications, 'unreadCount' => $unreadCount])
                    </div>
                @endif
            @endauth
            <button type="button" class="nav-burger" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav-panel" aria-label="Buka menu navigasi">
                <svg class="nav-burger-open" width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
                <svg class="nav-burger-close" width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="mobile-nav-backdrop" data-nav-backdrop hidden></div>
    <div id="mobile-nav-panel" class="mobile-nav-panel" data-nav-panel hidden>
        <div class="frame mobile-nav-inner">
            <nav class="mobile-nav-links" aria-label="Navigasi mobile">
                @foreach($links as $url=>$label)
                    <a href="{{$url}}" @if(request()->getPathInfo()===$url) aria-current="page" @endif>{{$label}}</a>
                @endforeach
            </nav>

            @guest
                <div class="mobile-nav-cta">
                    @unless(request()->is('masuk'))<a class="btn secondary" href="/masuk">Masuk / Daftar</a>@endunless
                    @unless(request()->is('daftar'))<a class="btn" href="{{$ownerLink}}">Daftarkan Tempat</a>@endunless
                </div>
            @else
                <div class="mobile-nav-account">
                    <div class="mobile-account-head">
                        <span class="mobile-account-avatar"><img src="/media/imgIkonUser.svg" alt=""></span>
                        <div>
                            <strong>{{$user->name}}</strong>
                            <small>{{ucfirst(strtolower($role))}}</small>
                        </div>
                    </div>
                    @if($role==='PEMILIK' && !request()->is('pemilik/tempat/baru'))
                        <a class="btn mobile-primary-cta" href="{{$ownerLink}}">Tambah Tempat</a>
                    @endif
                    <div class="mobile-account-links">
                        <a href="/profil" @if(request()->is('profil')) aria-current="page" @endif>Profil</a>
                        <a href="/notifikasi" @if(request()->is('notifikasi')) aria-current="page" @endif>Notifikasi @if($hasUnread)<span class="unread" aria-label="Belum dibaca"></span>@endif</a>
                        @if($role==='ADMIN')
                            <a href="/admin/pengguna" @if(request()->is('admin/pengguna')) aria-current="page" @endif>Kelola pengguna</a>
                        @elseif($role==='PEMILIK')
                            <a href="/pemilik/laporan" @if(request()->is('pemilik/laporan')) aria-current="page" @endif>Laporan booking</a>
                            <a href="/pemilik/ulasan" @if(request()->is('pemilik/ulasan')) aria-current="page" @endif>Ulasan tempat</a>
                        @endif
                    </div>
                    <form method="post" action="/keluar" class="mobile-logout">@csrf<button class="secondary">Keluar</button></form>
                </div>
            @endguest
        </div>
    </div>
</header>

<script>
{
    const header = document.querySelector('.sitehead');
    const updateHeaderHeight = () => {
        document.documentElement.style.setProperty('--header-height', header.offsetHeight + 'px');
    };
    updateHeaderHeight();
    new ResizeObserver(updateHeaderHeight).observe(header);
}
</script>
