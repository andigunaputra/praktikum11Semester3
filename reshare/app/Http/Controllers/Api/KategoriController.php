<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreKategoriRequest;
use App\Http\Requests\Api\UpdateKategoriRequest;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;

class KategoriController extends Controller
{
    // GET /api/kategori (publik)
    public function index(): JsonResponse
    {
        return response()->json(
            Kategori::withCount('barang')->orderBy('nama_kategori')->get()
        );
    }

    // GET /api/kategori/{id} (publik)
    public function show(int|string $id): JsonResponse
    {
        return response()->json($this->findKategori($id)->loadCount('barang'));
    }

    // POST /api/kategori (admin)
    public function store(StoreKategoriRequest $request): JsonResponse
    {
        $kategori = Kategori::create($request->validated());

        return response()->json($kategori, 201);
    }

    // PATCH /api/kategori/{id} (admin)
    public function update(UpdateKategoriRequest $request, int|string $id): JsonResponse
    {
        $kategori = $this->findKategori($id);
        $kategori->update($request->validated());

        return response()->json($kategori);
    }

    // DELETE /api/kategori/{id} (admin)
    public function destroy(int|string $id): JsonResponse
    {
        $kategori = $this->findKategori($id);

        // Hindari ikut terhapusnya semua barang pada kategori ini (cascade)
        if ($kategori->barang()->exists()) {
            abort(409, 'Kategori masih dipakai oleh barang donasi');
        }

        $kategori->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus']);
    }

    private function findKategori(int|string $id): Kategori
    {
        $kategori = Kategori::find($id);

        if (! $kategori) {
            abort(404, 'Kategori tidak ditemukan');
        }

        return $kategori;
    }
}
