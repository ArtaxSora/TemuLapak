@extends('market.layout')
@push('styles')<link rel="stylesheet" href="/hero-carousel.css?v=2">@endpush
@section('content')
@php($hasSlides = isset($heroSlides) && $heroSlides->isNotEmpty())
<section class="hero{{ $hasSlides ? ' hero--carousel' : '' }}" @if($hasSlides) data-hero-carousel @endif>
    @if($hasSlides)
        <div class="hero-bg" aria-hidden="true">
            @foreach($heroSlides as $slide)
                <figure class="hero-slide{{ $loop->first ? ' is-active' : '' }}"
                    data-hero-slide
                    data-title="{{ $slide->nama_tempat }}"
                    data-location="{{ $slide->lokasi }}"
                    data-url="/tempat/{{ $slide->id_tempat }}">
                    <img src="{{ $slide->foto }}"
                        alt=""
                        loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        decoding="async"
                        @if($loop->first) fetchpriority="high" @endif
                        onerror="this.onerror=null;this.src='/media/imgPlaceholderFotoPemilikTempat.png'">
                </figure>
            @endforeach
        </div>
        <div class="hero-scrim" aria-hidden="true"></div>
    @endif
    <div class="wrap">
        <small class="hero-kicker">MARKETPLACE TEMPAT USAHA UNTUK UMKM</small>
        <h1>Temukan lapak yang tepat, mulai langkah usaha hebat.</h1>
        <p>Cari booth event, kios, dan ruko dengan biaya yang jelas dan aturan sewa yang mudah dipahami.</p>
        <form class="searchbar" action="/cari">
            <label>Lokasi<input name="lokasi" placeholder="Ketik kawasan atau kota"></label>
            <label>Jenis tempat<select name="jenis"><option value="">Semua jenis</option>@foreach(['BOOTH'=>'Booth Event','KIOS'=>'Kios','RUKO'=>'Ruko'] as $k=>$v)<option value="{{$k}}">{{$v}}</option>@endforeach</select></label>
            <label>Anggaran sewa<select name="max"><option value="">Pilih rentang harga</option>@foreach([1000000,3000000,7000000] as $v)<option value="{{$v}}">Maks. Rp {{number_format($v,0,',','.')}}</option>@endforeach</select></label>
            <button>Cari Lapak</button>
        </form>
        <div class="checks">
            @foreach(['Biaya tambahan ditampilkan di awal','Aturan sewa tertulis jelas','Listing diperiksa admin sebelum tayang'] as $v)
                <span>
                    @if($hasSlides)
                        <svg class="hero-check-icon" width="16" height="16" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M2.91667 7L5.83333 9.91667L11.0833 4.08333" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    @else
                        <img src="/media/imgIkonCheck.svg" alt="">
                    @endif
                    {{$v}}
                </span>
            @endforeach
        </div>
        @if($hasSlides)
            @php($firstSlide = $heroSlides->first())
            <div class="hero-bar">
                <a class="hero-credit" href="/tempat/{{ $firstSlide->id_tempat }}" data-hero-link>
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 14s5-4.4 5-8.2A5 5 0 1 0 3 5.8C3 9.6 8 14 8 14Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="8" cy="5.8" r="1.7" stroke="currentColor" stroke-width="1.5"/></svg>
                    <span data-hero-caption>{{ $firstSlide->nama_tempat }} · {{ $firstSlide->lokasi }}</span>
                </a>
                @if($heroSlides->count() > 1)
                    <div class="hero-controls">
                        <div class="hero-dots" role="tablist" aria-label="Pilih foto latar lapak">
                            @foreach($heroSlides as $slide)
                                <button type="button"
                                    class="hero-dot{{ $loop->first ? ' is-active' : '' }}"
                                    data-hero-dot="{{ $loop->index }}"
                                    aria-label="Tampilkan foto {{ $loop->iteration }}: {{ $slide->nama_tempat }}"
                                    aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
                            @endforeach
                        </div>
                        <div class="hero-nav-btns">
                            <button type="button" class="hero-arrow" data-hero-prev aria-label="Foto sebelumnya">
                                <svg width="15" height="15" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3.5 5.5 8 10 12.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <button type="button" class="hero-arrow" data-hero-next aria-label="Foto berikutnya">
                                <svg width="15" height="15" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3.5 10.5 8 6 12.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
<section class="category-band"><div class="frame section"><h2>Pilih jenis tempat</h2><p>Mulai dari jenis tempat yang paling cocok dengan usaha Anda.</p><div class="grid">@foreach(['Booth'=>'Booth Event','Kios'=>'Kios','Ruko'=>'Ruko'] as $k=>$v)<a class="category" href="/cari?jenis={{strtoupper($k)}}"><img src="/media/imgIkon{{$k}}.svg" alt=""><h3>{{$v}}</h3><p>{{match($k){'Booth'=>'Lapak sementara untuk bazar, festival, dan pasar kuliner.','Kios'=>'Kios kecil di area pasar, kampus, atau pusat keramaian.',default=>'Ruang usaha tetap untuk berjualan jangka lebih panjang.'} }}</p><span>Lihat {{$v}} →</span></a>@endforeach</div></div></section>
<section class="featured"><div class="frame section"><div class="row"><div><h2>Pilihan lapak untuk Anda</h2><p>Temukan tempat yang sesuai dengan usaha Anda.</p></div><a class="btn secondary" href="/cari">Lihat Semua Lapak</a></div>@include('market.cards')</div></section>
<section class="how-band" id="cara"><div class="frame section"><h2>Cara sewa dalam tiga langkah</h2><div class="grid">@foreach([['Cari','Pilih jenis tempat, lokasi, dan anggaran sewa Anda.','Search'],['Cek detail','Lihat kondisi tempat, rincian biaya, dan aturan sewa.','File'],['Ajukan booking','Pilih tanggal, kirim pengajuan, lalu tunggu konfirmasi pemilik.','Calendar']] as [$title,$desc,$icon])<article class="panel"><img src="/media/imgIkon{{$icon}}.svg" alt=""><small>LANGKAH {{$loop->iteration}}</small><h3>{{$title}}</h3><p>{{$desc}}</p></article>@endforeach</div></div></section>
<section class="cta-band"><div class="frame ownercta"><div><small>UNTUK PEMILIK TEMPAT</small><h2>Punya booth, kios, atau ruko yang ingin disewakan?</h2><p>Tayangkan tempat Anda dengan harga dan aturan sewa yang jelas, lalu kelola pengajuan booking dari satu tempat.</p><a class="btn" href="{{auth()->check()?'/pemilik/tempat/baru':'/daftar?peran=PEMILIK'}}">Daftarkan Tempat</a> <a class="btn secondary" href="#cara">Pelajari Caranya</a></div><img src="/media/imgPlaceholderFotoPemilikTempat.png" alt="Pemilik tempat usaha"></div></section>
@if($hasSlides)<script defer src="/hero-carousel.js?v=1"></script>@endif
@endsection
