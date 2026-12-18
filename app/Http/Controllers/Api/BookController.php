<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    // Menampilkan semua buku
    public function index()
    {
        return response()->json([
            'message' => 'Daftar buku berhasil diambil',
            'data' => Book::latest()->get(),
        ]);
    }

    // Menambahkan buku
    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')
                ->store('covers', 'local');
        }

        $book = Book::create($data);

        return response()->json([
            'message' => 'Buku berhasil ditambahkan',
            'data' => $book,
        ], 201);
    }

    // Menampilkan detail buku
    public function show(Book $book)
    {
        return response()->json([
            'message' => 'Detail buku berhasil diambil',
            'data' => $book,
        ]);
    }

    // Memperbarui buku
    public function update(UpdateBookRequest $request, Book $book)
    {
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            if ($book->cover) {
                Storage::disk('local')->delete($book->cover);
            }

            $data['cover'] = $request->file('cover')
                ->store('covers', 'local');
        }

        $book->update($data);

        return response()->json([
            'message' => 'Buku berhasil diperbarui',
            'data' => $book,
        ]);
    }

    // Menghapus buku
    public function destroy(Book $book)
    {
        if ($book->cover) {
            Storage::disk('local')->delete($book->cover);
        }

        $book->delete();

        return response()->json([
            'message' => 'Buku berhasil dihapus',
        ]);
    }

    // Menampilkan cover buku
public function cover(Book $book)
{
    if (
        !$book->cover ||
        !Storage::disk('local')->exists($book->cover)
    ) {
        return response()->json([
            'message' => 'Cover buku tidak ditemukan',
        ], 404);
    }

    return response()->file(
        Storage::disk('local')->path($book->cover)
    );
}
}