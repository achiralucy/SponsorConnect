@extends('layouts.app')

@section('title', 'Dashboard Panitia')

@section('content')
    <div class="page-head">
        <div>
            <h1>Halo, {{ auth()->user()->name }}!</h1>
            <p>Pantau pengajuanmu dan temukan sponsor untuk acara berikutnya.</p>
        </div>
        <a href="{{ route('panitia.sponsorships.index') }}" class="btn">Cari Sponsorship</a>
    </div>

    <section class="pn-stats" aria-label="Ringkasan pengajuan">
        <div class="card admin-stat">
            <span>Total Pengajuan</span>
            <strong>{{ $stats['total'] }}</strong>
        </div>
        <div class="card admin-stat">
            <span>Menunggu</span>
            <strong>{{ $stats['pending'] }}</strong>
        </div>
        <div class="card admin-stat">
            <span>Diterima</span>
            <strong>{{ $stats['diterima'] }}</strong>
        </div>
        <div class="card admin-stat">
            <span>Ditolak</span>
            <strong>{{ $stats['ditolak'] }}</strong>
        </div>
    </section>

    <section class="pn-section" aria-labelledby="pn-accepted-title">
        <div class="pn-section-head">
            <h2 id="pn-accepted-title">Pengajuan yang Disetujui</h2>
            @if ($stats['diterima'] > 0)
                <a href="{{ route('panitia.applications.index', ['status' => 'diterima']) }}">Lihat semua</a>
            @endif
        </div>

        <div class="card">
            @if ($accepted->isEmpty())
                <div class="empty">
                    <p>Belum ada pengajuan yang disetujui. Pengajuan yang diterima sponsor akan muncul di sini.</p>
                </div>
            @else
                <ul class="pn-accepted">
                    @foreach ($accepted as $item)
                        <li>
                            <div class="pn-accepted-main">
                                <a href="{{ route('panitia.applications.show', $item->id) }}">{{ $item->nama_event }}</a>
                                <div class="pn-muted">
                                    {{ $item->sponsorship->sponsor->nama_perusahaan ?? 'Sponsor' }}
                                    &middot; {{ $item->sponsorship->judul ?? '-' }}
                                </div>
                            </div>
                            <div class="pn-accepted-meta">
                                <span class="pn-muted">Acara {{ $item->tanggal_event->translatedFormat('d M Y') }}</span>
                                @include('panitia.partials.status-badge', ['status' => $item->status])
                                <a href="{{ route('panitia.applications.show', $item->id) }}" class="btn btn-outline btn-sm">Detail</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="pn-section" aria-labelledby="pn-open-title">
        <div class="pn-section-head">
            <h2 id="pn-open-title">Sponsorship Tersedia</h2>
            @if ($totalOpen > $sponsorships->count())
                <a href="{{ route('panitia.sponsorships.index') }}">Lihat semua ({{ $totalOpen }})</a>
            @endif
        </div>

        @if ($sponsorships->isEmpty())
            <div class="card empty">
                <p>Belum ada sponsorship yang dibuka. Cek lagi nanti ya.</p>
            </div>
        @else
            <div class="pn-grid">
                @foreach ($sponsorships as $item)
                    @include('panitia.partials.sponsorship-card', ['item' => $item])
                @endforeach
            </div>
        @endif
    </section>
@endsection