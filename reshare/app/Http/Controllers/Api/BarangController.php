<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBarangRequest;
use App\Http\Requests\Api\UpdateBarangRequest;
use App\Models\Barang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class BarangController extends Controller
{
    private const FIELDS = ['nama_barang', 'kategori_id', 'kondisi_barang', 'lokasi', 'deskripsi', 'status'];

    // GET /api/barang (publik) - filter opsional: search, kategori_id, status
    public function index(Request $request): JsonResponse
    {
        $query = Barang::with(['kategori', 'user'])->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->query('kategori_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return response()->json(
            $query->get()->map(fn (Barang $barang) => $this->payload($barang))
        );
    }

    // GET /api/barang/{id} (publik)
    public function show(int|string $id): JsonResponse
    {
        return response()->json($this->payload($this->findBarang($id)));
    }

    // POST /api/barang (login) - form-data, foto_barang opsional
    public function store(StoreBarangRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(self::FIELDS);

        // Hanya admin yang boleh menentukan status; donasi dari user selalu Tersedia
        $data['status'] = $user->role === 'admin' ? ($data['status'] ?? 'Tersedia') : 'Tersedia';
        $data['user_id'] = $user->id;

        if ($request->hasFile('foto_barang')) {
            $data['foto_barang'] = $this->simpanFoto($request->file('foto_barang'));
        }

        $barang = Barang::create($data);

        return response()->json($this->payload($barang->load(['kategori', 'user'])), 201);
    }

    // PATCH /api/barang/{id} (admin atau pemilik)
    // Jika mengirim foto, gunakan POST + field _method=PATCH
    public function update(UpdateBarangRequest $request, int|string $id): JsonResponse
    {
        $barang = $this->findOwnedBarang($request, $id);
        $data = $request->safe()->only(self::FIELDS);

        // User biasa tidak boleh mengubah status
        if ($request->user()->role !== 'admin') {
            unset($data['status']);
        }

        if ($request->hasFile('foto_barang')) {
            // Ganti foto lama dengan yang baru
            $barang->hapusFoto();
            $data['foto_barang'] = $this->simpanFoto($request->file('foto_barang'));
        } elseif ($request->boolean('remove_foto')) {
            // Hapus foto tanpa mengganti
            $barang->hapusFoto();
            $data['foto_barang'] = null;
        }

        $barang->update($data);

        return response()->json($this->payload($barang->load(['kategori', 'user'])));
    }

    // DELETE /api/barang/{id} (admin atau pemilik) - foto ikut dihapus
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $barang = $this->findOwnedBarang($request, $id);
        $barang->hapusFoto();
        $barang->delete();

        return response()->json(['message' => 'Barang berhasil dihapus']);
    }

    // ----- helper -----

    private function findBarang(int|string $id): Barang
    {
        $barang = Barang::with(['kategori', 'user'])->find($id);

        if (! $barang) {
            abort(404, 'Barang tidak ditemukan');
        }

        return $barang;
    }

    // 404 jika tidak ada, 403 jika bukan admin dan bukan pemilik
    private function findOwnedBarang(Request $request, int|string $id): Barang
    {
        $barang = $this->findBarang($id);
        $user = $request->user();

        if ($user->role !== 'admin' && $barang->user_id != $user->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah barang ini');
        }

        return $barang;
    }

    // Simpan ke storage/app/public/donasi (sama seperti fitur donasi di web)
    private function simpanFoto(UploadedFile $file): string
    {
        $filename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
        $file->storeAs('donasi', $filename, 'public');

        return 'donasi/'.$filename;
    }

    // Bentuk data yang dikirim ke client (email donatur tidak dibuka)
    private function payload(Barang $barang): array
    {
        return [
            'id' => $barang->id,
            'user_id' => $barang->user_id,
            'donatur' => $barang->user->nama ?? 'Anonim',
            'kategori_id' => $barang->kategori_id,
            'kategori' => $barang->kategori->nama_kategori ?? null,
            'nama_barang' => $barang->nama_barang,
            'kondisi_barang' => $barang->kondisi_barang,
            'deskripsi' => $barang->deskripsi,
            'lokasi' => $barang->lokasi,
            'status' => $barang->status,
            'foto_url' => $barang->foto_url,
            'created_at' => $barang->created_at?->toDateTimeString(),
        ];
    }
}
