<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('notes.index');
});

Route::get('/login', function () {
    if (auth()->check()) {
        return redirect()->route('notes.index');
    }

    // Which OAuth buttons to render is decided here, not in the view —
    // code-standard.md keeps logic out of Blade.
    return view('auth.login', [
        'providers' => AuthController::enabledProviders(),
    ]);
})->name('login');

Route::get('/auth/{provider}', [AuthController::class, 'redirect'])
    ->name('auth.redirect');

Route::get('/auth/{provider}/callback', [AuthController::class, 'callback'])
    ->name('auth.callback');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // --- Notes ---
    Route::get('/notes', [NoteController::class, 'index'])
        ->name('notes.index');

    Route::get('/notes/archive', [NoteController::class, 'archiveIndex'])
        ->name('notes.archive');

    Route::post('/notes', [NoteController::class, 'store'])
        ->name('notes.store');

    Route::patch('/notes/{note}', [NoteController::class, 'update'])
        ->name('notes.update');

    Route::patch('/notes/{note}/pin', [NoteController::class, 'pin'])
        ->name('notes.pin');

    Route::patch('/notes/{note}/archive', [NoteController::class, 'archive'])
        ->name('notes.archive.move');

    Route::patch('/notes/{note}/restore', [NoteController::class, 'restore'])
        ->name('notes.restore');

    Route::delete('/notes/{note}', [NoteController::class, 'destroy'])
        ->name('notes.destroy');

    Route::get('/notes/{note}/json', [NoteController::class, 'show'])
        ->name('notes.show');

    // Standalone single-note page, opened in its own browser window by a
    // double-click on a note card. Chrome-free layout, no sidebar or modal.
    Route::get('/notes/{note}/window', [NoteController::class, 'window'])
        ->name('notes.window');

    // --- Labels ---
    Route::get('/labels', [LabelController::class, 'index'])
        ->name('labels.index');

    Route::post('/labels', [LabelController::class, 'store'])
        ->name('labels.store');

    Route::delete('/labels/{label}', [LabelController::class, 'destroy'])
        ->name('labels.destroy');

});
