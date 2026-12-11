<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')
                ->constrained('sponsorship_applications')
                ->cascadeOnDelete();
            $table->foreignId('rab_item_id')
                ->nullable()
                ->constrained('rab_items')
                ->nullOnDelete();
            $table->date('tanggal_transaksi');
            $table->string('kategori', 30);
            $table->string('nama_transaksi');
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan', 50);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('total', 15, 2);
            $table->text('keterangan')->nullable();
            $table->string('bukti_transaksi')->nullable();
            $table->timestamps();

            $table->index(['proposal_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
