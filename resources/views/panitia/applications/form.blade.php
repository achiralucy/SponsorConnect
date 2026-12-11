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

<section class="rab-submission">
    <h2>Rencana Anggaran Biaya</h2>
    <p class="pn-muted">Susun anggaran acara sebelum mengunggah proposal. Total akan dihitung otomatis.</p>

    @error('items')
        <div class="alert alert-error">{{ $message }}</div>
    @enderror

    @foreach ($rabCategories as $category)
        @php
            $rows = old('items.' . $category, [[]]);
            if (! is_array($rows) || count($rows) === 0) {
                $rows = [[]];
            }
        @endphp
        <section class="card rab-category rab-submission-category" data-rab-category="{{ $category }}"
                 data-next-index="{{ count($rows) }}">
            <div class="rab-category-head">
                <h3>{{ $category }}</h3>
                <button type="button" class="btn btn-outline btn-sm" data-add-rab>+ Tambah Item</button>
            </div>
            <div class="table-wrap">
                <table class="rab-input-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Jumlah</th>
                            <th>Satuan</th>
                            <th>Harga Satuan</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody data-rab-rows>
                        @foreach ($rows as $index => $row)
                            <tr>
                                <td data-label="Item">
                                    <div class="rab-item-cell">
                                        <input type="text" name="items[{{ $category }}][{{ $index }}][item]"
                                               value="{{ $row['item'] ?? '' }}" maxlength="255">
                                        <button type="button" class="icon-btn icon-btn-danger" data-remove-rab
                                                aria-label="Hapus item">&times;</button>
                                    </div>
                                </td>
                                <td data-label="Jumlah">
                                    <input type="number" name="items[{{ $category }}][{{ $index }}][jumlah]"
                                           value="{{ $row['jumlah'] ?? '' }}" min="0.01" step="0.01" data-rab-quantity>
                                </td>
                                <td data-label="Satuan">
                                    <input type="text" name="items[{{ $category }}][{{ $index }}][satuan]"
                                           value="{{ $row['satuan'] ?? '' }}" maxlength="50">
                                </td>
                                <td data-label="Harga Satuan">
                                    <input type="number" name="items[{{ $category }}][{{ $index }}][harga_satuan]"
                                           value="{{ $row['harga_satuan'] ?? '' }}" min="0" step="0.01" data-rab-price>
                                </td>
                                <td data-label="Total"><strong data-rab-total>Rp0</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="rab-subtotal">Subtotal {{ $category }}: <strong data-rab-subtotal>Rp0</strong></div>
        </section>
    @endforeach

    <div class="card rab-grand-total">
        <span>Total Keseluruhan RAB</span>
        <strong data-rab-grand-total>Rp0</strong>
    </div>
</section>

<template id="rab-input-row">
    <tr>
        <td data-label="Item">
            <div class="rab-item-cell">
                <input type="text" name="ITEM_NAME" maxlength="255">
                <button type="button" class="icon-btn icon-btn-danger" data-remove-rab aria-label="Hapus item">&times;</button>
            </div>
        </td>
        <td data-label="Jumlah"><input type="number" name="QUANTITY_NAME" min="0.01" step="0.01" data-rab-quantity></td>
        <td data-label="Satuan"><input type="text" name="UNIT_NAME" maxlength="50"></td>
        <td data-label="Harga Satuan"><input type="number" name="PRICE_NAME" min="0" step="0.01" data-rab-price></td>
        <td data-label="Total"><strong data-rab-total>Rp0</strong></td>
    </tr>
</template>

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

<script>
    (function () {
        const currency = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        });

        function recalculate() {
            let grandTotal = 0;
            document.querySelectorAll('[data-rab-category]').forEach(function (section) {
                let subtotal = 0;
                section.querySelectorAll('tbody tr').forEach(function (row) {
                    const quantity = parseFloat(row.querySelector('[data-rab-quantity]').value) || 0;
                    const price = parseFloat(row.querySelector('[data-rab-price]').value) || 0;
                    const total = quantity * price;
                    subtotal += total;
                    row.querySelector('[data-rab-total]').textContent = currency.format(total);
                });
                section.querySelector('[data-rab-subtotal]').textContent = currency.format(subtotal);
                grandTotal += subtotal;
            });
            document.querySelector('[data-rab-grand-total]').textContent = currency.format(grandTotal);
        }

        document.querySelectorAll('[data-add-rab]').forEach(function (button) {
            button.addEventListener('click', function () {
                const section = button.closest('[data-rab-category]');
                const category = section.dataset.rabCategory;
                const index = Number(section.dataset.nextIndex);
                section.dataset.nextIndex = String(index + 1);
                const names = {
                    item: `items[${category}][${index}][item]`,
                    quantity: `items[${category}][${index}][jumlah]`,
                    unit: `items[${category}][${index}][satuan]`,
                    price: `items[${category}][${index}][harga_satuan]`
                };
                const html = document.getElementById('rab-input-row').innerHTML
                    .replace('ITEM_NAME', names.item)
                    .replace('QUANTITY_NAME', names.quantity)
                    .replace('UNIT_NAME', names.unit)
                    .replace('PRICE_NAME', names.price);
                section.querySelector('[data-rab-rows]').insertAdjacentHTML('beforeend', html);
                recalculate();
            });
        });

        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-rab]');
            if (button) {
                button.closest('tr').remove();
                recalculate();
            }
        });
        document.addEventListener('input', recalculate);
        recalculate();
    })();
</script>
