@extends('layouts.app')

@section('title', 'Transaksi Keuangan')

@section('content')
    @php $role = auth()->user()->role; @endphp
    <div class="page-head">
        <div>
            <h1>Transaksi Keuangan</h1>
            <p>{{ $proposal->nama_event }}</p>
        </div>
        <div class="btn-group">
            @if ($role === 'panitia')
                <a href="{{ route('panitia.finance.rab', $proposal->id) }}" class="btn btn-outline">Lihat RAB</a>
                <a href="{{ route('panitia.finance.transactions.create', $proposal->id) }}" class="btn">+ Tambah Transaksi</a>
                <a href="{{ route('panitia.finance.report', $proposal->id) }}" class="btn btn-outline">Laporan</a>
            @elseif ($role === 'sponsor')
                <a href="{{ route('sponsor.applications.rab', $proposal->id) }}" class="btn btn-outline">Lihat RAB</a>
                <a href="{{ route('sponsor.applications.report', $proposal->id) }}" class="btn btn-outline">Laporan</a>
            @else
                <a href="{{ route('admin.finance.rab', $proposal->id) }}" class="btn btn-outline">Lihat RAB</a>
                <a href="{{ route('admin.finance.report', $proposal->id) }}" class="btn btn-outline">Laporan</a>
            @endif
        </div>
    </div>

    <section class="finance-summary">
        <div class="card"><span>Total Anggaran RAB</span><strong>Rp{{ number_format($summary['total_rab'], 0, ',', '.') }}</strong></div>
        <div class="card"><span>Total Realisasi</span><strong>Rp{{ number_format($summary['total_real'], 0, ',', '.') }}</strong></div>
        <div class="card"><span>Sisa Anggaran</span><strong>Rp{{ number_format($summary['sisa'], 0, ',', '.') }}</strong></div>
        <div class="card"><span>Jumlah Transaksi</span><strong>{{ $summary['jumlah_transaksi'] }}</strong></div>
    </section>
    @if ($summary['sisa'] < 0)
        <div class="alert alert-error">Pengeluaran telah melebihi anggaran RAB.</div>
    @endif

    <div class="card">
        @if ($transactions->isEmpty())
            <div class="empty"><p>Belum ada transaksi keuangan.</p></div>
        @else
            <div class="table-wrap">
                <table class="table-stack">
                    <thead>
                        <tr>
                            <th>Tanggal</th><th>Nama Transaksi</th><th>Kategori</th><th>Jumlah</th>
                            <th>Harga Satuan</th><th>Total</th><th>Bukti</th>
                            @if ($canManage)<th>Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td data-label="Tanggal">{{ $transaction->tanggal_transaksi->translatedFormat('d/m/Y') }}</td>
                                <td data-label="Nama Transaksi">{{ $transaction->nama_transaksi }}</td>
                                <td data-label="Kategori">{{ $transaction->kategori }}</td>
                                <td data-label="Jumlah">
                                    {{ rtrim(rtrim(number_format((float) $transaction->jumlah, 2, ',', '.'), '0'), ',') }}
                                    {{ $transaction->satuan }}
                                </td>
                                <td data-label="Harga Satuan">Rp{{ number_format((float) $transaction->harga_satuan, 0, ',', '.') }}</td>
                                <td data-label="Total">Rp{{ number_format((float) $transaction->total, 0, ',', '.') }}</td>
                                <td data-label="Bukti">
                                    @if ($transaction->bukti_transaksi)
                                        @if ($role === 'panitia')
                                            <a href="{{ route('panitia.finance.transactions.evidence', [$proposal->id, $transaction->id]) }}">Lihat</a>
                                        @elseif ($role === 'sponsor')
                                            <a href="{{ route('sponsor.applications.evidence', [$proposal->id, $transaction->id]) }}">Lihat</a>
                                        @else
                                            <a href="{{ route('admin.finance.evidence', [$proposal->id, $transaction->id]) }}">Lihat</a>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                @if ($canManage)
                                    <td data-label="Aksi">
                                        <div class="icon-actions">
                                            <a href="{{ route('panitia.finance.transactions.edit', [$proposal->id, $transaction->id]) }}" class="btn btn-outline btn-sm">Edit</a>
                                            <form action="{{ route('panitia.finance.transactions.destroy', [$proposal->id, $transaction->id]) }}"
                                                  method="POST" data-confirm="Hapus transaksi ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
