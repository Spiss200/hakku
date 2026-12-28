<?php

$provider = env('LLM_PROVIDER', 'fallback');
$think = false;
$noThinkSuffix = '/no_think';
$stripThinkTags = true;
$timeout = (int) env('HAKKU_TIMEOUT', 25);
$retry = (int) env('HAKKU_LLM_RETRY', 1);

$ollama = [
    'host' => env('OLLAMA_HOST', 'http://127.0.0.1:11434'),
    'model' => env('OLLAMA_MODEL', 'qwen3:4b'),
    'num_ctx' => (int) env('OLLAMA_NUM_CTX', 2048),
    'temperature' => (float) env('OLLAMA_TEMPERATURE', 0.3),
    'think' => filter_var(env('OLLAMA_THINK', false), FILTER_VALIDATE_BOOLEAN),
    'no_think_suffix' => $noThinkSuffix,
    'strip_think_tags' => $stripThinkTags,
    'timeout' => (int) env('OLLAMA_TIMEOUT', $timeout),
    'retry' => (int) env('OLLAMA_RETRY', $retry),
];

$api = [
    'base_url' => env('HAKKU_API_BASE_URL', ''),
    'key' => env('HAKKU_API_KEY', ''),
    'model' => env('HAKKU_API_MODEL', ''),
    'temperature' => (float) env('HAKKU_API_TEMPERATURE', 0.3),
    'timeout' => (int) env('HAKKU_API_TIMEOUT', $timeout),
    'retry' => (int) env('HAKKU_API_RETRY', $retry),
];

return [
    /*
    |--------------------------------------------------------------------------
    | Provider LLM (kanonik: config('hakku.llm.*'))
    |--------------------------------------------------------------------------
    |
    | Pilihan: ollama | api | fallback
    | Ganti lewat .env tanpa mengubah kode aplikasi.
    | Wajib 3 penjaga thinking:
    | 1) kirim think: false pada setiap request Ollama
    | 2) setiap pesan system diakhiri /no_think
    | 3) strip <think>...</think> dari content sebelum disimpan/ditampilkan
    |
    */
    'llm' => [
        'provider' => $provider,
        'think' => $think,
        'no_think_suffix' => $noThinkSuffix,
        'strip_think_tags' => $stripThinkTags,
        'timeout' => $timeout,
        'retry' => $retry,
        'ollama' => $ollama,
        'api' => $api,
    ],

    // Alias top-level untuk kompatibilitas skrip fondasi H0 (RUN_ALL.sh)
    'provider' => $provider,
    'ollama' => $ollama,
    'api' => $api,
    'think' => $think,
    'timeout' => $timeout,

    // Akun demo publik (nilai sama dengan DemoUserSeeder & README bagian 8)
    'demo_account' => [
        'email' => 'demo@hakku.test',
        'password' => 'password',
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Global Agen & Anggaran Latensi
    |--------------------------------------------------------------------------
    */
    'latency_budget_seconds' => (int) env('HAKKU_LATENCY_BUDGET_SECONDS', 30),
    'agent' => [
        'max_steps' => (int) env('HAKKU_AGENT_MAX_STEPS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default SLA (hari kalender) realistis sesuai korpus rulepacks/
    |--------------------------------------------------------------------------
    */
    'sla' => [
        'default_days' => (int) env('HAKKU_SLA_DEFAULT_DAYS', 7),
        'by_type_days' => [
            'refund_ecommerce' => 7,
            'failed_debit' => 10,
            'auto_renew_subscription' => 7,
            'warranty_claim' => 7,
        ],
        'escalation_ladder' => [
            ['stage' => 'merchant', 'label' => 'Merchant / Penjual', 'sla_days' => 7],
            ['stage' => 'platform', 'label' => 'Platform / Marketplace', 'sla_days' => 14],
            ['stage' => 'bank', 'label' => 'Bank / Penerbit Pembayaran', 'sla_days' => 10],
            ['stage' => 'ojk', 'label' => 'OJK / APPK', 'sla_days' => 20],
            ['stage' => 'bpsk', 'label' => 'BPSK', 'sla_days' => 30],
            ['stage' => 'laps', 'label' => 'LAPS SJK', 'sla_days' => 60],
        ],
    ],
];
