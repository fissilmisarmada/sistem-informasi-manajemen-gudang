<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TambahBarangStaffTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_tombol_tambah_barang_tampil_untuk_admin_dan_staff(): void
    {
        foreach (['admin', 'staff'] as $role) {
            $this->actingAs($this->user($role))
                ->get(route('barang.index'))
                ->assertOk()
                ->assertSee('fab-add', false)
                ->assertSee(route('barang.create'), false);
        }
    }

    public function test_pimpinan_tidak_melihat_tombol_tambah_barang(): void
    {
        $this->actingAs($this->user('pimpinan'))
            ->get(route('barang.index'))
            ->assertOk()
            ->assertDontSee('fab-add', false);
    }

    public function test_staff_bisa_membuka_form_dan_menyimpan_barang_baru(): void
    {
        $kategori = Kategori::firstOrCreate(['kode_kategori' => 'ATK'], ['nama' => 'Alat Tulis Kantor']);
        $rak = Rak::create(['kode_rak' => 'B9', 'nama_lokasi' => 'Ruang uji', 'kapasitas' => 10]);
        $staff = $this->user('staff');

        $this->actingAs($staff)->get(route('barang.create'))->assertOk()->assertSee('Simpan Barang');

        $this->actingAs($staff)->post(route('barang.store'), [
            'kode_barang' => 'ATK-STF-1',
            'nama' => 'Spidol Uji',
            'kategori_id' => $kategori->id,
            'rak_id' => $rak->id,
            'satuan' => 'pcs',
            'stok' => 5,
        ])->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['kode_barang' => 'ATK-STF-1', 'nama' => 'Spidol Uji']);
    }
}
