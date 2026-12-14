<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::controller(ContactController::class)->group(function () {
    Route::get('/', 'index')->name('contact.index');
    Route::post('/contacts/confirm', 'confirm')->name('contact.confirm');
    Route::post('/contacts', 'store')->name('contact.store');
    Route::get('/thanks', 'thanks')->name('contact.thanks');
});

Route::middleware('auth')->group(function () {
    Route::get('/contacts/export', [ContactController::class, 'export'])->name('contact.export');

    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/contacts/{contact}', [AdminController::class, 'show'])->name('admin.show');
    Route::delete('/admin/contacts/{contact}', [AdminController::class, 'destroy'])->name('admin.destroy');

    Route::resource('/admin/tags', TagController::class)
        ->names('admin.tags')
        ->only(['store', 'edit', 'update', 'destroy']);
});
