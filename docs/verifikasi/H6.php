<?php

// Verifikasi H6: Matriks Route HTTP, Otorisasi Pemilik (403), Transisi Ilegal (422), & Seed Lolos Verifier
// Jalankan: php docs/verifikasi/H6.php
// Catatan: seluruh mutasi DB dijalankan dalam transaksi rollback agar DB dev `hakku` tetap bersih.

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\DisputeCase;
use App\Models\User;
use App\Services\Verification\VerifierService;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

$fail = static function (string $msg): never {
    fwrite(STDERR, "GAGAL: {$msg}\n");
    exit(1);
};

// -- HARUS: seluruh route inti H6 terdaftar dengan middleware auth
$requiredRoutes = [
    'dashboard',
    'cases.index',
    'cases.create',
    'cases.store',
    'cases.show',
    'cases.run',
    'cases.draft.update',
    'cases.verify',
    'cases.approve',
    'cases.reject',
    'cases.send',
    'cases.escalate',
    'evidence.store',
    'evidence.download',
    'inbox.index',
    'corpus.index',
];
foreach ($requiredRoutes as $name) {
    if (! Route::has($name)) {
        $fail("Route wajib '{$name}' tidak terdaftar.");
    }
}
echo '[1/5] OK: '.count($requiredRoutes)." route inti H6 terdaftar\n";

// -- HARUS: setiap complaint seed pada status approval/sent/escalate_ready/won LOLOS VerifierService
/** @var VerifierService $verifier */
$verifier = $app->make(VerifierService::class);
$seedCases = DisputeCase::query()
    ->whereIn('status', ['approval', 'sent', 'escalate_ready', 'won'])
    ->with('complaints')
    ->get();
if ($seedCases->isEmpty()) {
    $fail('Tidak ada kasus seed berstatus approval/sent/escalate_ready/won.');
}
foreach ($seedCases as $seedCase) {
    $cmp = $seedCase->complaints->first();
    if (! $cmp) {
        $fail("Kasus seed {$seedCase->case_number} tidak memiliki complaint.");
    }
    $verdict = $verifier->verify($cmp, persist: false);
    if (! $verdict->passes) {
        $fail("Seed {$seedCase->case_number} v{$cmp->version} DITOLAK verifier: ".json_encode($verdict->blockers()));
    }
}
echo '[2/5] OK: '.$seedCases->count()." kasus seed (approval/sent/escalate_ready/won) LOLOS VerifierService\n";

$demo = User::query()->where('email', 'demo@hakku.test')->first();
if (! $demo) {
    $fail('User demo@hakku.test tidak ditemukan.');
}

/** @var HttpKernel $kernel */
$kernel = $app->make(HttpKernel::class);

$dispatch = static function (string $method, string $uri, User $user) use ($kernel, $app): int {
    $session = $app['session']->driver();
    $session->start();
    $token = $session->token();

    Auth::setUser($user);
    $request = Request::create(
        $uri,
        $method,
        $method === 'POST' ? ['_token' => $token] : [],
        [],
        [],
        [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $token,
        ]
    );
    $request->setLaravelSession($session);

    $response = $kernel->handle($request);
    $status = $response->getStatusCode();
    $kernel->terminate($request, $response);

    return $status;
};

DB::beginTransaction();
try {
    // -- HARUS: halaman GET utama mengembalikan 200 untuk pemilik
    $ownerMatrix = [
        ['GET', '/dashboard'],
        ['GET', '/kasus'],
        ['GET', '/kasus/baru'],
        ['GET', '/kasus/HK-2026-0001'],
        ['GET', '/inbox'],
        ['GET', '/korpus'],
    ];
    foreach ($ownerMatrix as [$method, $uri]) {
        $status = $dispatch($method, $uri, $demo);
        if ($status !== 200) {
            $fail("Pemilik {$method} {$uri} harus 200, aktual: {$status}");
        }
    }
    echo "[3/5] OK: matriks GET pemilik (6 route) seluruhnya 200\n";

    // -- HARUS: user lain mendapat 403 di route kasus pemilik
    $stranger = User::query()->create([
        'name' => 'Stranger Verifikasi H6',
        'email' => 'stranger-h6@hakku.test',
        'password' => bcrypt('password'),
    ]);
    $forbiddenMatrix = [
        ['GET', '/kasus/HK-2026-0001'],
        ['POST', '/kasus/HK-2026-0001/jalan'],
        ['POST', '/kasus/HK-2026-0001/tolak'],
        ['POST', '/kasus/HK-2026-0001/kirim'],
        ['POST', '/kasus/HK-2026-0001/eskalasi'],
    ];
    foreach ($forbiddenMatrix as [$method, $uri]) {
        $status = $dispatch($method, $uri, $stranger);
        if ($status !== 403) {
            $fail("User lain {$method} {$uri} harus 403, aktual: {$status}");
        }
    }
    echo "[4/5] OK: matriks user lain (5 route) seluruhnya 403\n";

    // -- HARUS: transisi ilegal need_evidence -> sent (HK-2026-0005) mengembalikan 422
    $illegalStatus = $dispatch('POST', '/kasus/HK-2026-0005/kirim', $demo);
    if ($illegalStatus !== 422) {
        $fail("Transisi ilegal POST /kasus/HK-2026-0005/kirim harus 422, aktual: {$illegalStatus}");
    }
    echo "[5/5] OK: transisi ilegal need_evidence -> sent mengembalikan 422\n";
} finally {
    DB::rollBack();
}

echo "=== [HAKKU] H6 VERIFIKASI SELESAI (EXIT 0) ===\n";
