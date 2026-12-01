import { defineConfig } from '@playwright/test';
import { appOrigin, siteOrigin } from './support.mjs';

export default defineConfig({
  testDir: './specs',
  workers: 1,
  timeout: 45_000,
  forbidOnly: true,
  globalSetup: './wait-for-app.mjs',
  outputDir: '/reports/test-results',
  reporter: [
    ['list'],
    ['html', { outputFolder: '/reports/html', open: 'never' }],
  ],
  use: {
    baseURL: appOrigin,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  webServer: {
    command: 'node fixture-site.mjs',
    url: siteOrigin + '/health',
    timeout: 15_000,
  },
  projects: [
    { name: 'backend', testMatch: '**/*.api.spec.mjs' },
    { name: 'navigateur', testMatch: '**/*.browser.spec.mjs', use: { browserName: 'chromium' } },
  ],
});
