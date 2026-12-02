<?php

namespace App\Notifications;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class StokMenipisWebPush extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Barang $barang) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class, 'database'];
    }

    private function pesan(): array
    {
        $b = $this->barang;
        $rak = $b->rak;
        $lokasi = $rak ? " — Rak {$rak->kode_rak} ({$rak->nama_lokasi})" : '';
        $habis = (int) $b->stok <= 0;

        return [
            'title' => ($habis ? 'Stok habis: ' : 'Stok menipis: ') . $b->nama,
            'body' => $habis
                ? "Stok 0 {$b->satuan} (min. {$b->stok_minimum}){$lokasi}"
                : "Sisa {$b->stok} {$b->satuan} (min. {$b->stok_minimum}){$lokasi}",
            'url' => route('barang.show', $b->id),
            // Kondisi barang & stok untuk pusat notifikasi in-app
            'status' => $habis ? 'habis' : 'menipis',
            'label' => $habis ? 'Habis' : 'Menipis',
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
     * Kirim ke admin + pimpinan. In-app selalu tersimpan; push hanya keluar bagi yang punya langganan.
     * ponytail: dedup cache 24 jam per barang×user — naikkan jadi per-event kalau butuh hitung ulang waktu.
     */
    public static function kirim(Barang $barang): void
    {
        $penerima = User::whereIn('role', ['admin', 'pimpinan'])
            ->get()
            ->filter(fn (User $user) => Cache::add(
                "webpush:stok-menipis:{$barang->id}:{$user->id}",
                1,
                now()->addDay(),
            ));

        NotificationFacade::send($penerima, new self($barang));
    }
}
