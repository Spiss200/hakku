<?php

use App\Http\Controllers\CorpusController;
use App\Http\Controllers\DisputeCaseController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function (\App\Services\RulePackService $rulePackService) {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome', [
            'rulePacks' => $rulePackService->all(),
        ]);
});

// Pengaman navigasi H18.1: GET /logout TIDAK melakukan logout (tetap wajib POST + CSRF)
Route::get('/logout', function () {
    return redirect()->route('login');
})->name('logout.redirect');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DisputeCaseController::class, 'dashboard'])->name('dashboard');

    Route::get('/kasus', [DisputeCaseController::class, 'index'])->name('cases.index');
    Route::get('/kasus/baru', [DisputeCaseController::class, 'create'])->name('cases.create');
    Route::post('/kasus', [DisputeCaseController::class, 'store'])->name('cases.store');
    Route::post('/kasus/contoh', [DisputeCaseController::class, 'seedSamples'])
        ->middleware('throttle:5,1')
        ->name('cases.samples');
    Route::post('/kasus/hapus-massal', [DisputeCaseController::class, 'bulkDestroy'])->name('cases.bulk-destroy');

    Route::get('/kasus/{caseNumber}', [DisputeCaseController::class, 'show'])->name('cases.show');
    Route::get('/kasus/{caseNumber}/surat/{version}/cetak', [DisputeCaseController::class, 'print'])
        ->whereNumber('version')
        ->name('cases.print');
    Route::delete('/kasus/{caseNumber}', [DisputeCaseController::class, 'destroy'])->name('cases.destroy');
    Route::post('/kasus/{caseNumber}/urungkan', [DisputeCaseController::class, 'restore'])->name('cases.restore');
    Route::post('/kasus/{caseNumber}/jalan', [DisputeCaseController::class, 'run'])->name('cases.run');
    Route::post('/kasus/{caseNumber}/draf', [DisputeCaseController::class, 'updateDraft'])->name('cases.draft.update');
    Route::post('/kasus/{caseNumber}/verifikasi', [DisputeCaseController::class, 'verifyDraft'])->name('cases.verify');
    Route::post('/kasus/{caseNumber}/setuju', [DisputeCaseController::class, 'approve'])->name('cases.approve');
    Route::post('/kasus/{caseNumber}/tolak', [DisputeCaseController::class, 'reject'])->name('cases.reject');
    Route::post('/kasus/{caseNumber}/kirim', [DisputeCaseController::class, 'send'])->name('cases.send');
    Route::post('/kasus/{caseNumber}/eskalasi', [DisputeCaseController::class, 'escalate'])->name('cases.escalate');
    Route::post('/kasus/{caseNumber}/balasan', [InboxController::class, 'reply'])->name('cases.reply');

    Route::post('/kasus/{caseNumber}/bukti', [EvidenceController::class, 'store'])->name('evidence.store');
    Route::get('/kasus/{caseNumber}/bukti/{evidence}/unduh', [EvidenceController::class, 'download'])->name('evidence.download');

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('/korpus', [CorpusController::class, 'index'])->name('corpus.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
