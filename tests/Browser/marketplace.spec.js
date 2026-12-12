import { test, expect } from '@playwright/test';

test.beforeEach(async ({ context }) => {
    await context.route('**/*', route => new URL(route.request().url()).origin === 'http://127.0.0.1:18770' ? route.continue() : route.abort());
});

async function login(page, project, role) {
    await page.goto('/login');
    await page.getByLabel('Alamat Email', { exact: true }).fill(`${role}-${project}@browser.tanimart.invalid`);
    await page.locator('#password').fill('BrowserTest123!');
    await page.locator('form[action$="/login"] button[type="submit"]').click();
    await expect(page).not.toHaveURL(/\/login$/);
}

async function noOverflow(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
}

test('login dan izin buyer, seller, admin berjalan lewat browser', async ({ page }, testInfo) => {
    await page.goto('/admin/dashboard');
    await expect(page).toHaveURL(/\/login$/);
    await page.getByLabel('Alamat Email', { exact: true }).fill(`buyer-${testInfo.project.name}@browser.tanimart.invalid`);
    await page.locator('#password').fill('Salah123!');
    await page.locator('form[action$="/login"] button[type="submit"]').click();
    await expect(page.getByText('Email atau kata sandi tidak cocok dengan data kami.')).toBeVisible();
    for (const role of ['buyer', 'seller', 'admin']) {
        await login(page, testInfo.project.name, role);
        await page.goto(role === 'seller' ? '/saldo-penjual' : '/admin/dashboard');
        if (role === 'buyer') await expect(page).not.toHaveURL(/\/admin\//);
        else await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        await noOverflow(page);
        await page.evaluate(() => document.querySelector('form[action$="/logout"]').requestSubmit());
        await expect(page).not.toHaveURL(/\/admin\//);
    }
});

test('pencarian, keranjang, jumlah dan checkout membuat pesanan tanpa gateway', async ({ page }, testInfo) => {
    const project = testInfo.project.name;
    await login(page, project, 'buyer');
    if (testInfo.project.name === 'mobile') await page.locator('[aria-controls="tmNavbarMenu"]').click();
    await page.locator('#tmSearchOpen').click();
    await page.locator('#tmSearchInput').fill(`Benih Cabai Browser ${project}`);
    await page.locator('#tmSearchInput').press('Enter');
    await expect(page).toHaveURL(/q=/);
    await page.locator(`a[href$="/produk/benih-cabai-browser-${project}"]`).first().click();
    await page.getByRole('button', { name: 'Tambah ke Keranjang', exact: true }).click();
    await expect(page).toHaveURL(/\/keranjang$/);
    await page.getByRole('button', { name: /Tambah jumlah/ }).click();
    await expect(page.locator('.sc-qty-number')).toHaveText('2');
    await page.getByRole('button', { name: /Kurangi jumlah/ }).click();
    await expect(page.locator('.sc-qty-number')).toHaveText('1');
    await page.getByRole('button', { name: /Tambah jumlah/ }).click();
    await expect(page.locator('.sc-qty-number')).toHaveText('2');
    await page.locator('[data-cart-row] input[type="checkbox"]').check();
    await page.locator('button[form="checkoutSelectionForm"], #checkoutSelectionForm button[type="submit"]').first().click();
    await expect(page).toHaveURL(/\/checkout/);
    await noOverflow(page);
    await page.getByLabel('Nama Lengkap', { exact: true }).fill('Pembeli Browser');
    await page.getByLabel('Nomor Telepon / WhatsApp').fill('081234567890');
    await page.getByLabel('Alamat Lengkap Pengiriman').fill('Alamat pengujian sementara');
    await page.getByLabel('Transfer Bank', { exact: true }).check();
    await expect(page.locator('.summary-total')).toContainText('1.000');
    await page.getByRole('button', { name: /Konfirmasi Pesanan Sekarang/ }).click();
    await expect(page).toHaveURL(/\/pesanan-berhasil$/);
    await expect(page.getByText(/TM-/).first()).toBeVisible();
});

test('sidebar mobile, modal keyboard dan filter antrean admin', async ({ page }, testInfo) => {
    await login(page, testInfo.project.name, 'admin');
    if (testInfo.project.name === 'mobile') {
        const toggle = page.getByRole('button', { name: 'Buka navigasi admin' });
        await toggle.click();
        await expect(toggle).toHaveAttribute('aria-expanded', 'true');
        await page.keyboard.press('Escape');
        await expect(toggle).toHaveAttribute('aria-expanded', 'false');
        await expect(toggle).toBeFocused();
        await toggle.click();
    }
    await page.getByRole('navigation', { name: 'Navigasi admin' }).getByRole('link', { name: /Pencairan Saldo/ }).click();
    await page.getByLabel('Cari', { exact: true }).fill(`seller-${testInfo.project.name}@browser.tanimart.invalid`);
    await page.getByLabel('Status', { exact: true }).selectOption('pending');
    await page.getByLabel('Penanggung jawab').selectOption('unassigned');
    await page.getByRole('button', { name: 'Terapkan' }).click();
    await expect(page.locator('tbody tr')).toHaveCount(1);
    await expect(page.locator('tbody')).toContainText(`Seller ${testInfo.project.name}`);
    await noOverflow(page);
    await page.getByRole('link', { name: 'Lihat detail', exact: true }).click();
    await expect(page.getByRole('button', { name: 'Ambil pengajuan' })).toBeVisible();
    await page.goto('/');
    if (testInfo.project.name === 'mobile') await page.locator('[aria-controls="tmNavbarMenu"]').click();
    await page.locator('#tmSearchOpen').click();
    await page.keyboard.press('Shift+Tab');
    await expect(page.locator('#tmSearchClose')).toBeFocused();
    await page.keyboard.press('Shift+Tab');
    await expect(page.locator('.tm-search-submit')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.locator('#tmSearchOpen')).toBeFocused();
});

test('inbox admin terpisah dari inbox belanja pribadi', async ({ page }, testInfo) => {
    await login(page, testInfo.project.name, 'admin');
    await page.goto('/admin/notifikasi');
    await expect(page.getByRole('heading', { name: 'Notifikasi Admin', exact: true })).toBeVisible();
    await expect(page.getByText('Pengajuan operasional browser')).toBeVisible();
    await expect(page.getByText('Belanja pribadi browser')).toHaveCount(0);
    await page.goto('/notifikasi');
    await expect(page.getByText('Belanja pribadi browser')).toBeVisible();
    await expect(page.getByText('Pengajuan operasional browser')).toHaveCount(0);
    await page.getByRole('button', { name: 'Baca notifikasi', exact: true }).click();
    await expect(page).toHaveURL(/\/pesanan-saya$/);
    await page.goto('/admin/notifikasi');
    await expect(page.locator('.admin-notice-row').filter({ hasText: 'Pengajuan operasional browser' })).toContainText('Belum dibaca');
    await noOverflow(page);
});
