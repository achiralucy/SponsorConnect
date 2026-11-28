<?php

namespace Tests\Feature;

use App\Models\PanitiaProfile;
use App\Models\Sponsorship;
use App\Models\SponsorshipApplication;
use App\Models\SponsorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SponsorshipCrudTest extends TestCase
{
    use RefreshDatabase;

    private function makeSponsor(string $email = 'sponsor@test.com'): User
    {
        $user = User::create([
            'name' => 'PT Maju', 'email' => $email, 'password' => 'password',
            'role' => 'sponsor', 'status_verifikasi' => 'terverifikasi',
        ]);
        SponsorProfile::create(['user_id' => $user->id, 'nama_perusahaan' => 'PT Maju']);

        return $user;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'judul' => 'Sponsor Seminar Nasional',
            'deskripsi' => 'Mencari acara kampus',
            'benefit' => 'Dana Rp5.000.000',
            'persyaratan' => 'Minimal 200 peserta',
            'batas_pengajuan' => now()->addDays(10)->toDateString(),
        ], $override);
    }

    private function makeSponsorship(User $sponsor, array $override = []): Sponsorship
    {
        return $sponsor->sponsorProfile->sponsorships()->create(array_merge(
            $this->payload(), ['status' => 'open'], $override
        ));
    }

    public function test_relasi_model_terhubung(): void
    {
        $sponsor = $this->makeSponsor();
        $s = $this->makeSponsorship($sponsor);

        $this->assertTrue($sponsor->sponsorProfile->is($s->sponsor));
        $this->assertCount(1, $sponsor->sponsorProfile->sponsorships);

        $pUser = User::create(['name' => 'BEM', 'email' => 'bem@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi']);
        $panitia = PanitiaProfile::create(['user_id' => $pUser->id, 'nama_organisasi' => 'BEM']);
        $app = SponsorshipApplication::create([
            'sponsorship_id' => $s->id, 'panitia_id' => $panitia->id, 'nama_event' => 'Seminar',
            'deskripsi_event' => 'x', 'tanggal_event' => now()->addMonth(), 'lokasi_event' => 'Aula',
            'proposal' => 'p.pdf', 'status' => 'pending',
        ]);

        $this->assertTrue($app->sponsorship->is($s));
        $this->assertTrue($app->panitia->is($panitia));
        $this->assertCount(1, $s->applications);
        $this->assertCount(1, $panitia->applications);
        $this->assertTrue($pUser->panitiaProfile->is($panitia));
    }

    public function test_sponsor_bisa_membuat_sponsorship(): void
    {
        $sponsor = $this->makeSponsor();

        $this->actingAs($sponsor)->post('/sponsor/sponsorships', $this->payload())
            ->assertRedirect('/sponsor/sponsorships');

        $this->assertDatabaseHas('sponsorships', [
            'judul' => 'Sponsor Seminar Nasional', 'status' => 'open',
            'sponsor_id' => $sponsor->sponsorProfile->id,
        ]);
    }

    public function test_sponsor_dapat_upload_foto_sponsorship_saat_membuat_dan_mengedit(): void
    {
        Storage::fake('public');
        $sponsor = $this->makeSponsor();

        $this->actingAs($sponsor)->post('/sponsor/sponsorships', $this->payload([
            'foto' => UploadedFile::fake()->image('sponsorship.jpg'),
        ]))->assertRedirect('/sponsor/sponsorships');

        $sponsorship = Sponsorship::where('judul', 'Sponsor Seminar Nasional')->firstOrFail();
        $initialPhoto = $sponsorship->foto;
        $this->assertNotNull($initialPhoto);
        Storage::disk('public')->assertExists($initialPhoto);

        $imagePath = '/storage/' . $initialPhoto;
        $this->withServerVariables(['HTTP_HOST' => 'sponsorconnect.test', 'SERVER_NAME' => 'sponsorconnect.test'])
            ->actingAs($sponsor)->get("/sponsor/sponsorships/{$sponsorship->id}")
            ->assertOk()->assertSee($imagePath)
            ->assertDontSee('http://localhost' . $imagePath);

        $panitiaUser = User::create(['name' => 'Panitia Foto', 'email' => 'panitia-foto@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi']);
        PanitiaProfile::create(['user_id' => $panitiaUser->id, 'nama_organisasi' => 'BEM Foto']);
        $this->withServerVariables(['HTTP_HOST' => 'sponsorconnect.test', 'SERVER_NAME' => 'sponsorconnect.test'])
            ->actingAs($panitiaUser)->get('/panitia/sponsorships')
            ->assertOk()->assertSee($imagePath)
            ->assertDontSee('http://localhost' . $imagePath);
        $this->withServerVariables(['HTTP_HOST' => 'sponsorconnect.test', 'SERVER_NAME' => 'sponsorconnect.test'])
            ->actingAs($panitiaUser)->get("/panitia/sponsorships/{$sponsorship->id}")
            ->assertOk()->assertSee($imagePath)
            ->assertDontSee('http://localhost' . $imagePath);

        $this->actingAs($sponsor)->put("/sponsor/sponsorships/{$sponsorship->id}", $this->payload([
            'status' => 'open',
        ]))->assertRedirect("/sponsor/sponsorships/{$sponsorship->id}");
        $this->assertSame($initialPhoto, $sponsorship->fresh()->foto);

        $this->actingAs($sponsor)->put("/sponsor/sponsorships/{$sponsorship->id}", $this->payload([
            'status' => 'open',
            'foto' => UploadedFile::fake()->image('sponsorship-baru.png'),
        ]))->assertRedirect("/sponsor/sponsorships/{$sponsorship->id}");

        $updatedPhoto = $sponsorship->fresh()->foto;
        $this->assertNotSame($initialPhoto, $updatedPhoto);
        Storage::disk('public')->assertMissing($initialPhoto);
        Storage::disk('public')->assertExists($updatedPhoto);
    }

    public function test_validasi_form_tambah(): void
    {
        $sponsor = $this->makeSponsor();

        $this->actingAs($sponsor)->post('/sponsor/sponsorships', [])
            ->assertSessionHasErrors(['judul', 'deskripsi', 'benefit', 'persyaratan', 'batas_pengajuan']);

        $this->actingAs($sponsor)->post('/sponsor/sponsorships',
            $this->payload(['batas_pengajuan' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('batas_pengajuan');
    }

    public function test_daftar_hanya_menampilkan_milik_sendiri(): void
    {
        $a = $this->makeSponsor('a@test.com');
        $b = $this->makeSponsor('b@test.com');
        $this->makeSponsorship($a, ['judul' => 'Milik A']);
        $this->makeSponsorship($b, ['judul' => 'Milik B']);

        $this->actingAs($a)->get('/sponsor/sponsorships')
            ->assertOk()->assertSee('Milik A')->assertDontSee('Milik B');
    }

    public function test_sponsor_lain_tidak_bisa_akses_edit_hapus(): void
    {
        $a = $this->makeSponsor('a@test.com');
        $b = $this->makeSponsor('b@test.com');
        $s = $this->makeSponsorship($a);

        $this->actingAs($b)->get("/sponsor/sponsorships/{$s->id}")->assertNotFound();
        $this->actingAs($b)->get("/sponsor/sponsorships/{$s->id}/edit")->assertNotFound();
        $this->actingAs($b)->put("/sponsor/sponsorships/{$s->id}", $this->payload(['status' => 'open']))->assertNotFound();
        $this->actingAs($b)->patch("/sponsor/sponsorships/{$s->id}/close")->assertNotFound();
        $this->actingAs($b)->delete("/sponsor/sponsorships/{$s->id}")->assertNotFound();
        $this->assertDatabaseHas('sponsorships', ['id' => $s->id, 'status' => 'open']);
    }

    public function test_panitia_dan_tamu_tidak_bisa_mengakses(): void
    {
        $panitia = User::create(['name' => 'P', 'email' => 'p@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi']);

        $this->actingAs($panitia)->get('/sponsor/sponsorships')->assertForbidden();
        $this->post('/logout');
        auth()->logout();
        $this->get('/sponsor/sponsorships')->assertRedirect('/login');
    }

    public function test_panitia_tidak_bisa_mengedit_pengajuan_dan_dashboard_menampilkan_ringkasan(): void
    {
        $sponsor = $this->makeSponsor();
        $sponsorship = $this->makeSponsorship($sponsor);
        $panitiaUser = User::create([
            'name' => 'BEM', 'email' => 'bem-edit@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi',
        ]);
        $panitia = PanitiaProfile::create(['user_id' => $panitiaUser->id, 'nama_organisasi' => 'BEM']);
        $application = $panitia->applications()->create([
            'sponsorship_id' => $sponsorship->id,
            'nama_event' => 'Seminar',
            'deskripsi_event' => 'Deskripsi seminar',
            'tanggal_event' => now()->addMonth(),
            'lokasi_event' => 'Aula',
            'proposal' => 'proposal.pdf',
        ]);

        $this->actingAs($panitiaUser)
            ->get("/panitia/pengajuan/{$application->id}/edit")
            ->assertNotFound();
        $this->actingAs($panitiaUser)
            ->put("/panitia/pengajuan/{$application->id}", ['nama_event' => 'Diubah'])
            ->assertMethodNotAllowed();
        $this->assertDatabaseHas('sponsorship_applications', [
            'id' => $application->id,
            'nama_event' => 'Seminar',
        ]);

        $this->actingAs($panitiaUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('Total Pengajuan')
            ->assertSee('Sponsorship Tersedia');
    }

    public function test_badge_navigasi_menandai_pengajuan_masuk_dan_pengajuan_diterima(): void
    {
        $sponsor = $this->makeSponsor();
        $sponsorship = $this->makeSponsorship($sponsor);
        $acceptedUser = User::create([
            'name' => 'Panitia diterima', 'email' => 'accepted@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi',
        ]);
        $acceptedProfile = PanitiaProfile::create([
            'user_id' => $acceptedUser->id, 'nama_organisasi' => 'BEM Diterima',
        ]);
        $acceptedProfile->applications()->create([
            'sponsorship_id' => $sponsorship->id,
            'nama_event' => 'Seminar diterima',
            'deskripsi_event' => 'Deskripsi seminar',
            'tanggal_event' => now()->addMonth(),
            'lokasi_event' => 'Aula',
            'proposal' => 'accepted.pdf',
            'status' => SponsorshipApplication::STATUS_ACCEPTED,
        ]);

        $pendingUser = User::create([
            'name' => 'Panitia menunggu', 'email' => 'pending@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi',
        ]);
        $pendingProfile = PanitiaProfile::create([
            'user_id' => $pendingUser->id, 'nama_organisasi' => 'BEM Menunggu',
        ]);
        $pendingProfile->applications()->create([
            'sponsorship_id' => $sponsorship->id,
            'nama_event' => 'Seminar menunggu',
            'deskripsi_event' => 'Deskripsi seminar',
            'tanggal_event' => now()->addMonth(),
            'lokasi_event' => 'Aula',
            'proposal' => 'pending.pdf',
        ]);

        $this->actingAs($sponsor)->get('/sponsor/pengajuan')
            ->assertOk()->assertSee('1 pengajuan baru');
        $this->actingAs($acceptedUser)->get('/panitia/pengajuan')
            ->assertOk()->assertSee('1 pengajuan diterima');
    }

    public function test_perubahan_nama_profil_memperbarui_nama_di_navigasi(): void
    {
        $panitiaUser = User::create([
            'name' => 'BEM Lama', 'email' => 'panitia-profile@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi',
        ]);
        PanitiaProfile::create(['user_id' => $panitiaUser->id, 'nama_organisasi' => 'BEM Lama']);

        $this->actingAs($panitiaUser)->put('/panitia/profil', [
            'nama_organisasi' => 'BEM Baru',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $panitiaUser->id, 'name' => 'BEM Baru']);
        $this->actingAs($panitiaUser)->get('/panitia/profil')->assertSee('BEM Baru');

        $sponsor = $this->makeSponsor('sponsor-profile@test.com');
        $this->actingAs($sponsor)->put('/sponsor/profile', [
            'nama_perusahaan' => 'PT Baru',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $sponsor->id, 'name' => 'PT Baru']);
        $this->actingAs($sponsor)->get('/sponsor/profile')->assertSee('PT Baru');
    }

    public function test_form_tanggal_hanya_mengizinkan_hari_ini_dan_setelahnya(): void
    {
        $today = today()->toDateString();
        $sponsor = $this->makeSponsor();
        $this->actingAs($sponsor)->get('/sponsor/sponsorships/create')
            ->assertOk()->assertSee('min="' . $today . '"', false);

        $panitiaUser = User::create([
            'name' => 'BEM', 'email' => 'panitia-date@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi',
        ]);
        PanitiaProfile::create(['user_id' => $panitiaUser->id, 'nama_organisasi' => 'BEM']);
        $sponsorship = $this->makeSponsorship($sponsor);
        $this->actingAs($panitiaUser)->get("/panitia/sponsorships/{$sponsorship->id}/ajukan")
            ->assertOk()->assertSee('min="' . $today . '"', false);
    }

    public function test_edit_dan_update(): void
    {
        $sponsor = $this->makeSponsor();
        $s = $this->makeSponsorship($sponsor);

        $this->actingAs($sponsor)->get("/sponsor/sponsorships/{$s->id}/edit")->assertOk()->assertSee($s->judul);

        $this->actingAs($sponsor)->put("/sponsor/sponsorships/{$s->id}",
            $this->payload(['judul' => 'Judul Baru', 'status' => 'closed']))
            ->assertRedirect("/sponsor/sponsorships/{$s->id}");

        $this->assertDatabaseHas('sponsorships', ['id' => $s->id, 'judul' => 'Judul Baru', 'status' => 'closed']);
    }

    public function test_tidak_bisa_membuka_lagi_dengan_tanggal_lewat(): void
    {
        $sponsor = $this->makeSponsor();
        $s = $this->makeSponsorship($sponsor, ['status' => 'closed', 'batas_pengajuan' => now()->subDays(3)]);

        $this->actingAs($sponsor)->put("/sponsor/sponsorships/{$s->id}",
            $this->payload(['batas_pengajuan' => now()->subDays(3)->toDateString(), 'status' => 'open']))
            ->assertSessionHasErrors('batas_pengajuan');

        // tetap boleh disimpan kalau statusnya closed
        $this->actingAs($sponsor)->put("/sponsor/sponsorships/{$s->id}",
            $this->payload(['batas_pengajuan' => now()->subDays(3)->toDateString(), 'status' => 'closed']))
            ->assertSessionHasNoErrors();
    }

    public function test_tutup_manual(): void
    {
        $sponsor = $this->makeSponsor();
        $s = $this->makeSponsorship($sponsor);

        $this->actingAs($sponsor)->patch("/sponsor/sponsorships/{$s->id}/close")->assertRedirect();
        $this->assertDatabaseHas('sponsorships', ['id' => $s->id, 'status' => 'closed']);
    }

    public function test_hapus_kosong_berhasil_tapi_yang_punya_pengajuan_ditolak(): void
    {
        $sponsor = $this->makeSponsor();
        $kosong = $this->makeSponsorship($sponsor, ['judul' => 'Kosong']);
        $berisi = $this->makeSponsorship($sponsor, ['judul' => 'Berisi']);

        $pUser = User::create(['name' => 'BEM', 'email' => 'bem@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi']);
        $panitia = PanitiaProfile::create(['user_id' => $pUser->id, 'nama_organisasi' => 'BEM']);
        SponsorshipApplication::create([
            'sponsorship_id' => $berisi->id, 'panitia_id' => $panitia->id, 'nama_event' => 'E',
            'deskripsi_event' => 'x', 'tanggal_event' => now()->addMonth(), 'lokasi_event' => 'Aula',
            'proposal' => 'p.pdf',
        ]);

        $this->actingAs($sponsor)->delete("/sponsor/sponsorships/{$kosong->id}")->assertRedirect('/sponsor/sponsorships');
        $this->assertDatabaseMissing('sponsorships', ['id' => $kosong->id]);

        $this->actingAs($sponsor)->delete("/sponsor/sponsorships/{$berisi->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('sponsorships', ['id' => $berisi->id]);
    }

    public function test_penutupan_otomatis_dan_scope_open(): void
    {
        $sponsor = $this->makeSponsor();
        $lewat = $this->makeSponsorship($sponsor, ['judul' => 'Lewat', 'batas_pengajuan' => now()->subDay()]);
        $hariIni = $this->makeSponsorship($sponsor, ['judul' => 'Hari Ini', 'batas_pengajuan' => now()]);
        $masihBuka = $this->makeSponsorship($sponsor, ['judul' => 'Masih']);

        // scope open() sudah menyaring yang lewat walau status di DB belum diubah
        $this->assertEqualsCanonicalizing(
            ['Hari Ini', 'Masih'], Sponsorship::open()->pluck('judul')->all()
        );
        $this->assertFalse($lewat->fresh()->isOpen());
        $this->assertTrue($hariIni->fresh()->isOpen());

        $this->assertSame(1, Sponsorship::closeExpired());
        $this->assertSame('closed', $lewat->fresh()->status);
        $this->assertSame('open', $hariIni->fresh()->status);
        $this->assertSame('open', $masihBuka->fresh()->status);

        $this->assertSame('Kedaluwarsa', $this->makeSponsorship($sponsor, ['status' => 'open', 'batas_pengajuan' => now()->subDay()])->status_label);
    }

    public function test_halaman_daftar_menutup_otomatis(): void
    {
        $sponsor = $this->makeSponsor();
        $lewat = $this->makeSponsorship($sponsor, ['batas_pengajuan' => now()->subDay()]);

        $this->actingAs($sponsor)->get('/sponsor/sponsorships')->assertOk()->assertSee('Ditutup');
        $this->assertSame('closed', $lewat->fresh()->status);
    }

    public function test_halaman_publik_dan_dashboard_dirender(): void
    {
        $this->get('/')->assertOk()->assertSee('SponsorConnect');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        $sponsor = $this->makeSponsor();
        $this->actingAs($sponsor)->get('/dashboard')->assertOk()->assertSee('Sponsorship Saya');
        $this->actingAs($sponsor)->get('/sponsor/profile')->assertOk()->assertSee('Profil Sponsor');
        $this->actingAs($sponsor)->get('/sponsor/sponsorships/create')->assertOk();

        $panitia = User::create(['name' => 'P', 'email' => 'p@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi']);
        $this->actingAs($panitia)->get('/dashboard')->assertOk()->assertSee('Halo, P');
    }

    public function test_akun_belum_verifikasi_tetap_diblokir(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@test.com', 'password' => 'password',
            'role' => 'sponsor', 'status_verifikasi' => 'pending']);
        SponsorProfile::create(['user_id' => $user->id, 'nama_perusahaan' => 'X']);

        $this->actingAs($user)->get('/sponsor/sponsorships')->assertRedirect('/status-verifikasi');
    }

    public function test_logo_sponsor_tersimpan_terpisah_dan_pembaruan_hanya_mengubah_pemiliknya(): void
    {
        Storage::fake('public');
        $sponsorA = $this->makeSponsor('a@test.com');
        $sponsorB = $this->makeSponsor('b@test.com');

        $this->actingAs($sponsorA)->put('/sponsor/profile', [
            'nama_perusahaan' => 'PT Maju A',
            'logo' => UploadedFile::fake()->image('logo-a.png'),
        ])->assertSessionHasNoErrors();
        $logoA = $sponsorA->fresh()->sponsorProfile->logo;

        $this->actingAs($sponsorB)->put('/sponsor/profile', [
            'nama_perusahaan' => 'PT Maju B',
            'logo' => UploadedFile::fake()->image('logo-b.png'),
        ])->assertSessionHasNoErrors();
        $logoB = $sponsorB->fresh()->sponsorProfile->logo;

        $this->assertNotSame($logoA, $logoB);
        $this->assertStringStartsWith("logos/{$sponsorA->id}/", $logoA);
        $this->assertStringStartsWith("logos/{$sponsorB->id}/", $logoB);
        Storage::disk('public')->assertExists($logoA);
        Storage::disk('public')->assertExists($logoB);

        $this->actingAs($sponsorA)->put('/sponsor/profile', [
            'nama_perusahaan' => 'PT Maju A',
            'logo' => UploadedFile::fake()->image('logo-a-baru.png'),
        ])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($logoA);
        Storage::disk('public')->assertExists($logoB);
        $this->assertSame($logoB, $sponsorB->fresh()->sponsorProfile->logo);
    }

    public function test_sponsor_dapat_meninjau_pengajuan_miliknya_saja(): void
    {
        $sponsorA = $this->makeSponsor('a@test.com');
        $sponsorB = $this->makeSponsor('b@test.com');
        $sponsorshipA = $this->makeSponsorship($sponsorA, ['judul' => 'Milik A']);
        $sponsorshipA2 = $this->makeSponsorship($sponsorA, ['judul' => 'Milik A2']);
        $sponsorshipB = $this->makeSponsorship($sponsorB, ['judul' => 'Milik B']);
        $panitiaUser = User::create(['name' => 'Panitia', 'email' => 'panitia@test.com', 'password' => 'password',
            'role' => 'panitia', 'status_verifikasi' => 'terverifikasi']);
        $panitia = PanitiaProfile::create(['user_id' => $panitiaUser->id, 'nama_organisasi' => 'BEM Nusantara']);

        $applicationAccepted = $panitia->applications()->create([
            'sponsorship_id' => $sponsorshipA->id,
            'nama_event' => 'Seminar Nasional',
            'deskripsi_event' => 'Deskripsi seminar',
            'tanggal_event' => now()->addMonth(),
            'lokasi_event' => 'Aula Kampus',
            'proposal' => 'proposals/accepted.pdf',
        ]);
        $applicationRejected = $panitia->applications()->create([
            'sponsorship_id' => $sponsorshipA2->id,
            'nama_event' => 'Festival Kampus',
            'deskripsi_event' => 'Deskripsi festival',
            'tanggal_event' => now()->addMonth(),
            'lokasi_event' => 'Lapangan Kampus',
            'proposal' => 'proposals/rejected.pdf',
        ]);
        $foreignApplication = $panitia->applications()->create([
            'sponsorship_id' => $sponsorshipB->id,
            'nama_event' => 'Acara Sponsor Lain',
            'deskripsi_event' => 'Tidak boleh terlihat sponsor A',
            'tanggal_event' => now()->addMonth(),
            'lokasi_event' => 'Auditorium',
            'proposal' => 'proposals/foreign.pdf',
        ]);

        $this->actingAs($sponsorA)->get('/sponsor/pengajuan')
            ->assertOk()->assertSee('Seminar Nasional')->assertDontSee('Acara Sponsor Lain');
        $this->actingAs($sponsorA)->get("/sponsor/pengajuan/{$foreignApplication->id}")->assertNotFound();
        $this->actingAs($sponsorA)->get("/sponsor/pengajuan/{$applicationAccepted->id}")
            ->assertOk()->assertSee('Buka proposal PDF');

        $this->actingAs($sponsorA)->patch("/sponsor/pengajuan/{$applicationAccepted->id}/review", [
            'status' => 'diterima',
        ])->assertRedirect("/sponsor/pengajuan/{$applicationAccepted->id}");
        $this->assertDatabaseHas('sponsorship_applications', [
            'id' => $applicationAccepted->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($sponsorA)->patch("/sponsor/pengajuan/{$applicationRejected->id}/review", [
            'status' => 'ditolak',
        ])->assertSessionHasErrors('catatan_sponsor');
        $this->actingAs($sponsorA)->patch("/sponsor/pengajuan/{$applicationRejected->id}/review", [
            'status' => 'ditolak',
            'catatan_sponsor' => 'Jadwal acara belum sesuai.',
        ])->assertRedirect("/sponsor/pengajuan/{$applicationRejected->id}");
        $this->assertDatabaseHas('sponsorship_applications', [
            'id' => $applicationRejected->id,
            'status' => 'ditolak',
            'catatan_sponsor' => 'Jadwal acara belum sesuai.',
        ]);
    }
}