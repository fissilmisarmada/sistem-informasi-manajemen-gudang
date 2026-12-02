<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\MutasiBarang;
use Illuminate\Http\Request;

class PencarianController extends Controller
{
    public function lookupInput(Request $request)
    {
        $kodeBarang = trim((string) $request->input('kode_barang'));

        if ($kodeBarang === '') {
            return response()->json(['found' => false]);
        }

        $barang = Barang::with('kategori')->where('kode_barang', $kodeBarang)->first();

        if (!$barang) {
            return response()->json(['found' => false]);
        }

        $ket    = $barang->keterangan ?? [];
        $isBuku = $barang->kategori?->kode_kategori === 'BKU';

        return response()->json([
            'found' => true,
            'barang' => [
                'nama' => $barang->nama,
                'kategori_id' => $barang->kategori_id,
                'kategori' => $barang->kategori?->nama,
                'satuan' => $barang->satuan,
                'stok' => $barang->stok,
                'gambar' => $barang->gambar ? asset('storage/' . $barang->gambar) : null,
                'is_buku' => $isBuku,
                'isbn' => $isBuku ? ($ket['isbn'] ?? null) : null,
                'jumlah_halaman' => $isBuku ? ($ket['jumlah_halaman'] ?? null) : null,
                'kategori_asli' => $isBuku ? ($ket['kategori_asli'] ?? null) : null,
            ],
        ]);
    }

    public function input()
    {
        return view('pencarian.input', [
            'kategoris' => Kategori::orderBy('nama')->get(),
            'raks' => \App\Models\Rak::orderBy('kode_rak')->get(),
        ]);
    }

    /**
     * Metadata buku dari OpenLibrary untuk barcode ISBN (978/979… atau ISBN-10).
     * Hasil dinormalisasi; tidak ketemu → found=false supaya klien mengosongkan field.
     */
    public function lookupIsbn(Request $request)
    {
        $isbn = preg_replace('/[^0-9Xx]/', '', (string) $request->input('isbn'));

        if (!preg_match('/^(97[89]\d{10}|\d{9}[\dXx])$/', $isbn)) {
            return response()->json(['found' => false]);
        }

        $doc = \Illuminate\Support\Facades\Cache::remember("openlibrary:isbn:{$isbn}", now()->addDay(), function () use ($isbn) {
            try {
                $res = \Illuminate\Support\Facades\Http::timeout(6)->acceptJson()
                    ->withHeaders(['User-Agent' => config('app.name') . ' gudang'])
                    ->get('https://openlibrary.org/search.json', [
                        'isbn' => $isbn,
                        'fields' => 'title,author_name,number_of_pages_median,subject',
                        'limit' => 1,
                    ]);

                return $res->successful() ? ($res->json('docs.0') ?: []) : [];
            } catch (\Throwable) {
                return [];
            }
        });

        if (!$doc) {
            return response()->json(['found' => false]);
        }

        $join = fn (?array $v, int $n) => $v ? implode(', ', array_slice($v, 0, $n)) : null;

        return response()->json([
            'found' => true,
            'isbn' => $isbn,
            'judul' => $doc['title'] ?? null,
            'jumlah_halaman' => $doc['number_of_pages_median'] ?? null,
            'penulis' => $join($doc['author_name'] ?? null, 3),
            'kategori' => $join($doc['subject'] ?? null, 3),
        ]);
    }

    public function prosesInput(Request $request)
    {
        $data = $request->validate([
            'kategori_id' => 'required|exists:kategori,id',
            'rak_id' => 'required|exists:rak,id',
            'kode_barang' => 'required|string|max:100',
            'jumlah' => 'required|integer|min:1',
        ]);

        $barang = Barang::where('kode_barang', $data['kode_barang'])->first();

        if ($barang) {
            MutasiBarang::catat($barang, $request->user(), 'masuk', $data['jumlah'], 'Input melalui scan barcode');

            $barang->update(['rak_id' => $data['rak_id']]);

            return back()->with('success', "{$barang->nama} berhasil ditambahkan {$data['jumlah']} {$barang->satuan}.");
        }

        return view('pencarian.input', [
            'kategoris' => Kategori::orderBy('nama')->get(),
            'raks' => \App\Models\Rak::orderBy('kode_rak')->get(),
            'manualData' => $data,
        ])->with('warning', 'Barcode belum dikenali. Lengkapi data barang secara manual.');
    }

    public function simpanInputManual(Request $request)
    {
        $data = $request->validate([
            'kategori_id' => 'required|exists:kategori,id',
            'rak_id' => 'required|exists:rak,id',
            'kode_barang' => 'required|string|max:100|unique:barang,kode_barang',
            'nama' => 'required|string|max:255',
            'gambar' => 'nullable|image|max:2048',
            'jumlah' => 'required|integer|min:1',
            'isbn' => 'nullable|string|max:30',
            'jumlah_halaman' => 'nullable|integer|min:1|max:99999',
            'kategori_asli' => 'nullable|string|max:100',
        ]);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('barang', 'public');
        }

        $kat = Kategori::find($data['kategori_id']);
        // detail buku hanya untuk kategori Buku; selain itu keterangan dikosongkan
        $ket = $kat?->kode_kategori === 'BKU' ? array_filter([
            'isbn' => trim((string) $request->isbn),
            'kategori_asli' => trim((string) $request->kategori_asli),
            'jumlah_halaman' => $request->filled('jumlah_halaman') ? (int) $request->jumlah_halaman : null,
        ], fn ($v) => $v !== '' && $v !== null) : [];

        $barang = Barang::create([
            'kategori_id' => $data['kategori_id'],
            'rak_id' => $data['rak_id'],
            'kode_barang' => $data['kode_barang'],
            'nama' => $data['nama'],
            'gambar' => $data['gambar'] ?? null,
            'satuan' => 'pcs',
            'stok' => 0,
            'keterangan' => $ket ?: null,
            'stok_minimum' => Barang::stokMinimumForKategori($kat?->kode_kategori),
        ]);

        MutasiBarang::catat($barang, $request->user(), 'masuk', $data['jumlah'], 'Input barang baru melalui scan barcode');

        return redirect()->route('pencarian.input')->with('success', "Barang {$barang->nama} berhasil ditambahkan.");
    }

    /**
     * Pencarian global: mencari di semua barang gudang (termasuk buku)
     * Buku disimpan sebagai Barang dengan kategori_id = 'BKU'
     */
    public function index(Request $request)
    {
        $q          = $request->input('q', '');
        $kategori_id = $request->input('kategori_id');
        $tipe       = $request->input('tipe', 'semua'); // semua | buku | barang

        // Ambil ID kategori Buku
        $bukuKategoriId = Kategori::bukuId();

        $query = Barang::with(['kategori', 'rak']);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('kode_barang', 'like', "%{$q}%");
            });
        }

        // Filter berdasarkan tipe (buku/barang/semua)
        if ($tipe === 'buku' && $bukuKategoriId) {
            $query->where('kategori_id', $bukuKategoriId);
        } elseif ($tipe === 'barang' && $bukuKategoriId) {
            $query->where('kategori_id', '!=', $bukuKategoriId);
        }

        // Filter berdasarkan kategori
        if ($kategori_id) {
            $query->where('kategori_id', $kategori_id);
        }

        $barang = $query->orderBy('nama')->get();

        // Pisahkan buku dan barang lainnya untuk penghitungan di view
        $buku = $barang->filter(fn($item) => $item->kategori_id == $bukuKategoriId);
        $barangLain = $barang->filter(fn($item) => $item->kategori_id != $bukuKategoriId);

        $kategoris   = Kategori::orderBy('nama')->get();
        $totalHasil  = $barang->count();

        return view('pencarian.index', compact('buku', 'barangLain', 'barang', 'kategoris', 'q', 'tipe', 'kategori_id', 'totalHasil'));
    }
}

