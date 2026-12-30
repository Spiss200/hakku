import { defineConfig, devices } from '@playwright/test';

const port = Number(process.env.E2E_PORT ?? 8099);
const baseURL = `http://127.0.0.1:${port}`;

export default defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: 0,
    workers: 1,
    reporter: [['list']],
    timeout: 45_000,
    expect: {
        timeout: 10_000,
    },
    use: {
        baseURL,
        trace: 'retain-on-failure',
        headless: true,
        reducedMotion: 'reduce',
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'] },
        },
    ],
    webServer: {
        command: `php -r 'if (!file_exists("database/e2e.sqlite")) { touch("database/e2e.sqlite"); }' && DB_CONNECTION=sqlite DB_DATABASE=database/e2e.sqlite APP_URL=${baseURL} SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=database LLM_PROVIDER=fallback APP_TIMEZONE=Asia/Jakarta APP_LOCALE=id APP_FALLBACK_LOCALE=id php artisan migrate:fresh --seed --force && DB_CONNECTION=sqlite DB_DATABASE=database/e2e.sqlite APP_URL=${baseURL} SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=database LLM_PROVIDER=fallback APP_TIMEZONE=Asia/Jakarta APP_LOCALE=id APP_FALLBACK_LOCALE=id php artisan serve --host=127.0.0.1 --port=${port} --no-reload`,
        url: `${baseURL}/login`,
        reuseExistingServer: false,
        timeout: 90_000,
    },
});
