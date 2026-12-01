const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: '.',
  timeout: 60000,
  workers: 1,
  use: {
    channel: 'chrome',
    headless: true,
    viewport: { width: 1440, height: 900 },
  },
});
