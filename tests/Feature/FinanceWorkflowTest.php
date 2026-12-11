<?php

namespace Tests\Feature;

use App\Models\PanitiaProfile;
use App\Models\RabItem;
use App\Models\SponsorProfile;
use App\Models\Sponsorship;
use App\Models\SponsorshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function sponsor(string $email): User
    {
        $user = User::create([
            'name' => 'Sponsor',
            'email' => $email,
            'password' => 'password',
            'role' => 'sponsor',
            'status_verifikasi' => 'terverifikasi',
        ]);
        SponsorProfile::create([
            'user_id' => $user->id,
            'nama_perusahaan' => 'Sponsor',
        ]);

        return $user;
    }

    private function sponsorship(User $sponsor): Sponsorship
    {
        return $sponsor->sponsorProfile->sponsorships()->create([
            'judul' => 'Sponsorship acara',
            'deskripsi' => 'Deskripsi',
            'benefit' => 'Promosi',
            'persyaratan' => 'Syarat',
            'batas_pengajuan' => today()->addDays(10),
            'status' => Sponsorship::STATUS_OPEN,
        ]);
    }

    private function panitia(string $email): User
    {
        $user = User::create([
            'name' => 'Panitia',
            'email' => $email,
            'password' => 'password',
            'role' => 'panitia',
            'status_verifikasi' => 'terverifikasi',
        ]);
        PanitiaProfile::create([
            'user_id' => $user->id,
            'nama_organisasi' => 'Panitia Acara',
        ]);

        return $user;
    }

    private function proposal(Sponsorship $sponsorship, User $panitia): SponsorshipApplication
    {
        return $panitia->panitiaProfile->applications()->create([
            'sponsorship_id' => $sponsorship->id,
            'nama_event' => 'Festival Kampus',
            'deskripsi_event' => 'Festival tahunan',
            'tanggal_event' => today()->addMonth(),
            'lokasi_event' => 'Aula',
            'proposal' => 'proposals/festival.pdf',
            'status' => SponsorshipApplication::STATUS_PENDING,
        ]);
    }

    public function test_pengajuan_menyimpan_rab_dan_menguncinya_setelah_dikirim(): void
    {
        Storage::fake('public');
        $sponsor = $this->sponsor('sponsor-rab@test.com');
        $sponsorship = $this->sponsorship($sponsor);
        $panitia = $this->panitia('panitia-rab@test.com');

        $response = $this->actingAs($panitia)->post(
            route('panitia.sponsorships.apply.store', $sponsorship->id),
            [
                'nama_event' => 'Festival Kampus',
                'deskripsi_event' => 'Festival tahunan',
                'tanggal_event' => today()->addMonth()->toDateString(),
                'lokasi_event' => 'Aula',
                'items' => [
                    'Konsumsi' => [[
                        'item' => 'Konsumsi peserta',
                        'jumlah' => '5',
                        'satuan' => 'orang',
                        'harga_satuan' => '50000',
                    ]],
                    'Acara' => [['item' => '', 'jumlah' => '', 'satuan' => '', 'harga_satuan' => '']],
                    'Perlengkapan' => [['item' => '', 'jumlah' => '', 'satuan' => '', 'harga_satuan' => '']],
                ],
                'proposal' => UploadedFile::fake()->createWithContent('proposal.pdf', '%PDF-1.4 test'),
            ]
        );

        $application = SponsorshipApplication::where('nama_event', 'Festival Kampus')->firstOrFail();
        $response->assertRedirect(route('panitia.applications.show', $application->id));
        $this->assertDatabaseHas('rab_items', [
            'proposal_id' => $application->id,
            'kategori' => 'Konsumsi',
            'item' => 'Konsumsi peserta',
            'total' => 250000,
        ]);

        $this->actingAs($panitia)->get(route('panitia.finance.rab', $application->id))
            ->assertOk()
            ->assertSee('RAB dikunci')
            ->assertSee('Konsumsi peserta')
            ->assertDontSee('Tambah Item')
            ->assertDontSee('Simpan RAB');
    }

    public function test_sponsor_hanya_dapat_melihat_rab_pengajuan_miliknya(): void
    {
        $owner = $this->sponsor('sponsor-owner@test.com');
        $other = $this->sponsor('sponsor-other@test.com');
        $application = $this->proposal(
            $this->sponsorship($owner),
            $this->panitia('panitia-owner@test.com')
        );
        RabItem::create([
            'proposal_id' => $application->id,
            'kategori' => 'Acara',
            'item' => 'Sound system',
            'jumlah' => 1,
            'satuan' => 'paket',
            'harga_satuan' => 750000,
            'total' => 750000,
        ]);

        $this->actingAs($owner)->get(route('sponsor.applications.rab', $application->id))
            ->assertOk()
            ->assertSee('Sound system');

        $this->actingAs($other)->get(route('sponsor.applications.rab', $application->id))
            ->assertNotFound();
    }

    public function test_transaction_total_dihitung_server_dan_terhubung_ke_rab(): void
    {
        $sponsor = $this->sponsor('sponsor-transaction@test.com');
        $panitia = $this->panitia('panitia-transaction@test.com');
        $application = $this->proposal($this->sponsorship($sponsor), $panitia);
        $rabItem = RabItem::create([
            'proposal_id' => $application->id,
            'kategori' => 'Perlengkapan',
            'item' => 'Kabel',
            'jumlah' => 2,
            'satuan' => 'buah',
            'harga_satuan' => 10000,
            'total' => 20000,
        ]);

        $this->actingAs($panitia)->post(route('panitia.finance.transactions.store', $application->id), [
            'rab_item_id' => $rabItem->id,
            'tanggal_transaksi' => today()->toDateString(),
            'kategori' => 'Perlengkapan',
            'nama_transaksi' => 'Pembelian kabel',
            'jumlah' => 3,
            'satuan' => 'buah',
            'harga_satuan' => 12000,
            'total' => 1,
        ])->assertRedirect(route('panitia.finance.transactions', $application->id));

        $this->assertDatabaseHas('transactions', [
            'proposal_id' => $application->id,
            'rab_item_id' => $rabItem->id,
            'total' => 36000,
        ]);
    }
}
