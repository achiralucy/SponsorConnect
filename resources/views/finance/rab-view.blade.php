@extends('layouts.app')

@section('title', 'Rencana Anggaran Biaya')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rencana Anggaran Biaya</h1>
            <p>{{ $proposal->nama_event }}</p>
        </div>
        @if (auth()->user()->role === 'panitia')
            <a href="{{ route('panitia.applications.show', $proposal->id) }}" class="btn btn-outline">Kembali</a>
        @elseif (auth()->user()->role === 'sponsor')
            <a href="{{ route('sponsor.applications.show', $proposal->id) }}" class="btn btn-outline">Kembali</a>
        @else
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">Kembali</a>
        @endif
    </div>

    <div class="alert alert-info">RAB dikunci setelah pengajuan dikirim dan hanya dapat dilihat.</div>
    @php $grandTotal = 0; @endphp

    @foreach ($categories as $category)
        @php $items = $proposal->rabItems->where('kategori', $category); @endphp
        <section class="card rab-category">
            <h2>{{ $category }}</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $subtotal = 0; @endphp
                        @forelse ($items as $item)
                            @php $subtotal += (float) $item->total; @endphp
                            <tr>
                                <td>{{ $item->item }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $item->jumlah, 2, ',', '.'), '0'), ',') }}</td>
                                <td>{{ $item->satuan }}</td>
                                <td>Rp{{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td>
                                <td>Rp{{ number_format((float) $item->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="pn-muted">Belum ada item pada kategori ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4">Subtotal {{ $category }}</th>
                            <th>Rp{{ number_format($subtotal, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        @php $grandTotal += $subtotal; @endphp
    @endforeach

    <div class="card rab-grand-total">
        <span>Total Keseluruhan RAB</span>
        <strong>Rp{{ number_format($grandTotal, 0, ',', '.') }}</strong>
    </div>
@endsection
