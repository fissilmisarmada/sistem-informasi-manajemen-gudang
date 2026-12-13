<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use App\Notifications\OpnameSelisihWebPush;
use App\Notifications\StokMenipisWebPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    private function subscriber(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->updatePushSubscription("https://push.test/{$role}/{$user->id}", 'p256dh-key', 'auth-key');

        return $user;
    }

    private function buatBarang(int $stok, int $stokMinimum): Barang
    {
        $kategori = Kategori::firstOrCreate(['kode_kategori' => 'TST'], ['nama' => 'Test']);

        return Barang::create([
            'kode_barang' => 'BRG-'.uniqid(),
            'nama' => 'Bolt M8',
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'stok' => $stok,
            'stok_minimum' => $stokMinimum,
        ]);
    }

    public function test_subscribe_dan_unsubscribe_endpoints(): void
    {
        $user = $this->subscriber('admin');

        $this->actingAs($user)->postJson(route('notifikasi.subscribe'), [
            'endpoint' => 'https://push.test/sub-1',
            'keys' => ['p256dh' => 'k1', 'auth' => 'a1'],
        ])->assertNoContent();
        $this->assertDatabaseHas('push_subscriptions', ['endpoint' => 'https://push.test/sub-1']);

        $this->actingAs($user)->deleteJson(route('notifikasi.unsubscribe'), [
            'endpoint' => 'https://push.test/sub-1',
        ])->assertNoContent();
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => 'https://push.test/sub-1']);
    }

    public function test_staff_dilarang_subscribe(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->postJson(route('notifikasi.subscribe'), [
            'endpoint' => 'https://push.test/forbidden',
            'keys' => ['p256dh' => 'k1', 'auth' => 'a1'],
        ])->assertForbidden();
    }

    public function test_mutasi_keluar_menyeberang_menipis_notifikasi_admin_dan_pimpinan(): void
    {
        Notification::fake();
        $admin = $this->subscriber('admin');
        $pimpinan = $this->subscriber('pimpinan');
        $staff = User::factory()->create(['role' => 'staff']);
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);

        $this->actingAs($staff)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 3, // 12 → 9, menyeberang ke menipis
        ])->assertRedirect();

        Notification::assertSentTo([$admin, $pimpinan], StokMenipisWebPush::class);
        Notification::assertNotSentTo($staff, StokMenipisWebPush::class);
    }

    public function test_tidak_notifikasi_jika_tidak_menyeberang_menipis(): void
    {
        Notification::fake();
        $admin = $this->subscriber('admin');
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);

        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 1, // 12 → 11, masih di atas minimum
        ])->assertRedirect();

        Notification::assertNotSentTo($admin, StokMenipisWebPush::class);
    }

    public function test_notifikasi_stok_terkirim_lagi_setelah_stok_pulih(): void
    {
        Notification::fake();
        $admin = $this->subscriber('admin');
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);
        $mutasi = ['barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3];

        $this->actingAs($admin)->post(route('mutasi-barang.store'), $mutasi)->assertRedirect(); // 9 → kirim
        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'masuk', 'jumlah' => 4,
        ])->assertRedirect(); // 13
        $this->actingAs($admin)->post(route('mutasi-barang.store'), $mutasi)->assertRedirect(); // 10 → menipis lagi

        Notification::assertSentToTimes($admin, StokMenipisWebPush::class, 2);
    }

    public function test_opname_selisih_notifikasi_admin_saja(): void
    {
        Notification::fake();
        $admin = $this->subscriber('admin');
        $pimpinan = $this->subscriber('pimpinan');
        $barang = $this->buatBarang(stok: 10, stokMinimum: 0);

        $this->actingAs($admin)->post(route('stock-opname-barang.store', $barang->id), [
            'jumlah_fisik' => 7, // selisih 3
        ])->assertRedirect();

        Notification::assertSentTo($admin, OpnameSelisihWebPush::class);
        Notification::assertNotSentTo($pimpinan, OpnameSelisihWebPush::class);
    }

    public function test_opname_tanpa_selisih_tidak_notifikasi(): void
    {
        Notification::fake();
        $admin = $this->subscriber('admin');
        $barang = $this->buatBarang(stok: 10, stokMinimum: 0);

        $this->actingAs($admin)->post(route('stock-opname-barang.store', $barang->id), [
            'jumlah_fisik' => 10,
        ])->assertRedirect();

        Notification::assertNotSentTo($admin, OpnameSelisihWebPush::class);
    }

    public function test_notifikasi_inapp_tersimpan_tanpa_langganan_push(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $staff = User::factory()->create(['role' => 'staff']);
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);

        $this->actingAs($staff)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3,
        ])->assertRedirect();

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, $pimpinan->notifications()->count());
        $this->assertSame(0, $staff->notifications()->count());

        $data = $admin->notifications()->first()->data;
        $this->assertStringContainsString('Stok menipis', $data['title']);
        // Keadaan barang & stok ikut tersimpan untuk pusat notifikasi
        $this->assertSame('menipis', $data['status']);
        $this->assertSame('Menipis', $data['label']);
        $this->assertSame(9, $data['stok']);
        $this->assertSame(10, $data['stok_minimum']);
        $this->assertSame('pcs', $data['satuan']);
        $this->assertSame('Test', $data['kategori']);
        $this->assertSame($barang->kode_barang, $data['kode_barang']);
        $this->assertSame($barang->id, $data['barang_id']);
        // URL relatif: klik notifikasi tidak ikut APP_URL (penyebab halaman error saat diklik)
        $this->assertSame('/barang/'.$barang->id, $data['url']);
    }

    public function test_stok_habis_diberi_label_habis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barang = $this->buatBarang(stok: 3, stokMinimum: 1);

        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3, // 3 → 0
        ])->assertRedirect();

        $data = $admin->notifications()->first()->data;
        $this->assertSame('Stok habis: Bolt M8', $data['title']);
        $this->assertSame('habis', $data['status']);
        $this->assertSame('Habis', $data['label']);
        $this->assertSame(0, $data['stok']);
        $this->assertStringContainsString('Stok 0 pcs', $data['body']);
    }

    public function test_opname_selisih_inapp_hanya_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $barang = $this->buatBarang(stok: 10, stokMinimum: 0);

        $this->actingAs($admin)->post(route('stock-opname-barang.store', $barang->id), [
            'jumlah_fisik' => 7,
        ])->assertRedirect();

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $pimpinan->notifications()->count());

        $data = $admin->notifications()->first()->data;
        $this->assertSame('selisih', $data['status']);
        $this->assertSame('Selisih', $data['label']);
        $this->assertSame(10, $data['stok']);
        $this->assertSame(3, $data['selisih']);
        $this->assertStringContainsString('stok sistem 10 pcs', $data['body']);
    }

    public function test_index_dan_tandai_dibaca(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);
        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3,
        ])->assertRedirect();

        $res = $this->actingAs($admin)->getJson(route('notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 1)
            ->assertJsonPath('items.0.judul', 'Stok menipis: Bolt M8')
            ->assertJsonPath('items.0.status', 'menipis')
            ->assertJsonPath('items.0.label', 'Menipis')
            ->assertJsonPath('items.0.stok', 9)
            ->assertJsonPath('items.0.stok_minimum', 10)
            ->assertJsonPath('items.0.satuan', 'pcs')
            ->assertJsonPath('items.0.kategori', 'Test')
            ->assertJsonPath('items.0.kode_barang', $barang->kode_barang);

        $this->actingAs($admin)->postJson(route('notifikasi.baca', $res->json('items.0.id')))
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 0);

        $this->assertNotNull($admin->notifications()->first()->read_at);

        // notifikasi baru (barang lain) lalu tandai semua
        $lain = $this->buatBarang(stok: 3, stokMinimum: 1);
        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $lain->id, 'jenis' => 'keluar', 'jumlah' => 3,
        ])->assertRedirect();
        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)->postJson(route('notifikasi.bacaSemua'))
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 0);
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_staff_dilarang_akses_notifikasi_inapp(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)->getJson(route('notifikasi.index'))->assertForbidden();
        $this->actingAs($staff)->postJson(route('notifikasi.bacaSemua'))->assertForbidden();
    }

    public function test_mutasi_masuk_melebihi_minimum_menghapus_alert_menipis(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);

        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3, // 12 → 9 menipis
        ])->assertRedirect();
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, $pimpinan->notifications()->count());

        // Masuk tapi masih ≤ minimum (9 → 10) — alert belum boleh hilang.
        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'masuk', 'jumlah' => 1,
        ])->assertRedirect();
        $this->assertSame(1, $admin->notifications()->count());

        // Masuk melebihi minimum (10 → 14) — alert menipis dihapus dari semua penerima.
        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'masuk', 'jumlah' => 4,
        ])->assertRedirect();
        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(0, $pimpinan->notifications()->count());

        $this->actingAs($admin)->getJson(route('notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 0)
            ->assertJsonPath('items', []);
    }

    public function test_alert_menipis_basi_dibersihkan_saat_index_dibuka(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);

        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3, // 9 menipis
        ])->assertRedirect();
        $this->assertSame(1, $admin->notifications()->count());

        // Stok pulih di luar jalur mutasi (data lama sebelum resolusi otomatis).
        $barang->increment('stok', 10); // 19 > minimum

        $this->actingAs($admin)->getJson(route('notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 0)
            ->assertJsonPath('items', []);
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_barang_baru_di_bawah_minimum_notifikasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $kategori = Kategori::firstOrCreate(['kode_kategori' => 'TST'], ['nama' => 'Test']);

        $this->actingAs($admin)->post(route('barang.store'), [
            'kode_barang' => 'BRG-BARU-1',
            'nama' => 'Barang Baru',
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'stok' => 5, // di bawah minimum default 10
        ])->assertRedirect(route('barang.index'));

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, $pimpinan->notifications()->count());
        $this->assertSame('menipis', $admin->notifications()->first()->data['status']);
    }

    public function test_edit_kategori_menyebabkan_menipis_notifikasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $frn = Kategori::firstOrCreate(['kode_kategori' => 'FRN'], ['nama' => 'Furnitur']);
        $tst = Kategori::firstOrCreate(['kode_kategori' => 'TST'], ['nama' => 'Test']);
        $barang = $this->buatBarang(stok: 8, stokMinimum: 0);
        $barang->update(['kategori_id' => $frn->id]);

        $this->actingAs($admin)->put(route('barang.update', $barang->id), [
            'kode_barang' => $barang->kode_barang,
            'nama' => $barang->nama,
            'kategori_id' => $tst->id, // minimum berubah 0 → 10, stok 8 kini menipis
            'satuan' => 'pcs',
            'rak_id' => $barang->rak_id,
        ])->assertRedirect(route('barang.show', $barang->id));

        $this->assertSame(10, (int) $barang->refresh()->stok_minimum);
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_stok_habis_minimum_nol_notifikasi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barang = $this->buatBarang(stok: 3, stokMinimum: 0); // kategori FRN: minimum 0

        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 3, // 3 → 0 = habis, harus tetap dinotifikasi
        ])->assertRedirect();

        $data = $admin->notifications()->first()->data;
        $this->assertSame('habis', $data['status']);
        $this->assertSame(0, $data['stok_minimum']);
    }

    public function test_lonceng_tampil_untuk_admin_dan_pimpinan_saja(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($admin)->get(route('dashboard.admin'))->assertOk()->assertSee('notif-btn', false);
        $this->actingAs($pimpinan)->get(route('dashboard.pimpinan'))->assertOk()->assertSee('notif-btn', false);
        $this->actingAs($staff)->get(route('dashboard.staff'))->assertOk()->assertDontSee('notif-btn', false);
    }

    public function test_url_panel_notifikasi_relatif_agar_fetch_readall_bekerja(): void
    {
        // URL absolut (APP_URL) membuat fetch JS lintas origin gagal diam-diam di
        // origin lain (127.0.0.1 vs localhost) → "tandai semua dibaca" terasa mati.
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('data-baca-semua="/notifikasi/baca-semua"', false)
            ->assertSee('data-url="/notifikasi"', false);
    }

    public function test_baca_semua_via_post_biasa_seperti_fetch_js(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barang = $this->buatBarang(stok: 12, stokMinimum: 10);
        $this->actingAs($admin)->post(route('mutasi-barang.store'), [
            'barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 3,
        ])->assertRedirect();
        $this->assertSame(1, $admin->unreadNotifications()->count());

        // JS mengirim POST form-agnostic dengan header Accept JSON (bukan postJson).
        $this->actingAs($admin)
            ->post(route('notifikasi.bacaSemua'), [], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('belum_dibaca', 0);
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }
}
