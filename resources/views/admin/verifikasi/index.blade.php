@php
    $label=['menunggu'=>'Menunggu verifikasi','diterima'=>'Disetujui','ditolak'=>'Ditolak','semua'=>'Pembayaran masuk'];
    $rp=fn($nilai)=>'Rp'.number_format((float)$nilai,0,',','.');
    $tgl=fn($nilai)=>date('d/m/Y',strtotime($nilai));
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi Pembayaran | Kost Putri Aisyah</title>
<link rel="stylesheet" href="{{ asset('verifikasi/admin.css') }}">
</head>
<body>
<header><strong>Kost Putri Aisyah</strong><span>Admin</span></header>
<main>
@if(!isset($item))
<h1>Verifikasi Pembayaran</h1>
<p>Ringkasan seluruh pengajuan pembayaran</p>
<nav>
@foreach($label as $key=>$teks)
<a class="{{ $status===$key?'aktif':'' }}" href="{{ route('verifikasi.index',['status'=>$key]) }}">{{ $teks }}<b>{{ $key==='semua'?$jumlah->sum():($jumlah[$key]??0) }}</b></a>
@endforeach
</nav>
<section>
<h2>Daftar Bukti Pembayaran</h2>
<form class="cari" method="get">
<input aria-label="Cari nama penghuni" placeholder="Cari nama penghuni" name="q" value="{{ $q }}" maxlength="100">
<select aria-label="Status" name="status">
@foreach($label as $key=>$teks)<option value="{{ $key }}" @selected($status===$key)>{{ $key==='semua'?'Semua':$teks }}</option>@endforeach
</select>
<button>Cari</button>
</form>
<div class="baris judul"><span>Penyewa</span><span>Unit</span><span>Periode sewa</span><span>Tgl. transfer</span><span>Nominal</span><span>Status</span><span>Tindakan</span></div>
@forelse($rows as $r)
<div class="baris">
<strong>{{ $r->nama }}</strong><span>{{ $r->kode }}</span>
<span>{{ $tgl($r->periode_mulai) }} – {{ $tgl($r->periode_akhir) }}</span>
<span><em>Transfer </em>{{ $tgl($r->tgl_transfer) }}</span>
<strong>{{ $rp($r->nominal) }}</strong>
<span class="badge {{ $r->status }}">{{ $label[$r->status] }}</span>
<a class="btn" href="{{ route('verifikasi.detail',$r->id) }}">{{ $r->status==='menunggu'?'Periksa':'Detail' }}</a>
</div>
@empty
<p>Belum ada pengajuan yang cocok dengan filter ini.</p>
@endforelse
<footer>
@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">← Sebelumnya</a>@endif
<span>{{ $rows->total() }} pengajuan</span>
@if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Berikutnya →</a>@endif
</footer></section>
@else
<a href="{{ route('verifikasi.index') }}">← Daftar pembayaran</a>
<h1>Tinjau bukti pembayaran</h1>
<p>{{ $item->kode }} · {{ $item->nama }} · Tagihan #{{ $item->tagihan_id }}</p>
@if(session('sukses'))<p class="badge diterima" role="status">{{ session('sukses') }}</p>@endif
@if($errors->any())<p class="badge ditolak" role="alert">{{ $errors->first() }}</p>@endif
<div class="panel">
<section>
<h2>Bukti transfer #{{ $item->id }}</h2>
@if($bukti)
@if(!str_ends_with(strtolower($bukti),'.pdf'))
<img src="{{ route('verifikasi.bukti',$item->id) }}" alt="Bukti transfer">
@else
<div class="dokumen"><strong>Bukti transfer · PDF</strong><p>Buka dokumen di tab baru untuk memeriksa nominal dan tanggal transfer.</p></div>
@endif
<a class="btn" href="{{ route('verifikasi.bukti',$item->id) }}" target="_blank" rel="noopener">Buka bukti ↗</a>
@elseif($item->status === 'menunggu')
<p>Bukti tidak tersedia. Pengajuan ini tidak dapat disetujui.</p>
@else
<p>Lampiran bukti transfer tidak tersedia.</p>
@endif
</section>
<section>
<span class="badge {{ $item->status }}">{{ $label[$item->status] }}</span>
<dl>
<dt>Periode</dt><dd>{{ $tgl($item->periode_mulai) }} – {{ $tgl($item->periode_akhir) }}</dd>
<dt>Tanggal transfer</dt><dd>{{ $tgl($item->tgl_transfer) }}</dd>
<dt>Bank / metode pembayaran</dt><dd>{{ filled($item->metode_pembayaran) ? $item->metode_pembayaran : 'Tidak tersedia' }}</dd>
<dt>Jatuh tempo</dt><dd>{{ $tgl($item->jatuh_tempo) }}</dd>
<dt>Total tagihan</dt><dd>{{ $rp($item->total) }}</dd>
<dt>Nominal transfer</dt><dd>{{ $rp($item->nominal) }}</dd>
</dl>
@if($item->status==='menunggu'||config('verifikasi.koreksi'))
<h2>{{ $item->status==='menunggu'?'Verifikasi pembayaran':'Koreksi keputusan' }}</h2>
<p>Cocokkan bukti dengan mutasi rekening. Pembayaran harus lunas sekaligus.</p>
<form method="post" action="{{ route('verifikasi.simpan',$item->id) }}">
@csrf
<input type="hidden" name="versi" value="{{ $versi }}">
<label for="alasan">{{ $item->status==='menunggu'?'Alasan penolakan (wajib jika ditolak)':'Alasan koreksi (wajib)' }}</label>
<textarea id="alasan" name="alasan" maxlength="500" @required($item->status!=='menunggu')>{{ old('alasan') }}</textarea>
<div class="aksi">
@if($item->status!=='ditolak')<button class="tolak" name="keputusan" value="ditolak">{{ $item->status==='menunggu'?'Tolak':'Koreksi menjadi ditolak' }}</button>@endif
@if($item->status!=='diterima')<button name="keputusan" value="diterima" @disabled(!$bukti || (string)$item->nominal!==(string)$item->total || $item->pengirim!=$item->penghuni_id)>{{ $item->status==='menunggu'?'Setujui':'Koreksi menjadi disetujui' }}</button>@endif
</div></form>
@else
<p>Koreksi belum diaktifkan.</p>
@endif
</section></div>
<section><h2>Riwayat verifikasi</h2>
@forelse($log as $l)
<article><strong>{{ $label[$l->status_awal] }} → {{ $label[$l->status_akhir] }}</strong>
<p>{{ $l->nama }} · @if($l->created_at)
    {{ \Illuminate\Support\Carbon::parse($l->created_at, 'UTC')->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
@else
    Waktu tidak tersedia
@endif</p>{{ $l->alasan }}</article>
@empty<p>Belum ada keputusan.</p>@endforelse
</section>
@endif
</main></body></html>
