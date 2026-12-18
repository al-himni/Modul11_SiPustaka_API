<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use App\Models\Book;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // Menampilkan daftar peminjaman milik user
    public function index(Request $request)
    {
        $loans = Loan::with('book')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Daftar peminjaman berhasil diambil',
            'data' => $loans,
        ]);
    }

    // Membuat peminjaman buku
    public function store(StoreLoanRequest $request)
    {
        $data = $request->validated();

        $book = Book::findOrFail($data['book_id']);

        if ($book->stok < 1) {
            return response()->json([
                'message' => 'Stok buku tidak tersedia',
            ], 422);
        }

        $loan = Loan::create([
            'book_id' => $data['book_id'],
            'user_id' => $request->user()->id,
            'tanggal_pinjam' => $data['tanggal_pinjam'],
            'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
            'status' => $data['status'] ?? 'Dipinjam',
        ]);

        $book->decrement('stok');

        return response()->json([
            'message' => 'Peminjaman buku berhasil dibuat',
            'data' => $loan->load('book', 'user'),
        ], 201);
    }

    // Menampilkan detail peminjaman
    public function show(Request $request, Loan $loan)
    {
        abort_unless(
            $loan->user_id === $request->user()->id,
            403,
            'Anda tidak memiliki akses ke peminjaman ini.'
        );

        return response()->json([
            'message' => 'Detail peminjaman berhasil diambil',
            'data' => $loan->load('book', 'user'),
        ]);
    }

    // Memperbarui peminjaman
    public function update(
        UpdateLoanRequest $request,
        Loan $loan
    ) {
        abort_unless(
            $loan->user_id === $request->user()->id,
            403,
            'Anda tidak memiliki akses untuk mengubah peminjaman ini.'
        );

        $data = $request->validated();

        $loan->update($data);

        return response()->json([
            'message' => 'Peminjaman berhasil diperbarui',
            'data' => $loan->load('book', 'user'),
        ]);
    }

    // Menghapus peminjaman
    public function destroy(Request $request, Loan $loan)
    {
        abort_unless(
            $loan->user_id === $request->user()->id,
            403,
            'Anda tidak memiliki akses untuk menghapus peminjaman ini.'
        );

        $loan->delete();

        return response()->json([
            'message' => 'Peminjaman berhasil dihapus',
        ]);
    }
}