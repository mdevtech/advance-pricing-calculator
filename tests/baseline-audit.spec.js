const { test, expect } = require('@playwright/test');
const fs = require('fs');

const BASE = process.env.AUDIT_BASE || 'http://127.0.0.1:8080';
const results = [];

const products = [
  { slug: 'audit-weight', type: 'weight', fill: { '#pc_quantity_needed': '4' } },
  { slug: 'audit-area', type: 'area', fill: { '#pc_quantity_needed': '10' } },
  { slug: 'audit-length', type: 'length', fill: { '#pc_quantity_needed': '8' } },
  { slug: 'audit-volume', type: 'volume', fill: { '#pc_quantity_needed': '3' } },
  { slug: 'audit-incr-length', type: 'incremental_length', fill: { '#pc_quantity_needed': '6' } },
  { slug: 'audit-box-tiles', type: 'boxtiles', fill: { '#length_qty': '20', '#width_qty': '10' } },
  { slug: 'audit-area-lxw', type: 'area_lw', fill: { '#length_qty_area': '12', '#width_qty_area': '10' } },
  { slug: 'audit-room-walls', type: 'wall', fill: { '#length_qty_wall': '12', '#width_qty_wall': '8' } },
  { slug: 'audit-volume-lwh', type: 'volumeadv', fill: { '#length_qty_vol': '4', '#width_qty_vol': '3', '#height_qty_vol': '2' } },
];

async function readState(page) {
  return page.evaluate(() => ({
    measurement: document.querySelector('#measurement_type')?.value || '',
    qty: document.querySelector('#pc_quantity_needed')?.value || '',
    shown: document.querySelector('#ext_amounts')?.textContent?.trim() || '',
    amount: document.querySelector('#ext_amount')?.textContent?.trim() || '',
    setPrice: document.querySelector('#set_price')?.value || '',
    totalAmount: document.querySelector('#total_amount')?.value || '',
    form: !!document.querySelector('#pc_product_type_table'),
    errors: [...document.querySelectorAll('.woocommerce-error li, .woocommerce-error')].map((n) => n.textContent.trim()).slice(0, 3),
  }));
}

test.afterAll(() => {
  fs.mkdirSync('/tmp/audit-evidence', { recursive: true });
  fs.writeFileSync('/tmp/audit-evidence/results.json', JSON.stringify(results, null, 2));
});

for (const product of products) {
  test(`baseline ${product.type}`, async ({ page }) => {
    const row = { type: product.type, slug: product.slug };
    await page.goto(`${BASE}/?product=${product.slug}`, { waitUntil: 'domcontentloaded' });
    row.title = await page.locator('h1').first().textContent();
    row.form = await page.locator('#pc_product_type_table').count();
    for (const [sel, val] of Object.entries(product.fill)) {
      const loc = page.locator(sel);
      row[`has_${sel}`] = await loc.count();
      if (await loc.count()) {
        await loc.fill(val);
        await loc.dispatchEvent('input');
        await loc.dispatchEvent('change');
        await loc.dispatchEvent('keyup');
      }
    }
    await page.waitForTimeout(600);
    row.before = await readState(page);
    await page.screenshot({ path: `/tmp/audit-evidence/${product.type}-product.png`, fullPage: true });
    const btn = page.locator('button.single_add_to_cart_button');
    row.addButton = await btn.count();
    if (await btn.count()) {
      await btn.click();
      await page.waitForTimeout(1200);
    }
    row.afterClickUrl = page.url();
    row.notices = await page.locator('.woocommerce-error, .woocommerce-message').allTextContents();
    await page.goto(`${BASE}/?page_id=6`, { waitUntil: 'domcontentloaded' });
    row.cartText = (await page.locator('.woocommerce-cart-form, .cart-empty, .woocommerce').first().innerText().catch(() => '')).slice(0, 800);
    row.cartPrice = await page.locator('.product-subtotal, .cart_item .amount').allTextContents();
    await page.screenshot({ path: `/tmp/audit-evidence/${product.type}-cart.png`, fullPage: true });
    results.push(row);
    expect(row.form).toBeGreaterThan(0);
  });
}

test('BUG-01 length tamper get_price 0.01', async ({ page }) => {
  await page.goto(`${BASE}/?product=audit-length`, { waitUntil: 'domcontentloaded' });
  await page.locator('#pc_quantity_needed').fill('8');
  await page.locator('#pc_quantity_needed').dispatchEvent('input');
  await page.waitForTimeout(500);
  const honest = await page.locator('#set_price').inputValue();
  await page.locator('#set_price').evaluate((el) => { el.value = '0.01'; });
  await page.locator('button.single_add_to_cart_button').click();
  await page.waitForTimeout(1000);
  await page.goto(`${BASE}/?page_id=6`, { waitUntil: 'domcontentloaded' });
  const cart = await page.locator('.woocommerce').first().innerText();
  const row = { id: 'BUG-01', honestSetPrice: honest, cart: cart.slice(0, 900) };
  results.push(row);
  fs.mkdirSync('/tmp/audit-evidence', { recursive: true });
  await page.screenshot({ path: '/tmp/audit-evidence/bug01-cart.png', fullPage: true });
  expect(cart.length).toBeGreaterThan(0);
});

test('shop loop price html', async ({ page }) => {
  await page.goto(`${BASE}/?post_type=product`, { waitUntil: 'domcontentloaded' });
  const prices = await page.locator('ul.products li.product').evaluateAll((nodes) =>
    nodes.map((n) => ({
      title: n.querySelector('.woocommerce-loop-product__title, h2')?.textContent?.trim(),
      price: n.querySelector('.price')?.textContent?.trim() || '',
    }))
  );
  results.push({ id: 'shop', prices });
  await page.screenshot({ path: '/tmp/audit-evidence/shop.png', fullPage: true });
  expect(prices.length).toBeGreaterThan(0);
});
