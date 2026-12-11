<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorshipApplication extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'diterima';
    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'sponsorship_id',
        'panitia_id',
        'nama_event',
        'deskripsi_event',
        'tanggal_event',
        'lokasi_event',
        'proposal',
        'pesan',
        'status',
        'catatan_sponsor',
        'sponsor_seen_at',
        'panitia_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_event' => 'date',
            'sponsor_seen_at' => 'datetime',
            'panitia_seen_at' => 'datetime',
        ];
    }

    /** Pengajuan baru yang belum pernah dibuka sponsor. */
    public function scopeUnseenBySponsor($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereNull('sponsor_seen_at');
    }

    /** Keputusan sponsor (diterima/ditolak) yang belum dilihat panitia. */
    public function scopeUnseenByPanitia($query)
    {
        return $query->whereIn('status', [self::STATUS_ACCEPTED, self::STATUS_REJECTED])
            ->whereNull('panitia_seen_at');
    }

    public function markSeenBySponsor(): void
    {
        if ($this->sponsor_seen_at === null) {
            $this->timestamps = false;
            $this->forceFill(['sponsor_seen_at' => now()])->save();
            $this->timestamps = true;
        }
    }

    public function markSeenByPanitia(): void
    {
        if ($this->status !== self::STATUS_PENDING && $this->panitia_seen_at === null) {
            $this->timestamps = false;
            $this->forceFill(['panitia_seen_at' => now()])->save();
            $this->timestamps = true;
        }
    }

    /** Sponsorship yang diajukan. */
    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }

    /** Panitia yang mengajukan. */
    public function panitia(): BelongsTo
    {
        return $this->belongsTo(PanitiaProfile::class, 'panitia_id');
    }

    public function rabItems(): HasMany
    {
        return $this->hasMany(RabItem::class, 'proposal_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinanceTransaction::class, 'proposal_id');
    }
}