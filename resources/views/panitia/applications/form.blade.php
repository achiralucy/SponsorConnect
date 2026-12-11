@php
    $a = $application ?? null;
@endphp

<div class="form-group">
    <label for="nama_event">Nama Event</label>
    <input type="text" name="nama_event" id="nama_event" value="{{ old('nama_event', $a->nama_event ?? '') }}"
           class="@error('nama_event') is-invalid @enderror" required>
</div>

<div class="form-group">
    <label for="deskripsi_event">Deskripsi Event</label>
    <textarea name="deskripsi_event" id="deskripsi_event" class="@error('deskripsi_event') is-invalid @enderror" required>{{ old('deskripsi_event', $a->deskripsi_event ?? '') }}</textarea>
    <div class="hint">Jelaskan tujuan acara, target peserta, dan rangkaian kegiatannya.</div>
</div>

<div class="form-group">
    <label for="tanggal_event">Tanggal Event</label>
    <input type="date" name="tanggal_event" id="tanggal_event"
           value="{{ old('tanggal_event', $a ? $a->tanggal_event->format('Y-m-d') : '') }}"
           min="{{ today()->toDateString() }}"
           class="@error('tanggal_event') is-invalid @enderror" required>
</div>

<div class="form-group">
    <label for="lokasi_event">Lokasi Event</label>
    <input type="text" name="lokasi_event" id="lokasi_event" value="{{ old('lokasi_event', $a->lokasi_event ?? '') }}"
           class="@error('lokasi_event') is-invalid @enderror" required>
</div>

@php
    $rabCategories = ['Konsumsi', 'Acara', 'Perlengkapan'];
@endphp

<div class="rab-submission">
    <h2>Rencana Anggaran Biaya (RAB)</h2>
    <p class="pn-muted">Tambahkan kebutuhan untuk setiap kategori. Total dihitung otomatis.</p>

    @foreach ($rabCategories as $category)
        @php
            $oldRows = old('items.' . $category);
            $rabItems = $oldRows ?? ($a ? $a->rabItems->where('kategori', $category)->values()->all() : null);
            if (! is_array($rabItems) || count($rabItems) === 0) {
                $rabItems = [[]];
            }
        @endphp
        <section class="card rab-category rab-submission-category" data-rab-category="{{ $category }}">
            <div class="rab-category-head">
                <h3>{{ $category }}</h3>
                <button type="button" class="btn btn-outline btn-sm" data-add-rab="{{ $category }}">+ Tambah Item</button>
            </div>
            <div class="table-wrap">
                <table class="rab-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody data-rab-rows>
                        @foreach ($rabItems as $index => $rabItem)
                            @php
                                $rabItem = is_array($rabItem) ? $rabItem : (array) $rabItem;
                                $itemName = $rabItem['item'] ?? '';
                                $jumlah = $rabItem['jumlah'] ?? '';
                                $satuan = $rabItem['satuan'] ?? '';
                                $harga = $rabItem['harga_satuan'] ?? '';
                            @endphp
                            <tr>
                                <td data-label="Item"><input type="text" name="items[{{ $category }}][{{ $index }}][item]" value="{{ $itemName }}" maxlength="255"></td>
                                <td data-label="Jumlah"><input type="number" name="items[{{ $category }}][{{ $index }}][jumlah]" value="{{ $jumlah }}" min="0.01" step="0.01" data-rab-jumlah></td>
                                <td data-label="Satuan"><input type="text" name="items[{{ $category }}][{{ $index }}][satuan]" value="{{ $satuan }}" maxlength="50"></td>
                                <td data-label="Harga Satuan"><input type="number" name="items[{{ $category }}][{{ $index }}][harga_satuan]" value="{{ $harga }}" min="0" step="0.01" data-rab-harga></td>
                                <td data-label="Total"><strong data-rab-row-total>Rp0</strong></td>
                                <td><button type="button" class="icon-btn icon-btn-danger" data-remove-rab aria-label="Hapus item">&times;</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="rab-subtotal">Subtotal {{ $category }}: <strong data-rab-subtotal>Rp0</strong></div>
        </section>
    @endforeach

    <div class="card rab-total">
        <span>Total Keseluruhan RAB</span>
        <strong data-rab-grand-total>Rp0</strong>
    </div>
    @error('items')
        <div class="field-error">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <label for="proposal">Proposal (PDF, maks. 5 MB)</label>
    <input type="file" name="proposal" id="proposal" accept="application/pdf,.pdf"
           class="@error('proposal') is-invalid @enderror" {{ $a ? '' : 'required' }}>
    @if ($a)
        <div class="hint">
            Proposal saat ini:
            <a href="{{ asset('storage/' . $a->proposal) }}" target="_blank" rel="noopener">lihat PDF</a>.
            Kosongkan kalau tidak ingin menggantinya.
        </div>
    @endif
</div>

<div class="form-group">
    <label for="pesan">Pesan untuk Sponsor <span class="pn-muted">(opsional)</span></label>
    <textarea name="pesan" id="pesan" class="@error('pesan') is-invalid @enderror">{{ old('pesan', $a->pesan ?? '') }}</textarea>
</div>

<template id="rab-submission-row-template">
    <tr>
        <td data-label="Item"><input type="text" name="ITEM_NAME" maxlength="255"></td>
        <td data-label="Jumlah"><input type="number" name="JUMLAH_NAME" min="0.01" step="0.01" data-rab-jumlah></td>
        <td data-label="Satuan"><input type="text" name="SATUAN_NAME" maxlength="50"></td>
        <td data-label="Harga Satuan"><input type="number" name="HARGA_NAME" min="0" step="0.01" data-rab-harga></td>
        <td data-label="Total"><strong data-rab-row-total>Rp0</strong></td>
        <td><button type="button" class="icon-btn icon-btn-danger" data-remove-rab aria-label="Hapus item">&times;</button></td>
    </tr>
</template>

<script>
    (function () {
        const rupiah = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        });

        function recalculateRab() {
            let grandTotal = 0;
            document.querySelectorAll('[data-rab-category]').forEach(function (section) {
                let subtotal = 0;
                section.querySelectorAll('tbody tr').forEach(function (row) {
                    const jumlah = parseFloat(row.querySelector('[data-rab-jumlah]')?.value) || 0;
                    const harga = parseFloat(row.querySelector('[data-rab-harga]')?.value) || 0;
                    const total = jumlah * harga;
                    subtotal += total;
                    row.querySelector('[data-rab-row-total]').textContent = rupiah.format(total);
                });
                section.querySelector('[data-rab-subtotal]').textContent = rupiah.format(subtotal);
                grandTotal += subtotal;
            });
            document.querySelector('[data-rab-grand-total]').textContent = rupiah.format(grandTotal);
        }

        document.querySelectorAll('[data-add-rab]').forEach(function (button) {
            button.addEventListener('click', function () {
                const category = button.dataset.addRab;
                const section = button.closest('[data-rab-category]');
                const tbody = section.querySelector('[data-rab-rows]');
                const index = tbody.querySelectorAll('tr').length;
                let html = document.getElementById('rab-submission-row-template').innerHTML;
                html = html.replace('ITEM_NAME', `items[${category}][${index}][item]`)
                    .replace('JUMLAH_NAME', `items[${category}][${index}][jumlah]`)
                    .replace('SATUAN_NAME', `items[${category}][${index}][satuan]`)
                    .replace('HARGA_NAME', `items[${category}][${index}][harga_satuan]`);
                tbody.insertAdjacentHTML('beforeend', html);
                recalculateRab();
                tbody.lastElementChild.querySelector('input').focus();
            });
        });

        document.addEventListener('click', function (event) {
            const remove = event.target.closest('[data-remove-rab]');
            if (remove) {
                remove.closest('tr').remove();
                recalculateRab();
            }
        });
        document.addEventListener('input', recalculateRab);
        recalculateRab();
    })();
</script>
