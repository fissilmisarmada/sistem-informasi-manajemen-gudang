<?php

namespace App\Notifications;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class StokMenipisWebPush extends Notification
{
    public function __construct(public Barang $barang) {}

    public function via(object $notifiable): array
    {
        // database dulu: baris in-app harus tersimpan meski push gagal.
        // Tidak ShouldQueue: tanpa queue worker notifikasi tidak pernah terkirim.
        return ['database', WebPushChannel::class];
    }

    private function pesan(): array
    {
        $b = $this->barang->loadMissing(['rak', 'kategori']);
        $rak = $b->rak;
        $lokasi = $rak ? " — Rak {$rak->kode_rak} ({$rak->nama_lokasi})" : '';
        $habis = (int) $b->stok <= 0;

        return [
            'title' => ($habis ? 'Stok habis: ' : 'Stok menipis: ').$b->nama,
            'body' => $habis
                ? "Stok 0 {$b->satuan} (min. {$b->stok_minimum}){$lokasi}"
                : "Sisa {$b->stok} {$b->satuan} (min. {$b->stok_minimum}){$lokasi}",
            // Relatif (tanpa host): klik dari SW/in-app selalu ke origin yang sedang dibuka,
            // tidak ikut APP_URL (yang bisa https://localhost saat serve HTTP → halaman error).
            'url' => route('barang.show', $b->id, false),
            // Kondisi barang & stok untuk pusat notifikasi in-app
            'status' => $habis ? 'habis' : 'menipis',
            'label' => $habis ? 'Habis' : 'Menipis',
            'barang_id' => $b->id,
            'kode_barang' => $b->kode_barang,
            'stok' => (int) $b->stok,
            'stok_minimum' => (int) $b->stok_minimum,
            'satuan' => $b->satuan,
            'kategori' => $b->kategori?->nama,
            'rak' => $rak ? "{$rak->kode_rak} · {$rak->nama_lokasi}" : null,
        ];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        $p = $this->pesan();

        return (new WebPushMessage)
            ->title($p['title'])
            ->body($p['body'])
            ->tag("stok-menipis-{$this->barang->id}")
            ->icon('/favicon.ico')
            ->data(['url' => $p['url']]);
    }

    /** Notifikasi in-app (tabel notifications) — payload sama dengan push. */
    public function toArray(object $notifiable): array
    {
        return $this->pesan();
    }

    /**
     * Kirim ke admin + pimpinan, sinkron. In-app selalu tersimpan; push hanya keluar
     * bagi yang punya langganan. Kegagalan push tidak boleh menggagalkan mutasi yang
     * sudah tersimpan — cukup laporkan.
     */
    public static function kirim(Barang $barang): void
    {
        $penerima = User::whereIn('role', ['admin', 'pimpinan'])->get();

        try {
            NotificationFacade::send($penerima, new self($barang));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Baris notifikasi milik $user yang masih berupa alert menipis/habis. */
    private static function barisAlert(User $user)
    {
        return $user->notifications()
            ->where('type', self::class)
            ->get()
            ->filter(fn ($n) => in_array($n->data['status'] ?? null, ['menipis', 'habis'], true));
    }

    /**
     * Stok pulih: hapus alert menipis/habis barang ini dari pusat notifikasi
     * semua penerima — alert yang sudah tidak benar tidak boleh terus tampil
     * (mutasi adalah catatan historisnya, bukan baris notifikasi ini).
     * Payload lama tanpa barang_id dicocokkan lewat kode_barang.
     */
    public static function selesaikan(Barang $barang): void
    {
        User::whereIn('role', ['admin', 'pimpinan'])->get()
            ->each(fn (User $user) => self::barisAlert($user)
                ->filter(fn ($n) => ($n->data['barang_id'] ?? null) == $barang->id
                    || (($n->data['barang_id'] ?? null) === null && ($n->data['kode_barang'] ?? null) === $barang->kode_barang))
                ->each(fn ($n) => $n->delete()));
    }

    /**
     * Self-healing untuk alert basi yang telanjur ada sebelum resolusi otomatis:
     * alert menipis/habis yang barangnya sudah tidak menipis (atau sudah dihapus)
     * dibersihkan sebelum daftar ditampilkan.
     */
    public static function bersihkanKedaluarsa(User $user): void
    {
        $baris = self::barisAlert($user);
        if ($baris->isEmpty()) {
            return;
        }

        $ids = $baris->pluck('data.barang_id')->filter()->unique();
        $kodes = $baris->pluck('data.kode_barang')->filter()->unique();
        $barangs = Barang::query()
            ->when($ids->isNotEmpty(), fn ($q) => $q->orWhereIn('id', $ids))
            ->when($kodes->isNotEmpty(), fn ($q) => $q->orWhereIn('kode_barang', $kodes))
            ->get();
        $byId = $barangs->keyBy('id');
        $byKode = $barangs->keyBy('kode_barang');

        $baris->each(function ($n) use ($byId, $byKode) {
            $barang = $byId->get($n->data['barang_id'] ?? null)
                ?? $byKode->get($n->data['kode_barang'] ?? null);
            if (! $barang || ! $barang->isStokMenipis()) {
                $n->delete();
            }
        });
    }
}
