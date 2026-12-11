@extends('layouts.app')
@section('title',$transaction?'Edit Transaksi':'Tambah Transaksi')
@section('content')
<div class="page-head"><div><h1>{{ $transaction?'Edit Transaksi':'Tambah Transaksi' }}</h1><p>{{ $proposal->nama_event }}</p></div><a href="{{ route('panitia.finance.transactions',$proposal->id) }}" class="btn btn-outline">Kembali</a></div>
<div class="card"><form method="POST" action="{{ $transaction?route('panitia.finance.transactions.update',[$proposal->id,$transaction->id]):route('panitia.finance.transactions.store',$proposal->id) }}" enctype="multipart/form-data">@csrf @if($transaction) @method('PUT') @endif
<div class="form-group"><label for="rab_item_id">Item RAB (opsional)</label><select name="rab_item_id" id="rab_item_id"><option value="">Tidak terkait item RAB</option>@foreach($proposal->rabItems as $item)<option value="{{ $item->id }}" data-kategori="{{ $item->kategori }}" data-nama="{{ $item->item }}" data-satuan="{{ $item->satuan }}" {{ old('rab_item_id',$transaction?->rab_item_id)==$item->id?'selected':'' }}>{{ $item->kategori }} - {{ $item->item }}</option>@endforeach</select></div>
<div class="detail-grid"><div class="form-group"><label>Tanggal</label><input type="date" name="tanggal_transaksi" value="{{ old('tanggal_transaksi',$transaction?->tanggal_transaksi?->format('Y-m-d')??date('Y-m-d')) }}" required></div><div class="form-group"><label>Kategori</label><select name="kategori" id="kategori">@foreach($categories as $category)<option value="{{ $category }}" {{ old('kategori',$transaction?->kategori)===$category?'selected':'' }}>{{ $category }}</option>@endforeach</select></div></div>
<div class="form-group"><label>Nama Transaksi</label><input type="text" name="nama_transaksi" id="nama_transaksi" value="{{ old('nama_transaksi',$transaction?->nama_transaksi) }}" required></div>
<div class="detail-grid"><div class="form-group"><label>Jumlah</label><input type="number" name="jumlah" id="jumlah" value="{{ old('jumlah',$transaction?->jumlah) }}" min="0.01" step="0.01" required></div><div class="form-group"><label>Satuan</label><input type="text" name="satuan" id="satuan" value="{{ old('satuan',$transaction?->satuan) }}" required></div></div>
<div class="form-group"><label>Harga Satuan</label><input type="number" name="harga_satuan" value="{{ old('harga_satuan',$transaction?->harga_satuan) }}" min="0" step="0.01" required></div>
<div class="form-group"><label>Keterangan</label><textarea name="keterangan">{{ old('keterangan',$transaction?->keterangan) }}</textarea></div>
<div class="form-group"><label>Bukti Transaksi (JPG, PNG, PDF; maks. 5 MB)</label><input type="file" name="bukti_transaksi" accept=".jpg,.jpeg,.png,.pdf"></div>
<button class="btn" type="submit">Simpan</button>
</form></div>
<script>document.getElementById('rab_item_id').addEventListener('change',function(){const o=this.options[this.selectedIndex];if(!o.value)return;document.getElementById('kategori').value=o.dataset.kategori;document.getElementById('nama_transaksi').value=o.dataset.nama;document.getElementById('satuan').value=o.dataset.satuan})</script>
@endsection
