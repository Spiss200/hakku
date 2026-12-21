<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Provider LLM
    |--------------------------------------------------------------------------
    |
    | Pilihan: ollama | api | fallback
    | Ganti lewat .env tanpa mengubah kode aplikasi.
    |
    */
    'provider' => env('LLM_PROVIDER', 'fallback'),

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Ollama (hasil benchmark tim: qwen3:4b FINAL)
    |--------------------------------------------------------------------------
    |
    | Wajib 3 penjaga thinking:
    | 1) kirim think: false pada setiap request
    | 2) system prompt selalu diakhiri /no_think
    | 3) strip <think>...</think> dari respons sebelum disimpan/ditampilkan
    |
    */
    'ollama' => [
        'host' => env('OLLAMA_HOST', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen3:4b'),
        'num_ctx' => (int) env('OLLAMA_NUM_CTX', 2048),
        'temperature' => (float) env('OLLAMA_TEMPERATURE', 0.3),
        'think' => filter_var(env('OLLAMA_THINK', false), FILTER_VALIDATE_BOOLEAN),
        'no_think_suffix' => '/no_think',
        'strip_think_tags' => true,
        'timeout' => (int) env('OLLAMA_TIMEOUT', 25),
        'retry' => (int) env('OLLAMA_RETRY', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengaturan API eksternal (opsional untuk deploy / LLM_PROVIDER=api)
    |--------------------------------------------------------------------------
    */
    'api' => [
        'base_url' => env('HAKKU_API_BASE_URL', ''),
        'key' => env('HAKKU_API_KEY', ''),
        'model' => env('HAKKU_API_MODEL', ''),
        'temperature' => (float) env('HAKKU_API_TEMPERATURE', 0.3),
        'timeout' => (int) env('HAKKU_API_TIMEOUT', 25),
        'retry' => (int) env('HAKKU_API_RETRY', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Global Agen & Anggaran Latensi
    |--------------------------------------------------------------------------
    */
    'think' => false,
    'timeout' => (int) env('HAKKU_TIMEOUT', 25),
    'latency_budget_seconds' => (int) env('HAKKU_LATENCY_BUDGET_SECONDS', 30),
    'agent' => [
        'max_steps' => (int) env('HAKKU_AGENT_MAX_STEPS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default SLA (hari kalender) per jenis sengketa & tahap eskalasi
    |--------------------------------------------------------------------------
    */
    'sla' => [
        'default_days' => (int) env('HAKKU_SLA_DEFAULT_DAYS', 7),
        'by_type_days' => [
            'refund_ecommerce' => 7,
            'failed_debit' => 3,
            'auto_renew_subscription' => 5,
            'warranty_claim' => 14,
        ],
        'escalation_ladder' => [
            ['stage' => 'merchant', 'label' => 'Merchant / Penjual', 'sla_days' => 3],
            ['stage' => 'platform', 'label' => 'Platform / Marketplace', 'sla_days' => 5],
            ['stage' => 'bank', 'label' => 'Bank / Penerbit Pembayaran', 'sla_days' => 7],
            ['stage' => 'ojk', 'label' => 'OJK / APPK', 'sla_days' => 14],
            ['stage' => 'bpsk', 'label' => 'BPSK', 'sla_days' => 21],
            ['stage' => 'laps', 'label' => 'LAPS SJK', 'sla_days' => 30],
        ],
    ],
];
