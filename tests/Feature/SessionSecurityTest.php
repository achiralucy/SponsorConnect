<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PageExpiredHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function verifiedUser(string $role = 'sponsor'): User
    {
        return User::create([
            'name' => 'Zahra', 'email' => $role . '@test.com', 'password' => 'password',
            'role' => $role, 'status_verifikasi' => 'terverifikasi',
        ]);
    }

    public function test_session_habis_setelah_5_menit_tidak_aktif(): void
    {
        $this->assertSame(5, config('session.lifetime'));
    }

    public function test_halaman_dikirim_dengan_no_store_agar_tombol_back_tidak_menampilkan_cache(): void
    {
        $response = $this->get('/login')->assertOk();

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_user_yang_sudah_login_tidak_bisa_membuka_form_login_lagi(): void
    {
        $this->actingAs($this->verifiedUser())
            ->get('/login')
            ->assertRedirect(route('dashboard'));
    }

    public function test_setelah_logout_halaman_terlindungi_tidak_bisa_dibuka(): void
    {
        $this->actingAs($this->verifiedUser())
            ->post('/logout')
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_membuka_logout_lewat_address_bar_tidak_error_405(): void
    {
        $this->get('/logout')->assertRedirect(route('home'));

        $this->actingAs($this->verifiedUser())
            ->get('/logout')
            ->assertRedirect(route('dashboard'));
    }

    public function test_logout_karena_tidak_aktif_menampilkan_pesan_di_halaman_landing(): void
    {
        $this->actingAs($this->verifiedUser())
            ->post('/logout', ['reason' => 'timeout'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('info');

        $this->assertGuest();
        $this->get('/')->assertOk()->assertSee('Sesi berakhir karena tidak ada aktivitas');
    }

    public function test_keep_alive_butuh_login(): void
    {
        $this->getJson('/session/keep-alive')->assertUnauthorized();

        $this->actingAs($this->verifiedUser())
            ->getJson('/session/keep-alive')
            ->assertNoContent();
    }

    public function test_419_pada_logout_berakhir_di_halaman_landing(): void
    {
        $request = Request::create('/logout', 'POST');

        $response = PageExpiredHandler::handle(new Response('Page Expired', 419), $request);

        $this->assertTrue($response->isRedirect(route('home')));
    }

    public function test_response_selain_419_tidak_diubah(): void
    {
        $original = new Response('ok', 200);

        $this->assertSame($original, PageExpiredHandler::handle($original, Request::create('/login', 'POST')));
    }
}