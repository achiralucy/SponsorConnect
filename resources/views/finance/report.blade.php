@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan Keuangan</h1>
            <p>{{ $proposal->nama_event }}</p>
        </div>
        @if (auth()->user()->role === 'panitia')
            <a href="{{ route('panitia.finance.transactions', $proposal->id) }}" class="btn btn-outline">Kembali</a>
        @elseif (auth()->user()->role === 'sponsor')
            <a href="{{ route('sponsor.applications.show', $proposal->id) }}" class="btn btn-outline">Kembali</a>
        @else
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">Kembali</a>
        @endif
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Kategori</th><th>Anggaran RAB</th><th>Realisasi</th><th>Selisih</th></tr>
                </thead>
                <tbody>
                    @foreach ($summary['categories'] as $row)
                        <tr>
                            <td>{{ $row['kategori'] }}</td>
                            <td>Rp{{ number_format($row['rab'], 0, ',', '.') }}</td>
                            <td>Rp{{ number_format($row['real'], 0, ',', '.') }}</td>
                            <td class="{{ $row['selisih'] < 0 ? 'finance-over-budget' : '' }}">
                                Rp{{ number_format($row['selisih'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="finance-total-row">
                        <th>Total</th>
                        <th>Rp{{ number_format($summary['total_rab'], 0, ',', '.') }}</th>
                        <th>Rp{{ number_format($summary['total_real'], 0, ',', '.') }}</th>
                        <th class="{{ $summary['sisa'] < 0 ? 'finance-over-budget' : '' }}">
                            Rp{{ number_format($summary['sisa'], 0, ',', '.') }}
                        </th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @if ($summary['sisa'] < 0)
        <div class="alert alert-error" style="margin-top:1rem">Realisasi telah melebihi total anggaran RAB.</div>
    @endif
@endsection
