@php
    $sisa = (int) today()->diffInDays($item->batas_pengajuan, false);
    $nama = $item->sponsor->nama_perusahaan ?? 'Sponsor';
    // Benefit disimpan sebagai teks bebas ("- a - b" atau per baris) -> dipecah jadi daftar singkat
    $benefits = collect(preg_split('/\R|\s-\s/', (string) $item->benefit))
        ->map(fn ($b) => trim($b, " \t-•"))
        ->filter()->values();
@endphp
<article class="card pn-card">
    <a href="{{ route('panitia.sponsorships.show', $item->id) }}" class="pn-cover" tabindex="-1" aria-hidden="true">
        @if ($item->foto_url)
            <img src="{{ $item->foto_url }}" alt="" class="pn-cover-img" loading="lazy">
        @else
            <span class="pn-cover-fallback">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($nama, 0, 1)) }}</span>
        @endif
        <span class="pn-due {{ $sisa <= 7 ? 'pn-due-soon' : '' }}">{{ $sisa <= 0 ? 'Hari terakhir' : $sisa . ' hari lagi' }}</span>
    </a>

    <div class="pn-body">
        <div class="pn-sponsor">
            @if ($item->sponsor?->logo_url)
                <img src="{{ $item->sponsor->logo_url }}" alt="Logo {{ $nama }}" class="pn-logo">
            @else
                <span class="pn-logo-fallback" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($nama, 0, 1)) }}</span>
            @endif
            <span>{{ $nama }}</span>
        </div>

        <div class="pn-card-text">
            <h2><a href="{{ route('panitia.sponsorships.show', $item->id) }}">{{ $item->judul }}</a></h2>
            <p class="pn-muted pn-card-description">{{ $item->deskripsi }}</p>
        </div>

        @if ($benefits->isNotEmpty())
            <ul class="pn-chips" aria-label="Benefit">
                @foreach ($benefits->take(3) as $b)
                    <li>{{ \Illuminate\Support\Str::limit($b, 26) }}</li>
                @endforeach
                @if ($benefits->count() > 3)
                    <li class="pn-chip-more">+{{ $benefits->count() - 3 }}</li>
                @endif
            </ul>
        @endif

        <div class="pn-card-foot">
            <span class="pn-muted">Batas {{ $item->batas_pengajuan->translatedFormat('d M Y') }}</span>
            <div class="btn-group pn-card-actions">
                <a href="{{ route('panitia.sponsorships.show', $item->id) }}" class="btn btn-outline btn-sm">Detail</a>
                @if ($item->sudah_diajukan)
                    <span class="badge pn-badge-diterima">Sudah diajukan</span>
                @else
                    <a href="{{ route('panitia.sponsorships.apply', $item->id) }}" class="btn btn-sm">Ajukan</a>
                @endif
            </div>
        </div>
    </div>
</article>