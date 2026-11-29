@extends('layouts.app')

@section('title', 'Sponsorship Saya')

@section('content')
    <div class="page-head">
        <div>
            <h1>Halo, {{ auth()->user()->name }}!</h1>
            <p>Pantau sponsorship yang kamu buka dan pengajuan dari panitia.</p>
        </div>
        <a href="{{ route('sponsor.sponsorships.create') }}" class="btn">+ Buat Sponsorship</a>
    </div>

    <section class="pn-stats pn-stats-compact" aria-label="Ringkasan sponsorship">
        <div class="card admin-stat">
            <span>Total Sponsorship</span>
            <strong>{{ $stats['sponsorship'] }}</strong>
        </div>
        <div class="card admin-stat">
            <span>Sedang Dibuka</span>
            <strong>{{ $stats['dibuka'] }}</strong>
        </div>
        <div class="card admin-stat">
            <span>Pengajuan Masuk</span>
            <strong>{{ $stats['pengajuan'] }}</strong>
        </div>
        <div class="card admin-stat">
            <span>Menunggu Ditinjau</span>
            <strong>{{ $stats['menunggu'] }}</strong>
        </div>
    </section>

    <section class="pn-section" aria-labelledby="sp-list-title">
        <div class="pn-section-head">
            <h2 id="sp-list-title">Sponsorship Saya</h2>
            @if ($stats['menunggu'] > 0)
                <a href="{{ route('sponsor.applications.index', ['status' => 'pending']) }}">{{ $stats['menunggu'] }} pengajuan menunggu ditinjau</a>
            @endif
        </div>

        <div class="card">
            @if ($sponsorships->isEmpty())
                <div class="empty">
                    <p>Belum ada sponsorship. Buat yang pertama supaya panitia bisa mengajukan kerja sama.</p>
                    <a href="{{ route('sponsor.sponsorships.create') }}" class="btn">Buat Sponsorship</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table-stack">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Batas Pengajuan</th>
                                <th>Pengajuan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sponsorships as $item)
                                <tr>
                                    <td class="cell-main">
                                        @if ($item->foto_url)
                                            <img src="{{ $item->foto_url }}" alt="Foto {{ $item->judul }}" class="sponsorship-table-photo">
                                        @endif
                                        <a href="{{ route('sponsor.sponsorships.show', $item) }}" class="title">{{ $item->judul }}</a>
                                        <div class="sub">{{ \Illuminate\Support\Str::limit($item->deskripsi, 70) }}</div>
                                    </td>
                                    <td data-label="Batas Pengajuan">{{ $item->batas_pengajuan->translatedFormat('d M Y') }}</td>
                                    <td data-label="Pengajuan">{{ $item->applications_count }}</td>
                                    <td data-label="Status">
                                        <span class="badge {{ $item->status === 'open' ? 'badge-open' : 'badge-closed' }}">
                                            {{ $item->status_label }}
                                        </span>
                                    </td>
                                    <td data-label="Aksi">
                                        <div class="icon-actions">
                                            <a href="{{ route('sponsor.sponsorships.show', $item) }}" class="icon-btn"
                                               title="Lihat detail" aria-label="Lihat detail {{ $item->judul }}">
                                                <x-icon name="eye" />
                                            </a>
                                            <a href="{{ route('sponsor.sponsorships.edit', $item) }}" class="icon-btn"
                                               title="Edit" aria-label="Edit {{ $item->judul }}">
                                                <x-icon name="pencil" />
                                            </a>
                                            @if ($item->status === 'open')
                                                <form action="{{ route('sponsor.sponsorships.close', $item) }}" method="POST"
                                                      data-confirm="Tutup sponsorship ini? Panitia tidak bisa mengajukan lagi.">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="icon-btn icon-btn-warn"
                                                            title="Tutup sponsorship" aria-label="Tutup sponsorship {{ $item->judul }}">
                                                        <x-icon name="lock" />
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('sponsor.sponsorships.destroy', $item) }}" method="POST"
                                                  data-confirm="Hapus sponsorship ini? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-btn icon-btn-danger"
                                                        title="Hapus" aria-label="Hapus {{ $item->judul }}">
                                                    <x-icon name="trash" />
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pagination-wrap">{{ $sponsorships->links() }}</div>
            @endif
        </div>
    </section>
@endsection