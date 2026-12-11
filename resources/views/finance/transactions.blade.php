@extends('layouts.app')
@section('title','Transaksi Keuangan')
@section('content')
<div class="page-head"><div><h1>Transaksi Keuangan</h1><p>{{ $proposal->nama_event }}</p></div><div class="btn-group"><a href="{{ route('panitia.finance.transactions.create',$proposal->id) }}" class="btn">+ Tambah Transaksi</a><a href="{{ route('panitia.finance.rab',$proposal->id) }}" class="btn btn-outline">RAB</a><a href="{{ route('panitia.finance.report',$proposal->id) }}" class="btn btn-outline">Laporan</a></div></div>
<div class="finance-summary">
<div class="card"><span>Total RAB</span><strong>Rp{{ number_format($summary['total_rab'],0,',','.') }}</strong></div><div class="card"><span>Total Realisasi</span><strong>Rp{{ number_format($summary['total_real'],0,',','.') }}</strong></div><div class="card"><span>Sisa</span><strong>Rp{{ number_format($summary['sisa'],0,',','.') }}</strong></div><div class="card"><span>Jumlah Transaksi</span><strong>{{ $summary['jumlah_transaksi'] }}</strong></div>
</div>
@if($summary['sisa']<0)<div class="alert alert-error">Pengeluaran telah melebihi anggaran RAB.</div>@endif
<div class="card"><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Nama Transaksi</th><th>Kategori</th><th>Jumlah</th><th>Harga Satuan</th><th>Total</th><th>Bukti</th><th>Aksi</th></tr></thead><tbody>
@forelse($transactions as $t)<tr><td>{{ $t->tanggal_transaksi->translatedFormat('d/m/Y') }}</td><td>{{ $t->nama_transaksi }}</td><td>{{ $t->kategori }}</td><td>{{ rtrim(rtrim(number_format((float)$t->jumlah,2,',','.'),'0'),',') }} {{ $t->satuan }}</td><td>Rp{{ number_format((float)$t->harga_satuan,0,',','.') }}</td><td>Rp{{ number_format((float)$t->total,0,',','.') }}</td><td>@if($t->bukti_transaksi)<a href="{{ asset('storage/'.$t->bukti_transaksi) }}" target="_blank">Lihat</a>@else - @endif</td><td><div class="icon-actions"><a href="{{ route('panitia.finance.transactions.edit',[$proposal->id,$t->id]) }}" class="icon-btn">Edit</a><form method="POST" action="{{ route('panitia.finance.transactions.destroy',[$proposal->id,$t->id]) }}" data-confirm="Hapus transaksi ini?">@csrf @method('DELETE')<button class="icon-btn icon-btn-danger">Hapus</button></form></div></td></tr>
@empty<tr><td colspan="8" class="empty">Belum ada transaksi.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
