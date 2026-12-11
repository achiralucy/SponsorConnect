<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rab_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')
                ->constrained('sponsorship_applications')
                ->cascadeOnDelete();
            $table->string('kategori', 30);
            $table->string('item');
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan', 50);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('total', 15, 2);
            $table->timestamps();

            $table->index(['proposal_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rab_items');
    }
};
