@props(['status' => ''])

@php
    $key = strtolower(trim($status));

    $styles = [
        'disetujui'           => ['label' => 'DISETUJUI', 'class' => 'bg-emerald-300 text-emerald-800'],
        'diterima'            => ['label' => 'DISETUJUI', 'class' => 'bg-emerald-300 text-emerald-800'],
        'lunas'               => ['label' => 'LUNAS', 'class' => 'bg-emerald-300 text-emerald-800'],
        'tersedia'            => ['label' => 'TERSEDIA', 'class' => 'bg-emerald-100 text-emerald-800'],
        'aktif'               => ['label' => 'AKTIF', 'class' => 'bg-emerald-100 text-emerald-800'],
        'menunggu'            => ['label' => 'MENUNGGU', 'class' => 'bg-amber-100 text-yellow-800'],
        'menunggu verifikasi' => ['label' => 'MENUNGGU', 'class' => 'bg-amber-100 text-yellow-800'],
        'sebagian'            => ['label' => 'SEBAGIAN', 'class' => 'bg-amber-100 text-yellow-800'],
        'belum bayar'         => ['label' => 'BELUM BAYAR', 'class' => 'bg-neutral-200 text-neutral-700'],
        'ditolak'             => ['label' => 'DITOLAK', 'class' => 'bg-rose-100 text-rose-700'],
        'menunggak'           => ['label' => 'MENUNGGAK', 'class' => 'bg-rose-100 text-rose-700'],
        'terisi'              => ['label' => 'TERISI', 'class' => 'bg-neutral-200 text-neutral-800'],
        'nonaktif'            => ['label' => 'NONAKTIF', 'class' => 'bg-neutral-200 text-neutral-500'],
        'selesai'             => ['label' => 'SELESAI', 'class' => 'bg-neutral-200 text-neutral-700'],
        'belum dibayar'       => ['label' => 'BELUM DIBAYAR', 'class' => 'bg-rose-200 text-red-700'],
        'belum_bayar'         => ['label' => 'BELUM BAYAR', 'class' => 'bg-rose-200 text-red-700'],
        'menunggu_verifikasi' => ['label' => 'MENUNGGU', 'class' => 'bg-amber-100 text-yellow-800'],
    ];

    $badge = $styles[$key] ?? [
        'label' => $status !== '' ? strtoupper($status) : '-',
        'class' => 'bg-neutral-100 text-neutral-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold tracking-wide whitespace-nowrap ' . $badge['class']]) }}>
    {{ $badge['label'] }}
</span>