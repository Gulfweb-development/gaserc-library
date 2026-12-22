<?php

use App\Http\Controllers\AttachmentFileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Private attachment files for panel admins (staff/public access comes with the front end).
Route::get('files/attachments/{attachment}', AttachmentFileController::class)
    ->middleware('auth:admin')
    ->name('attachments.file');

Route::get('/{locale}', function ($locale) {
    if (in_array($locale, config('app.supported_locales'))) {
        session(['locale' => $locale]);

        return redirect()->back();
    }
})->name('lang.switch')
    ->where('locale', implode('|', config('app.supported_locales')));
