<?php

namespace App\Notifications;

use App\Models\Barang;
use App\Models\StockOpnameBarang;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class OpnameSelisihWebPush extends Notification
{
    public function __construct(public Barang $barang, public StockOpnameBarang $opname) {}

    public function via(object $notifiable): array
    {
        // database dulu; sinkron (tanpa queue) agar tak bergantung queue worker.
        return ['database', WebPushChannel::class];
    }

    private function pesan(): array
    {
        $b = $this->barang->loadMissing(['rak', 'kategori']);
        $rak = $b->rak;
        $lokasi = $rak ? " — Rak {$rak->kode_rak} ({$rak->nama_lokasi})" : '';

        return [
            'title' => "Selisih opname: {$b->nama}",
            'body' => "Tercatat {$this->opname->jumlah_tercatat}, fisik {$this->opname->jumlah_fisik} — selisih {$this->opname->selisih} · stok sistem {$b->stok} {$b->satuan}{$lokasi}",
            // Relatif: klik tidak ikut APP_URL yang bisa berbeda origin dengan yang dibuka.
            'url' => route('stock-opname-barang.riwayat', $b->id, false),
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

    /** Kirim ke admin, sinkron; kegagalan push tidak menggagalkan opname tersimpan. */
    public static function kirim(Barang $barang, StockOpnameBarang $opname): void
    {
        $penerima = User::where('role', 'admin')->get();

        try {
            NotificationFacade::send($penerima, new self($barang, $opname));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
