// End-to-end tests of the pages, in a real browser: npm run test:e2e
// They use the database set in inc/inc.conf.php, like the PHPUnit suite.
const { defineConfig, devices } = require('@playwright/test');

const URL_APP = 'http://127.0.0.1:8765';

module.exports = defineConfig({
   testDir: 'tests/e2e',
   outputDir: 'var/e2e/results',
   fullyParallel: true,
   workers: 2,
   forbidOnly: !!process.env.CI,
   retries: process.env.CI ? 1 : 0,
   reporter: process.env.CI
      ? [['github'], ['list'], ['html', { outputFolder: 'var/e2e/report', open: 'never' }]]
      : [['list'], ['html', { outputFolder: 'var/e2e/report', open: 'never' }]],
   globalSetup: './tests/e2e/clean-up.js',
   globalTeardown: './tests/e2e/clean-up.js',
   use: {
      baseURL: URL_APP,
      locale: 'it-IT',
      screenshot: 'only-on-failure',
      trace: 'on-first-retry',
   },
   projects: [{
      name: 'chromium',
      use: {
         ...devices['Desktop Chrome'],
         // E2E_CHANNEL=chrome uses the installed Google Chrome, where Playwright
         // has no Chromium to download (macOS 12)
         channel: process.env.E2E_CHANNEL || undefined,
      },
   }],
   webServer: {
      command: 'php -S 127.0.0.1:8765',
      url: URL_APP + '/login.php',
      // The pages load many assets: one PHP process would serve them one at a time
      env: { PHP_CLI_SERVER_WORKERS: '4' },
      reuseExistingServer: false,
      stderr: 'ignore',
   },
});
