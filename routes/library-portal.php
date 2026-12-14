<?php

use App\Http\Controllers\Lms\LibrarianDashboardController;
use App\Http\Controllers\Lms\LibraryBookController;
use App\Http\Controllers\Lms\LibraryCategoryController;
use App\Http\Controllers\Lms\LibraryHoldController;
use Illuminate\Support\Facades\Route;

return function (): void {
    Route::get('/dashboard', [LibrarianDashboardController::class, 'index'])->name('dashboard');

    Route::get('/books', [LibraryBookController::class, 'index'])->name('books.index');
    Route::get('/books/create', [LibraryBookController::class, 'create'])->name('books.create');
    Route::post('/books', [LibraryBookController::class, 'store'])->name('books.store');
    Route::get('/books/{book}', [LibraryBookController::class, 'show'])->name('books.show')->whereNumber('book');
    Route::get('/books/{book}/edit', [LibraryBookController::class, 'edit'])->name('books.edit')->whereNumber('book');
    Route::put('/books/{book}', [LibraryBookController::class, 'update'])->name('books.update')->whereNumber('book');
    Route::delete('/books/{book}', [LibraryBookController::class, 'destroy'])->name('books.destroy')->whereNumber('book');
    Route::delete('/books/{book}/force', [LibraryBookController::class, 'forceDestroy'])->name('books.force-destroy')->whereNumber('book');
    Route::post('/books/assign-category', [LibraryBookController::class, 'assignCategory'])->name('books.assign-category');
    Route::post('/books/{book}/restore', [LibraryBookController::class, 'restore'])->name('books.restore')->whereNumber('book');

    Route::post('/categories', [LibraryCategoryController::class, 'store'])->name('categories.store');
    Route::delete('/categories/{category}', [LibraryCategoryController::class, 'destroy'])->name('categories.destroy')->whereNumber('category');

    Route::get('/holds', [LibraryHoldController::class, 'index'])->name('holds.index');
    Route::post('/holds/{hold}/allocate', [LibraryHoldController::class, 'allocate'])->name('holds.allocate')->whereNumber('hold');
    Route::post('/holds/{hold}/return', [LibraryHoldController::class, 'returnBook'])->name('holds.return')->whereNumber('hold');
};
