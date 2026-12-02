<?php

namespace App\Notifications;

use App\Models\Barang;
use App\Models\StockOpnameBarang;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class OpnameSelisihWebPush extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Barang $barang, public StockOpnameBarang $opname) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class, 'database'];
    }

    private function pesan(): array
    {
        $b = $this->barang;
        $rak = $b->rak;
        $lokasi = $rak ? " — Rak {$rak->kode_rak} ({$rak->nama_lokasi})" : '';

        return [
            'title' => "Selisih opname: {$b->nama}",
            'body' => "Tercatat {$this->opname->jumlah_tercatat}, fisik {$this->opname->jumlah_fisik} — selisih {$this->opname->selisih} · stok sistem {$b->stok} {$b->satuan}{$lokasi}",
            'url' => route('stock-opname-barang.riwayat', $b->id),
            // Kondisi barang & stok untuk pusat notifikasi in-app
            'status' => 'selisih',
            'label' => 'Selisih',
            'kode_barang' => $b->kode_barang,
            'stok' => (int) $b->stok,
            'stok_minimum' => (int) $b->stok_minimum,
            'satuan' => $b->satuan,
            'kategori' => $b->kategori?->nama,
            'rak' => $rak ? "{$rak->kode_rak} · {$rak->nama_lokasi}" : null,
            'selisih' => (int) $this->opname->selisih,
        ];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        $p = $this->pesan();

        return (new WebPushMessage)
            ->title($p['title'])
            ->body($p['body'])
            ->tag("opname-selisih-{$this->opname->id}")
            ->icon('/favicon.ico')
            ->data(['url' => $p['url']]);
    }

    /** Notifikasi in-app (tabel notifications) — payload sama dengan push. */
    public function toArray(object $notifiable): array
    {
        return $this->pesan();
    }

    /**
     * Kirim ke admin. In-app selalu tersimpan; push hanya keluar bagi yang punya langganan.
     * ponytail: dedup cache 24 jam per barang×user — longgarkan jika opname rangkap per barang wajib tiap selisih.
     */
    public static function kirim(Barang $barang, StockOpnameBarang $opname): void
    {
        $penerima = User::where('role', 'admin')
            ->get()
            ->filter(fn (User $user) => Cache::add(
                "webpush:opname-selisih:{$barang->id}:{$user->id}",
                1,
                now()->addDay(),
            ));

        NotificationFacade::send($penerima, new self($barang, $opname));
    }
}
