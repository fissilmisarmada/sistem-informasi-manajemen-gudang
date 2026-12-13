<?php

namespace App\Http\Controllers;

use App\Notifications\StokMenipisWebPush;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|string|max:1024',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
        ]);

        $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
        );

        return response()->noContent();
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|string|max:1024',
        ]);

        $request->user()->deletePushSubscription($data['endpoint']);

        return response()->noContent();
    }

    /** Daftar notifikasi in-app terbaru + jumlah belum dibaca. */
    public function index(Request $request)
    {
        $user = $request->user();

        // Alert menipis/habis yang barangnya sudah pulih tidak boleh tampil lagi.
        StokMenipisWebPush::bersihkanKedaluarsa($user);

        return response()->json([
            'belum_dibaca' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->latest()->limit(15)->get()->map(fn ($n) => [
                'id' => $n->id,
                'judul' => $n->data['title'] ?? 'Notifikasi',
                'isi' => $n->data['body'] ?? '',
                'url' => $n->data['url'] ?? null,
                'dibaca' => $n->read_at !== null,
                'waktu' => $n->created_at->locale('id')->diffForHumans(),
                // Keadaan barang & stok (null untuk notifikasi lama tanpa payload ini)
                'status' => $n->data['status'] ?? null,
                'label' => $n->data['label'] ?? null,
                'kode_barang' => $n->data['kode_barang'] ?? null,
                'kategori' => $n->data['kategori'] ?? null,
                'stok' => $n->data['stok'] ?? null,
                'stok_minimum' => $n->data['stok_minimum'] ?? null,
                'satuan' => $n->data['satuan'] ?? null,
                'rak' => $n->data['rak'] ?? null,
                'selisih' => $n->data['selisih'] ?? null,
            ]),
        ]);
    }

    /** Tandai satu notifikasi sudah dibaca. */
    public function baca(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['belum_dibaca' => $request->user()->unreadNotifications()->count()]);
    }

    /** Tandai semua notifikasi sudah dibaca. */
    public function bacaSemua(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['belum_dibaca' => 0]);
    }
}
