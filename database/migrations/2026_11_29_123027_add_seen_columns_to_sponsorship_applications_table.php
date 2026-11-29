<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sponsorship_applications', function (Blueprint $table) {
            // Kapan sponsor pertama kali membuka pengajuan ini (null = masih baru)
            $table->timestamp('sponsor_seen_at')->nullable()->after('catatan_sponsor');

            // Kapan panitia pertama kali melihat keputusan sponsor (null = belum dilihat)
            $table->timestamp('panitia_seen_at')->nullable()->after('sponsor_seen_at');
        });

        // Data lama yang sudah diproses dianggap sudah dilihat,
        // supaya badge tidak muncul untuk pengajuan lama.
        DB::table('sponsorship_applications')
            ->where('status', '!=', 'pending')
            ->update([
                'sponsor_seen_at' => DB::raw('updated_at'),
                'panitia_seen_at' => DB::raw('updated_at'),
            ]);
    }

    public function down(): void
    {
        Schema::table('sponsorship_applications', function (Blueprint $table) {
            $table->dropColumn(['sponsor_seen_at', 'panitia_seen_at']);
        });
    }
};