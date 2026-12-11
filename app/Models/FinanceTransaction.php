<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceTransaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'proposal_id',
        'rab_item_id',
        'tanggal_transaksi',
        'kategori',
        'nama_transaksi',
        'jumlah',
        'satuan',
        'harga_satuan',
        'total',
        'keterangan',
        'bukti_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'jumlah' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(SponsorshipApplication::class, 'proposal_id');
    }

    public function rabItem(): BelongsTo
    {
        return $this->belongsTo(RabItem::class, 'rab_item_id');
    }
}
