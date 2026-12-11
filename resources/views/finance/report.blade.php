@extends('layouts.app')
@section('title','Laporan Keuangan')
@section('content')
<div class="page-head"><div><h1>Laporan Keuangan</h1><p>{{ $proposal->nama_event }}</p></div><a href="{{ route('panitia.finance.transactions',$proposal->id) }}" class="btn btn-outline">Transaksi</a></div>
<div class="card"><div class="table-wrap"><table><thead><tr><th>Kategori</th><th>Anggaran RAB</th><th>Realisasi</th><th>Selisih</th></tr></thead><tbody>
@foreach($summary['categories'] as $row)<tr><td>{{ $row['kategori'] }}</td><td>Rp{{ number_format($row['rab'],0,',','.') }}</td><td>Rp{{ number_format($row['real'],0,',','.') }}</td><td>Rp{{ number_format($row['selisih'],0,',','.') }}</td></tr>@endforeach
<tr><td><strong>Total</strong></td><td><strong>Rp{{ number_format($summary['total_rab'],0,',','.') }}</strong></td><td><strong>Rp{{ number_format($summary['total_real'],0,',','.') }}</strong></td><td><strong>Rp{{ number_format($summary['sisa'],0,',','.') }}</strong></td></tr>
</tbody></table></div></div>
@if($summary['sisa']<0)<div class="alert alert-error" style="margin-top:1rem">Pengeluaran telah melebihi anggaran RAB.</div>@endif
@endsection
