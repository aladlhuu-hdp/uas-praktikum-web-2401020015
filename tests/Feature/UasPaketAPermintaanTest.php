<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\Ruang;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UasPaketAPermintaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pemohon1;
    protected User $pemohon2;
    protected Ruang $rg01;
    protected Ruang $rg02;
    protected Permintaan $rs01;
    protected Permintaan $rs02;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@kampus.test')->firstOrFail();
        $this->pemohon1 = User::where('email', 'pemohon1@kampus.test')->firstOrFail();
        $this->pemohon2 = User::where('email', 'pemohon2@kampus.test')->firstOrFail();
        $this->rg01 = Ruang::where('kode', 'RG01')->firstOrFail();
        $this->rg02 = Ruang::where('kode', 'RG02')->firstOrFail();
        $this->rs01 = Permintaan::where('kode', 'RS01')->firstOrFail();
        $this->rs02 = Permintaan::where('kode', 'RS02')->firstOrFail();
    }

    public function test_skenario_1_pemohon_1_membuat_permintaan_rg02(): void
    {
        // Kirim juga user_id dan status palsu untuk memastikan server mengabaikannya
        $response = $this->actingAs($this->pemohon1)->post(route('permintaan.store'), [
            'ruang_id' => $this->rg02->id,
            'catatan' => 'Rapat kelompok riset',
            'user_id' => $this->pemohon2->id,
            'status' => 'disetujui',
        ]);

        $response->assertRedirect(route('permintaan.index'));

        $baru = Permintaan::where('kode', 'RS03')->first();
        $this->assertNotNull($baru);
        $this->assertSame($this->pemohon1->id, $baru->user_id);
        $this->assertSame($this->rg02->id, $baru->ruang_id);
        $this->assertSame('Rapat kelompok riset', $baru->catatan);
        $this->assertSame('menunggu', $baru->status);

        // Daftar pribadi hanya menampilkan milik pemohon_1, bukan RS02 milik pemohon_2
        $daftar = $this->actingAs($this->pemohon1)->get(route('permintaan.index'));
        $daftar->assertOk();
        $daftar->assertSee('RS01');
        $daftar->assertSee('RS03');
        $daftar->assertSee('Ruang Seminar');
        $daftar->assertSee('Rapat kelompok riset');
        $daftar->assertDontSee('RS02');
    }

    public function test_skenario_2_admin_memutuskan_rs01_dan_rs02(): void
    {
        // Admin melihat kedua permintaan
        $dasbor = $this->actingAs($this->admin)->get(route('permintaan.index'));
        $dasbor->assertOk();
        $dasbor->assertSee('RS01');
        $dasbor->assertSee('RS02');
        $dasbor->assertSee('pemohon_1');
        $dasbor->assertSee('pemohon_2');

        // Setujui RS01
        $this->actingAs($this->admin)
            ->patch(route('permintaan.putusan', $this->rs01), [
                'status' => 'disetujui',
                'catatan_admin' => 'Silakan gunakan lab sesuai jadwal.',
            ])
            ->assertRedirect(route('permintaan.show', $this->rs01));

        // Tolak RS02
        $this->actingAs($this->admin)
            ->patch(route('permintaan.putusan', $this->rs02), [
                'status' => 'ditolak',
                'catatan_admin' => 'Ruang seminar sedang direnovasi.',
            ])
            ->assertRedirect(route('permintaan.show', $this->rs02));

        $this->rs01->refresh();
        $this->rs02->refresh();

        $this->assertSame('disetujui', $this->rs01->status);
        $this->assertSame('Silakan gunakan lab sesuai jadwal.', $this->rs01->catatan_admin);
        $this->assertSame('ditolak', $this->rs02->status);
        $this->assertSame('Ruang seminar sedang direnovasi.', $this->rs02->catatan_admin);

        // Pemohon 1 melihat catatan admin untuk RS01
        $this->actingAs($this->pemohon1)
            ->get(route('permintaan.show', $this->rs01))
            ->assertOk()
            ->assertSee('disetujui')
            ->assertSee('Silakan gunakan lab sesuai jadwal.');
    }

    public function test_skenario_3_pemohon_1_ditolak_mengakses_detail_rs02(): void
    {
        $response = $this->actingAs($this->pemohon1)
            ->get(route('permintaan.show', $this->rs02));

        $response->assertForbidden();
    }

    public function test_skenario_4_pemohon_1_ditolak_mengirim_putusan_rs01(): void
    {
        $response = $this->actingAs($this->pemohon1)
            ->patch(route('permintaan.putusan', $this->rs01), [
                'status' => 'disetujui',
                'catatan_admin' => 'Bypass oleh pemohon',
            ]);

        $response->assertForbidden();

        $this->rs01->refresh();
        $this->assertSame('menunggu', $this->rs01->status);
        $this->assertNull($this->rs01->catatan_admin);
    }

    public function test_skenario_5_validasi_ruang_tidak_ada_atau_catatan_kosong(): void
    {
        $jumlahAwal = Permintaan::count();

        $this->actingAs($this->pemohon1)
            ->from(route('permintaan.create'))
            ->post(route('permintaan.store'), [
                'ruang_id' => 9999,
                'catatan' => '',
            ])
            ->assertRedirect(route('permintaan.create'))
            ->assertSessionHasErrors(['ruang_id', 'catatan']);

        $this->assertSame($jumlahAwal, Permintaan::count());
    }

    public function test_skenario_6_batalkan_permintaan_baru_dan_larangan_putusan_ulang(): void
    {
        // Buat permintaan baru oleh pemohon_1
        $this->actingAs($this->pemohon1)->post(route('permintaan.store'), [
            'ruang_id' => $this->rg02->id,
            'catatan' => 'Rapat kelompok riset',
        ]);

        $baru = Permintaan::where('kode', 'RS03')->firstOrFail();

        // Pemohon 2 tidak boleh membatalkan RS03 milik pemohon 1
        $this->actingAs($this->pemohon2)
            ->patch(route('permintaan.batal', $baru))
            ->assertForbidden();

        // Pemohon 1 membatalkan RS03 yang masih menunggu
        $this->actingAs($this->pemohon1)
            ->patch(route('permintaan.batal', $baru))
            ->assertRedirect(route('permintaan.index'));

        $baru->refresh();
        $this->assertSame('dibatalkan', $baru->status);

        // Admin memutuskan RS01 -> disetujui
        $this->actingAs($this->admin)->patch(route('permintaan.putusan', $this->rs01), [
            'status' => 'disetujui',
            'catatan_admin' => 'Disetujui pertama kali.',
        ]);

        // Admin mencoba memutuskan ulang RS01 yang sudah final -> ditolak
        $this->actingAs($this->admin)
            ->from(route('permintaan.show', $this->rs01))
            ->patch(route('permintaan.putusan', $this->rs01), [
                'status' => 'ditolak',
                'catatan_admin' => 'Coba ubah keputusan.',
            ])
            ->assertSessionHasErrors(['status']);

        $this->rs01->refresh();
        $this->assertSame('disetujui', $this->rs01->status);
        $this->assertSame('Disetujui pertama kali.', $this->rs01->catatan_admin);
    }

    public function test_output_catatan_aman_dari_xss(): void
    {
        $payload = '<script>alert("xss")</script>';

        $this->actingAs($this->pemohon1)->post(route('permintaan.store'), [
            'ruang_id' => $this->rg01->id,
            'catatan' => $payload,
        ]);

        $baru = Permintaan::where('kode', 'RS03')->firstOrFail();

        $response = $this->actingAs($this->pemohon1)->get(route('permintaan.show', $baru));
        $response->assertOk();
        $response->assertDontSee($payload, false);
        $response->assertSee(e($payload), false);
    }

    public function test_guest_diarahkan_ke_login_dan_login_mengarah_ke_permintaan(): void
    {
        $this->get(route('permintaan.index'))->assertRedirect(route('login'));

        $this->post(route('login.proses'), [
            'email' => 'pemohon1@kampus.test',
            'password' => 'password',
        ])->assertRedirect(route('permintaan.index'));

        $this->assertAuthenticatedAs($this->pemohon1);
    }
}
