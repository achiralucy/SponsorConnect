@extends('layouts.app')

@section('title', $transaction ? 'Edit Transaksi' : 'Tambah Transaksi')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $transaction ? 'Edit Transaksi' : 'Tambah Transaksi' }}</h1>
            <p>{{ $proposal->nama_event }}</p>
        </div>
        <a href="{{ route('panitia.finance.transactions', $proposal->id) }}" class="btn btn-outline">Kembali</a>
    </div>

    <div class="card">
        <form method="POST"
              action="{{ $transaction
                    ? route('panitia.finance.transactions.update', [$proposal->id, $transaction->id])
                    : route('panitia.finance.transactions.store', $proposal->id) }}"
              enctype="multipart/form-data">
            @csrf
            @if ($transaction) @method('PUT') @endif

            <div class="form-group">
                <label for="rab_item_id">Item RAB (opsional)</label>
                <select name="rab_item_id" id="rab_item_id">
                    <option value="">Tidak terkait item RAB</option>
                    @foreach ($proposal->rabItems as $item)
                        <option value="{{ $item->id }}" data-category="{{ $item->kategori }}"
                                data-name="{{ $item->item }}" data-unit="{{ $item->satuan }}"
                                {{ old('rab_item_id', $transaction?->rab_item_id) == $item->id ? 'selected' : '' }}>
                            {{ $item->kategori }} — {{ $item->item }}
                        </option>
                    @endforeach
                </select>
                @error('rab_item_id')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="detail-grid">
                <div class="form-group">
                    <label for="tanggal_transaksi">Tanggal Transaksi</label>
                    <input type="date" name="tanggal_transaksi" id="tanggal_transaksi"
                           value="{{ old('tanggal_transaksi', $transaction?->tanggal_transaksi?->format('Y-m-d') ?? today()->toDateString()) }}" required>
                    @error('tanggal_transaksi')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="kategori">Kategori</label>
                    <select name="kategori" id="kategori" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" {{ old('kategori', $transaction?->kategori) === $category ? 'selected' : '' }}>
                                {{ $category }}
                            </option>
                        @endforeach
                    </select>
                    @error('kategori')<div class="field-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-group">
                <label for="nama_transaksi">Nama Transaksi</label>
                <input type="text" name="nama_transaksi" id="nama_transaksi"
                       value="{{ old('nama_transaksi', $transaction?->nama_transaksi) }}" maxlength="255" required>
                @error('nama_transaksi')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="detail-grid">
                <div class="form-group">
                    <label for="jumlah">Jumlah</label>
                    <input type="number" name="jumlah" id="jumlah" value="{{ old('jumlah', $transaction?->jumlah) }}"
                           min="0.01" step="0.01" required>
                    @error('jumlah')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="satuan">Satuan</label>
                    <input type="text" name="satuan" id="satuan" value="{{ old('satuan', $transaction?->satuan) }}"
                           maxlength="50" required>
                    @error('satuan')<div class="field-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-group">
                <label for="harga_satuan">Harga Satuan</label>
                <input type="number" name="harga_satuan" id="harga_satuan"
                       value="{{ old('harga_satuan', $transaction?->harga_satuan) }}" min="0" step="0.01" required>
                @error('harga_satuan')<div class="field-error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label for="keterangan">Keterangan (opsional)</label>
                <textarea name="keterangan" id="keterangan" maxlength="5000">{{ old('keterangan', $transaction?->keterangan) }}</textarea>
            </div>

            <div class="form-group">
                <label for="bukti_transaksi">Bukti Transaksi (JPG, PNG, atau PDF; maksimal 5 MB)</label>
                <input type="file" name="bukti_transaksi" id="bukti_transaksi" accept=".jpg,.jpeg,.png,.pdf">
                @error('bukti_transaksi')<div class="field-error">{{ $message }}</div>@enderror
                @if ($transaction?->bukti_transaksi)
                    <p class="hint">Bukti saat ini tersimpan. Pilih file baru jika ingin menggantinya.</p>
                @endif
            </div>

            <button type="submit" class="btn">{{ $transaction ? 'Simpan Perubahan' : 'Simpan Transaksi' }}</button>
        </form>
    </div>

    <script>
        document.getElementById('rab_item_id').addEventListener('change', function () {
            const option = this.options[this.selectedIndex];
            if (!option.value) return;
            document.getElementById('kategori').value = option.dataset.category;
            document.getElementById('nama_transaksi').value = option.dataset.name;
            document.getElementById('satuan').value = option.dataset.unit;
        });
    </script>
@endsection
