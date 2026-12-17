import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests/browser',
  fullyParallel: false,
  workers: 1,
  reporter: 'list',
  use: {
    baseURL: process.env.RETECHO_TEST_URL ?? 'http://127.0.0.1:8000',
    channel: process.env.RETECHO_BROWSER_CHANNEL,
    trace: 'retain-on-failure',
  },
});
