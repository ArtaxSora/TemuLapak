@extends('market.layout')
@section('title',$item->nama_tempat)
@push('styles')
<link rel="stylesheet" href="/detail-simulator.css?v=1">
<script defer src="/detail-simulator.js?v=1"></script>
@endpush
@section('content')
@php($admin=auth()->user()?->peran==='ADMIN')
@include('market.pagehead',['heading'=>$admin?'Detail Verifikasi Listing':$item->nama_tempat,'description'=>($admin?$item->nama_tempat.' · ':'').ucfirst(strtolower($item->jenis_tempat)).' · '.$item->lokasi,'parent'=>$admin?'Antrean Verifikasi':'Cari Lapak','parentUrl'=>$admin?'/admin/verifikasi':'/cari'])
<div class="frame detail workarea"><div class="flow">
@if($admin)<section class="panel"><h2>Data pemilik</h2><b>{{$owner->name}}</b><p>{{$owner->email}} · {{$owner->no_telepon}}</p></section>@endif
<div class="panel"><h2>{{$admin?'Foto tempat':'Galeri foto'}}</h2><div class="gallery">@forelse($photos as $photo)<img src="{{$photo->url_foto}}" alt="{{$item->nama_tempat}}, foto {{$loop->iteration}}" onerror="this.onerror=null;this.src='/media/imgPlaceholderFotoPemilikTempat.png'">@empty<p>Belum ada foto tempat.</p>@endforelse</div></div>
<section class="panel"><h2>Deskripsi</h2><p>{{$item->deskripsi}}</p></section><section class="panel"><h2>Informasi tempat</h2><dl class="spec-list"><dt>Jenis tempat</dt><dd>{{$item->jenis_tempat}}</dd>@if($item->ukuran)<dt>Ukuran</dt><dd>{{$item->ukuran}}</dd>@endif <dt>Kondisi</dt><dd>{{$item->kondisi_tempat}}</dd><dt>Lokasi</dt><dd>{{$item->lokasi}}</dd>@if($item->alamat_lengkap)<dt>Alamat</dt><dd>{{$item->alamat_lengkap}}</dd>@endif</dl><h3>Fasilitas</h3><div class="actions">@forelse($facilities as $f)<span class="badge">{{$f->nama_fasilitas}}</span>@empty<p>Belum dicantumkan</p>@endforelse</div></section>
@if($admin)<section class="panel"><h2>Harga dan biaya tambahan</h2>@include('market.price-lines')</section>@endif
@include('market.rental-rules')
@unless($admin)<section class="panel"><h2>Informasi pemilik</h2><b>{{$owner->name}}</b><p>Pemilik tempat · <a href="tel:{{$owner->no_telepon}}">{{$owner->no_telepon}}</a></p></section><section class="panel"><h2>Ulasan penyewa @if($reviews->count()) · {{number_format($reviews->avg('rating'),1)}} / 5 @endif</h2>@forelse($reviews as $review)<p><b>{{$review->booking->penyewa->name}} · {{$review->rating}}/5</b><br>{{$review->komentar}}</p>@empty<p>Belum ada ulasan.</p>@endforelse</section>@endunless</div>
<aside class="panel stack detail-aside">@if($admin)<h2>Checklist kelengkapan</h2>@foreach(['Foto tempat'=>$photos->isNotEmpty(),'Informasi tempat'=>filled($item->kondisi_tempat),'Harga sewa'=>$item->harga_sewa>0,'Aturan sewa'=>filled($rules)] as $label=>$ready)<div>{{$ready?'✓':'–'}} {{$label}}</div>@endforeach
@if($item->status_verifikasi==='MENUNGGU')<form method="post" class="stack" action="/admin/verifikasi/{{$item->id_tempat}}">@csrf<label>Catatan untuk pemilik<textarea name="catatan">{{old('catatan')}}</textarea></label><button name="status" value="DISETUJUI" @disabled($photos->isEmpty() || !$rules)>Setujui listing</button><button class="secondary" name="status" value="DITOLAK" data-confirm-title="Tolak listing ini?" data-confirm-message="Pemilik tempat akan menerima catatan penolakan yang Anda tulis." data-confirm-ok="Ya, tolak listing" data-confirm-tone="danger">Tolak listing</button></form>@else<p>Status verifikasi · {{$item->status_verifikasi}}</p>@endif
@else
<div class="detail-aside-head"><h2>Rincian biaya</h2><span class="badge {{strtolower($item->status_tempat)}}">{{ucfirst(strtolower(str_replace('_',' ',$item->status_tempat)))}}</span></div>
@include('market.price-lines')
<section class="detail-sim" data-detail-simulator data-simulate-url="/tempat/{{$item->id_tempat}}/simulasi" aria-label="Simulasi biaya sewa">
    <div class="detail-sim-head">
        <h3>Simulasi biaya sewa</h3>
        @if($rules?->durasi_minimal)<small class="detail-sim-min">Min. {{$rules->durasi_minimal}}</small>@endif
    </div>
    <div class="detail-sim-dates">
        <label>Tanggal mulai<input name="sim_mulai" type="date" min="{{now('Asia/Jakarta')->toDateString()}}"></label>
        <label>Tanggal selesai<input name="sim_selesai" type="date" min="{{now('Asia/Jakarta')->toDateString()}}"></label>
    </div>
    <div class="detail-sim-status" data-sim-status role="status" aria-live="polite">
        <img src="/media/imgIkonCalendar.svg" alt="">
        <div class="detail-sim-status-body">
            <span data-sim-text>Pilih tanggal mulai dan selesai untuk melihat simulasi total biaya.</span>
            <div class="detail-sim-snaps" data-sim-snaps hidden></div>
        </div>
    </div>
    <div class="detail-sim-breakdown" data-sim-breakdown hidden>
        <dl class="detail-sim-lines" data-sim-lines></dl>
        <div class="detail-sim-total"><span>Estimasi total</span><strong data-sim-total>—</strong></div>
        <p class="detail-sim-note" data-sim-note></p>
    </div>
</section>
@if(!auth()->check() || auth()->user()->peran==='PENYEWA')@if($item->status_tempat==='TERSEDIA')<a class="btn" href="/tempat/{{$item->id_tempat}}/booking" data-book-link>Ajukan Booking</a>@else<button disabled>Tempat belum tersedia</button>@endif @endif @endif</aside></div>@endsection
