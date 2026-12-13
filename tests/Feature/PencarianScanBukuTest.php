<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Rak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PencarianScanBukuTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin-scan@gmail.com',
            'password' => 'rahasia123',
            'role' => 'admin',
        ]);
    }

    private function barang(string $kode, Kategori $kategori, ?array $ket = null): Barang
    {
        return Barang::create([
            'kode_barang' => $kode,
            'nama' => 'Contoh ' . $kode,
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'stok' => 3,
            'stok_minimum' => 10,
            'keterangan' => $ket,
        ]);
    }

    public function test_lookup_buku_mengisi_detail_buku(): void
    {
        $buku = Kategori::firstOrCreate(['kode_kategori' => 'BKU'], ['nama' => 'Buku']);
        $this->barang('BK-1', $buku, ['isbn' => '9786021234001', 'jumlah_halaman' => 220, 'kategori_asli' => 'Teknologi Informasi']);

        $this->actingAs($this->admin)
            ->getJson(route('pencarian.input.lookup', ['kode_barang' => 'BK-1']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('barang.is_buku', true)
            ->assertJsonPath('barang.isbn', '9786021234001')
            ->assertJsonPath('barang.jumlah_halaman', 220)
            ->assertJsonPath('barang.kategori_asli', 'Teknologi Informasi');
    }

    public function test_lookup_selain_buku_mengosongkan_detail_buku(): void
    {
        $atk = Kategori::create(['kode_kategori' => 'ATK', 'nama' => 'Alat Tulis Kantor']);
        $this->barang('ATK-1', $atk, ['isbn' => 'sisa-data-lama', 'jumlah_halaman' => 10, 'kategori_asli' => 'x']);

        $this->actingAs($this->admin)
            ->getJson(route('pencarian.input.lookup', ['kode_barang' => 'ATK-1']))
            ->assertOk()
            ->assertJsonPath('barang.is_buku', false)
            ->assertJsonPath('barang.isbn', null)
            ->assertJsonPath('barang.jumlah_halaman', null)
            ->assertJsonPath('barang.kategori_asli', null);
    }

    public function test_simpan_barang_baru_menerapkan_detail_buku_hanya_untuk_buku(): void
    {
        $buku = Kategori::firstOrCreate(['kode_kategori' => 'BKU'], ['nama' => 'Buku']);
        $atk = Kategori::create(['kode_kategori' => 'ATK', 'nama' => 'Alat Tulis Kantor']);
        $rak = Rak::create(['kode_rak' => 'A1', 'nama_lokasi' => 'Ruang modul', 'kapasitas' => 10]);

        $payload = [
            'rak_id' => $rak->id,
            'jumlah' => 1,
            'isbn' => '9786021234009',
            'jumlah_halaman' => 150,
            'kategori_asli' => 'Manajemen',
        ];

        $this->actingAs($this->admin)->post(route('pencarian.input.manual'), $payload + [
            'kategori_id' => $buku->id,
            'kode_barang' => 'BK-BARU',
            'nama' => 'Buku Baru',
        ]);

        $baru = Barang::where('kode_barang', 'BK-BARU')->firstOrFail();
        $this->assertSame('9786021234009', $baru->keterangan['isbn'] ?? null);
        $this->assertSame(150, $baru->keterangan['jumlah_halaman'] ?? null);
        $this->assertSame('Manajemen', $baru->keterangan['kategori_asli'] ?? null);

        $this->actingAs($this->admin)->post(route('pencarian.input.manual'), $payload + [
            'kategori_id' => $atk->id,
            'kode_barang' => 'ATK-BARU',
            'nama' => 'Pulpen Baru',
        ]);

        $this->assertNull(Barang::where('kode_barang', 'ATK-BARU')->firstOrFail()->keterangan);
    }

    public function test_lookup_isbn_mengambil_metadata_openlibrary(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => [[
            'title' => 'Fantastic Mr Fox',
            'author_name' => ['Roald Dahl'],
            'number_of_pages_median' => 96,
            'subject' => ['Fiction', 'Foxes'],
        ]]], 200)]);

        $this->actingAs($this->admin)
            ->getJson(route('pencarian.input.isbn', ['isbn' => '978-0-14-032872-1']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('isbn', '9780140328721')
            ->assertJsonPath('judul', 'Fantastic Mr Fox')
            ->assertJsonPath('jumlah_halaman', 96)
            ->assertJsonPath('penulis', 'Roald Dahl');

        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'https://openlibrary.org/search.json'));
    }

    public function test_lookup_isbn_bukan_isbn_tidak_memanggil_openlibrary(): void
    {
        Http::fake();

        $this->actingAs($this->admin)
            ->getJson(route('pencarian.input.isbn', ['isbn' => 'ATK-001']))
            ->assertOk()
            ->assertJsonPath('found', false);

        Http::assertNothingSent();
    }

    public function test_proses_barcode_tak_dikenal_hanya_satu_form_manual(): void
    {
        // Regresi: form manual server-side + client-side tampil bersamaan setelah
        // "Proses Barcode" lalu scan ulang → menu input manual terlihat double.
        $atk = Kategori::create(['kode_kategori' => 'ATK', 'nama' => 'Alat Tulis Kantor']);
        $rak = Rak::create(['kode_rak' => 'A1', 'nama_lokasi' => 'Ruang modul', 'kapasitas' => 10]);

        $res = $this->actingAs($this->admin)->post(route('pencarian.input.proses'), [
            'kategori_id' => $atk->id,
            'rak_id' => $rak->id,
            'kode_barang' => 'TAK-DIKENAL-1',
            'jumlah' => 2,
        ])->assertOk();

        $html = $res->getContent();
        $this->assertSame(1, substr_count($html, 'id="manual-client"'));
        $this->assertSame(1, substr_count($html, 'Simpan Barang Baru'));
        $this->assertSame(1, substr_count($html, 'Barcode Belum Dikenali'));
        // Form tunggal itu langsung tampil & terisi dari submit server.
        $res->assertSee('id="manual-kode"', false)
            ->assertSee('value="TAK-DIKENAL-1"', false)
            ->assertSee('style="display:block"', false);
    }

    public function test_lookup_isbn_gagal_api_tetap_mengosongkan(): void
    {
        Http::fake(['openlibrary.org/*' => Http::response('down', 503)]);

        $this->actingAs($this->admin)
            ->getJson(route('pencarian.input.isbn', ['isbn' => '9786021234999']))
            ->assertOk()
            ->assertJsonPath('found', false);
    }
}
