<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporAndAnalitikAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_pages_render_smart_way_branding_without_citizen_verification(): void
    {
        foreach (['/', '/peta', '/lapor', '/posko'] as $path) {
            $res = $this->get($path)->assertOk();
            $res->assertSee('logo-bandar-lampung.png', false);
            $res->assertDontSee('tapis-strip', false);
            $res->assertDontSee('Konfirmasi (+1 Warga)');
            $res->assertDontSee('Konfirmasi Kejadian (+1 Warga)');
            $res->assertDontSee('Analitik &amp; Tren', false);
        }
    }

    public function test_guest_and_non_admin_cannot_access_admin_portal_or_confirmation_api(): void
    {
        $adminRoutes = ['/admin', '/admin/laporan', '/admin/posko', '/admin/spasial', '/admin/analitik', '/analitik', '/command-center'];

        foreach ($adminRoutes as $route) {
            $this->get($route)->assertRedirect(route('home'));
        }
        $this->postJson('/api/laporan-banjir/1/konfirmasi')->assertUnauthorized();

        $warga = User::factory()->create(['role' => 'masyarakat']);
        foreach ($adminRoutes as $route) {
            $this->actingAs($warga)->get($route)->assertRedirect(route('home'));
        }
        $this->actingAs($warga)->postJson('/api/laporan-banjir/1/konfirmasi')->assertForbidden();
    }

    public function test_admin_can_access_all_dedicated_admin_portal_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Smart-Way Admin Console');
        $this->actingAs($admin)->get('/admin/laporan')->assertOk()->assertSee('Verifikasi Laporan Banjir Masuk');
        $this->actingAs($admin)->get('/admin/posko')->assertOk()->assertSee('Manajemen CRUD Posko TES');
        $this->actingAs($admin)->get('/admin/spasial')->assertOk()->assertSee('Manajemen CRUD Titik Banjir');
        $this->actingAs($admin)->get('/admin/analitik')->assertOk()->assertSee('Analitik Curah Hujan');
        $this->actingAs($admin)->get('/analitik')->assertRedirect(route('admin.analitik'));
        $this->actingAs($admin)->get('/command-center')->assertRedirect(route('admin.dashboard'));
    }

    public function test_citizen_can_submit_and_track_flood_report_with_coordinates(): void
    {
        $create = $this->postJson('/api/laporan-banjir', [
            'lat' => -5.4215,
            'lng' => 105.2612,
            'kecamatan' => 'KEDAMAIAN',
            'nama_lokasi' => 'Jl. Antasari Depan Pasar',
            'nama_pelapor' => 'Budi RT 03',
            'tinggi_air_cm' => 65,
            'periode' => '2026-10',
            'keterangan' => 'Air meluap ke jalan utama',
        ]);

        $create->assertCreated()
            ->assertJsonPath('status_verifikasi', 'Menunggu Verifikasi')
            ->assertJsonPath('kecamatan', 'KEDAMAIAN');

        $kode = $create->json('kode_tiket');
        $this->assertNotEmpty($kode);

        $this->getJson('/api/laporan-banjir/lacak/'.$kode)
            ->assertOk()
            ->assertJsonPath('kode_tiket', $kode)
            ->assertJsonPath('nama_lokasi', 'Jl. Antasari Depan Pasar')
            ->assertJsonPath('status_verifikasi', 'Menunggu Verifikasi')
            ->assertJsonPath('tinggi_air_cm', 65);
    }
}
