@extends('layouts.app')

@section('title', 'Sponsorship Saya')

@section('content')
    <div class="page-head">
        <div>
            <h1>Sponsorship Saya</h1>
            <p>Peluang kerja sama yang sudah kamu buka untuk panitia.</p>
        </div>
        <a href="{{ route('sponsor.sponsorships.create') }}" class="btn">+ Buat Sponsorship</a>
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
@endsection