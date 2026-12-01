<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    // GET /api/loans - daftar peminjaman milik pengguna yang login
    public function index(Request $request): JsonResponse
    {
        $loans = $request->user()->loans()->with('book:id,judul')->latest()->get();

        return response()->json($loans);
    }

    // GET /api/loans/{id} - satu peminjaman (hanya milik sendiri)
    public function show(Request $request, int|string $id): JsonResponse
    {
        return response()->json($this->findOwnedLoan($request, $id)->load('book:id,judul'));
    }

    // POST /api/loans - pinjam buku (stok berkurang 1)
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();

        $loan = DB::transaction(function () use ($request, $data) {
            $book = Book::lockForUpdate()->findOrFail($data['book_id']);

            if ($book->stok < 1) {
                abort(409, 'Stok buku habis');
            }

            $book->decrement('stok');

            // user_id otomatis diisi dari pengguna yang login
            return $request->user()->loans()->create([
                'book_id' => $book->id,
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                'status' => 'Dipinjam',
            ]);
        });

        return response()->json($loan->load('book:id,judul'), 201);
    }

    // PATCH /api/loans/{id} - ubah peminjaman (hanya milik sendiri)
    public function update(UpdateLoanRequest $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);
        $data = $request->validated();

        DB::transaction(function () use ($loan, &$data) {
            $newStatus = $data['status'] ?? $loan->status;

            if ($loan->status === 'Dipinjam' && $newStatus === 'Dikembalikan') {
                // Buku dikembalikan: stok bertambah, tanggal kembali default hari ini
                $loan->book()->increment('stok');
                $data['tanggal_kembali'] = $data['tanggal_kembali'] ?? now()->toDateString();
            } elseif ($loan->status === 'Dikembalikan' && $newStatus === 'Dipinjam') {
                // Dipinjam lagi: stok berkurang
                $book = Book::lockForUpdate()->find($loan->book_id);
                if (! $book || $book->stok < 1) {
                    abort(409, 'Stok buku habis');
                }
                $book->decrement('stok');
            }

            $loan->update($data);
        });

        return response()->json($loan->fresh()->load('book:id,judul'));
    }

    // DELETE /api/loans/{id} - hapus peminjaman (hanya milik sendiri)
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $loan = $this->findOwnedLoan($request, $id);

        DB::transaction(function () use ($loan) {
            // Jika masih dipinjam, kembalikan stok
            if ($loan->status === 'Dipinjam') {
                $loan->book()->increment('stok');
            }
            $loan->delete();
        });

        return response()->json(['message' => 'Peminjaman berhasil dihapus']);
    }

    // Cari peminjaman: 404 jika tidak ada, 403 jika bukan milik pengguna
    private function findOwnedLoan(Request $request, int|string $id): Loan
    {
        $loan = Loan::find($id);

        if (! $loan) {
            abort(404, 'Peminjaman tidak ditemukan');
        }

        if ($loan->user_id != $request->user()->id) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah peminjaman ini');
        }

        return $loan;
    }
}
