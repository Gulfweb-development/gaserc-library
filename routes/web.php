<?php

use App\Http\Controllers\AttachmentFileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Library front end: public details for everyone; full details and files for staff.
Volt::route('/', 'library.index')->name('home');
Volt::route('letters/{correspondence}', 'library.show')->name('letters.show');

Route::middleware('guest')->group(function () {
    Volt::route('login', 'auth.login')->name('login');
    Volt::route('register', 'auth.register')->name('register');
});

Route::post('logout', function () {
    Auth::guard('user')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Private attachment files: panel admins, and library staff.
Route::get('files/attachments/{attachment}', AttachmentFileController::class)
    ->middleware('auth:admin')
    ->name('attachments.file');
Route::get('library/files/{attachment}', AttachmentFileController::class)
    ->middleware('auth')
    ->name('library.file');

Route::get('/{locale}', function ($locale) {
    if (in_array($locale, config('app.supported_locales'))) {
        session(['locale' => $locale]);

        return redirect()->back();
    }
})->name('lang.switch')
    ->where('locale', implode('|', config('app.supported_locales')));
