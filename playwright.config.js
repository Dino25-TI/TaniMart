import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Browser', testMatch: '**/*.spec.js', workers: 1, fullyParallel: false,
    forbidOnly: !!process.env.CI, retries: 0, timeout: 45000,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: { baseURL: 'http://127.0.0.1:18770', channel: 'chrome', trace: 'retain-on-failure', screenshot: 'only-on-failure' },
    projects: [
        { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
        { name: 'mobile', use: { ...devices['Pixel 7'], defaultBrowserType: 'chromium' } },
    ],
    webServer: { command: 'node tests/Browser/server.mjs', url: 'http://127.0.0.1:18770/login', reuseExistingServer: false, timeout: 60000 },
});
