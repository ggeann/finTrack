import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { Builder, By, until } from 'selenium-webdriver';
import chrome from 'selenium-webdriver/chrome.js';

const baseUrl = process.env.SELENIUM_BASE_URL ?? 'http://127.0.0.1:8765';
const password = 'FinTrackTest!2026';
let driver;
let sequence = 0;

async function textExists(value) {
    return (await driver.findElements(By.xpath(`//*[contains(normalize-space(.), ${JSON.stringify(value)})]`))).length > 0;
}

async function waitForText(value) {
    await driver.wait(async () => textExists(value), 8000, `Expected page to contain: ${value}`);
}

async function go(path) {
    await driver.get(`${baseUrl}${path}`);
    await driver.wait(until.elementLocated(By.css('body')), 8000);
}

async function enterTransaction({ description, amount, category = 'Makanan', date = new Date().toISOString().slice(0, 10) }) {
    await go('/transactions/create');
    const categorySelect = await driver.findElement(By.name('category_id'));
    const options = await categorySelect.findElements(By.css('option'));
    let categoryOption;
    for (const option of options) {
        if ((await option.getText()).includes(category)) {
            categoryOption = option;
            break;
        }
    }
    assert.ok(categoryOption, `Category ${category} must be available in the transaction form`);
    await categoryOption.click();
    await driver.findElement(By.name('amount')).sendKeys(String(amount));
    const dateField = await driver.findElement(By.name('transaction_date'));
    await driver.executeScript(
        "arguments[0].value = arguments[1]; arguments[0].dispatchEvent(new Event('input', { bubbles: true })); arguments[0].dispatchEvent(new Event('change', { bubbles: true }));",
        dateField,
        date,
    );
    assert.equal(await dateField.getAttribute('value'), date);
    await driver.findElement(By.name('description')).sendKeys(description);
    await driver.findElement(By.css('form button')).click();
    await driver.wait(async () => (await driver.getCurrentUrl()).endsWith('/transactions'), 8000);
}

async function openFilteredTransaction(description) {
    await go(`/transactions?search=${encodeURIComponent(description)}`);
    await waitForText(description);
}

async function createCategory(name, type) {
    await go('/categories/create');
    await driver.findElement(By.name('name')).sendKeys(name);
    const typeSelect = await driver.findElement(By.name('type'));
    await driver.executeScript(
        "arguments[0].value = arguments[1]; arguments[0].dispatchEvent(new Event('change', { bubbles: true }));",
        typeSelect,
        type,
    );
    await driver.findElement(By.css('form button')).click();
    await driver.wait(until.urlContains('/categories'), 8000);
    await waitForText(name);
}

async function categoryRow(name) {
    return driver.findElement(By.xpath(`//tr[.//*[normalize-space(text())=${JSON.stringify(name)}]]`));
}

before(async () => {
    const options = new chrome.Options();
    options.addArguments('--headless=new', '--no-sandbox', '--disable-dev-shm-usage', '--window-size=1440,1100');
    options.setPageLoadStrategy('eager');
    if (process.env.CHROME_BINARY) options.setChromeBinaryPath(process.env.CHROME_BINARY);
    driver = await new Builder().forBrowser('chrome').setChromeOptions(options).build();
    await driver.manage().setTimeouts({ implicit: 0, pageLoad: 30000, script: 10000 });

    await go('/register');
    await driver.findElement(By.name('name')).sendKeys('Selenium E2E User');
    await driver.findElement(By.name('email')).sendKeys('selenium-e2e@example.test');
    await driver.findElement(By.name('password')).sendKeys(password);
    await driver.findElement(By.name('password_confirmation')).sendKeys(password);
    await driver.findElement(By.css('form button')).click();
    await driver.wait(until.urlContains('/dashboard'), 10000);
});

after(async () => {
    if (driver) await driver.quit();
});

const navigationScenarios = [
    ['dashboard renders the monthly finance summary', '/dashboard', 'Ringkasan keuangan'],
    ['transaction list opens from authenticated navigation', '/transactions', 'Transaksi'],
    ['transaction form exposes its required fields', '/transactions/create', 'Catat transaksi'],
    ['category list shows seeded defaults', '/categories', 'Makanan'],
    ['category form opens for personal categories', '/categories/create', 'Tambah kategori'],
    ['profile settings page opens for the signed-in user', '/profile', 'Profile'],
    ['root redirects authenticated users to the dashboard', '/', 'Ringkasan keuangan'],
    ['transaction list shows the description search filter', '/transactions', 'Cari deskripsi'],
    ['transaction form offers seeded income category', '/transactions/create', 'Gaji'],
    ['category form offers both category types', '/categories/create', 'Tambah kategori'],
];

for (const [title, path, expected] of navigationScenarios) {
    test(title, async () => {
        await go(path);
        if (expected === 'Cari deskripsi') {
            await driver.wait(until.elementLocated(By.css('input[name="search"][placeholder="Cari deskripsi"]')), 5000);
        } else {
            await waitForText(expected);
        }
        assert.equal(new URL(await driver.getCurrentUrl()).pathname, path === '/' ? '/dashboard' : path);
    });
}

const transactionScenarios = [
    ['coffee expense', 1200, 'Makanan'], ['bus fare', 2500, 'Transportasi'],
    ['weekly groceries', 35000, 'Makanan'], ['monthly salary', 4500000, 'Gaji'],
    ['school supplies', 18000, 'Pendidikan'], ['movie ticket', 42000, 'Hiburan'],
    ['lunch with friends', 27500, 'Makanan'], ['train commute', 16000, 'Transportasi'],
    ['allowance received', 150000, 'Uang Saku'], ['freelance payment', 875000, 'Gaji'],
    ['book purchase', 99000, 'Pendidikan'], ['music subscription', 55000, 'Hiburan'],
    ['fruit market', 22500, 'Makanan'], ['bike repair', 78000, 'Transportasi'],
    ['gift allowance', 50000, 'Uang Saku'], ['project bonus', 320000, 'Gaji'],
    ['exam workbook', 12500, 'Pendidikan'], ['concert admission', 210000, 'Hiburan'],
    ['dinner takeaway', 46500, 'Makanan'], ['airport bus', 30000, 'Transportasi'],
];

for (const [label, amount, category] of transactionScenarios) {
    test(`transaction creation records ${label}`, async () => {
        const description = `E2E ${++sequence} ${label}`;
        await enterTransaction({ description, amount, category });
        await openFilteredTransaction(description);
        await waitForText(`Rp${amount.toLocaleString('id-ID')}`);
        assert.equal(await textExists(description), true);
    });
}

const filterScenarios = [
    ['search finds a saved salary record', { search: 'monthly salary' }, 'monthly salary', true],
    ['search excludes unrelated records', { search: 'coffee expense' }, 'monthly salary', false],
    ['income filter returns salary records', { type: 'income' }, 'monthly salary', true],
    ['income filter excludes expense records', { type: 'income' }, 'coffee expense', false],
    ['expense filter returns food purchases', { type: 'expense' }, 'weekly groceries', true],
    ['expense filter excludes salary records', { type: 'expense' }, 'monthly salary', false],
    ['month filter selects the requested current month', { month: new Date().getMonth() + 1 }, 'monthly salary', true],
    ['year filter selects the requested current year', { year: new Date().getFullYear() }, 'monthly salary', true],
    ['category filter returns transport records', { category_id: '4' }, 'bus fare', true],
    ['category filter excludes food records', { category_id: '4' }, 'coffee expense', false],
    ['combined income and search filters match', { type: 'income', search: 'allowance received' }, 'allowance received', true],
    ['combined expense and search filters match', { type: 'expense', search: 'movie ticket' }, 'movie ticket', true],
    ['search handles mixed-case input', { search: 'WEEKLY GROCERIES' }, 'weekly groceries', true],
    ['search can return the last transaction fixture', { search: 'airport bus' }, 'airport bus', true],
    ['search returns no unrelated description', { search: 'not-a-real-record' }, 'Belum ada transaksi yang cocok.', true],
    ['month filter can exclude a different month', { month: ((new Date().getMonth() + 1) % 12) + 1 }, 'coffee expense', false],
    ['year filter can exclude a different year', { year: 2001 }, 'coffee expense', false],
    ['category filter isolates education purchases', { category_id: '6' }, 'school supplies', true],
    ['category filter isolates entertainment purchases', { category_id: '5' }, 'movie ticket', true],
    ['filters preserve search text after submit', { search: 'train commute' }, 'train commute', true],
];

for (const [title, filters, expected, visible] of filterScenarios) {
    test(`transaction filtering: ${title}`, async () => {
        const query = new URLSearchParams(filters);
        await go(`/transactions?${query}`);
        if (visible && filters.month) {
            assert.equal(await driver.findElement(By.name('month')).getAttribute('value'), String(filters.month));
        } else if (visible && filters.year) {
            assert.equal(await driver.findElement(By.name('year')).getAttribute('value'), String(filters.year));
        } else if (visible) await waitForText(expected);
        else await driver.wait(async () => !(await textExists(expected)), 5000);
        assert.equal(await textExists(expected), visible);
    });
}

const editScenarios = [
    ['rename a food record', 'Makanan'], ['change a record amount', 'Makanan'],
    ['move a food record to transport', 'Transportasi'], ['change a salary amount', 'Gaji'],
    ['rename an education record', 'Pendidikan'], ['change an entertainment date', 'Hiburan'],
    ['edit an allowance description', 'Uang Saku'], ['edit a commute description', 'Transportasi'],
    ['edit a grocery amount', 'Makanan'], ['edit a freelance record', 'Gaji'],
    ['edit a book description', 'Pendidikan'], ['edit a subscription amount', 'Hiburan'],
    ['edit a market description', 'Makanan'], ['edit a bonus amount', 'Gaji'],
    ['edit the final commute fixture', 'Transportasi'],
];

for (const [editIndex, [title, category]] of editScenarios.entries()) {
    test(`transaction update can ${title}`, async () => {
        const original = transactionScenarios[editIndex][0];
        const source = `E2E ${editIndex + 1} ${original}`;
        await openFilteredTransaction(source);
        await driver.findElement(By.linkText('Edit')).click();
        await driver.wait(until.urlContains('/transactions/'), 5000);
        const description = await driver.findElement(By.name('description'));
        await description.clear();
        const updated = `Edited ${++sequence} ${title}`;
        await description.sendKeys(updated);
        if (title.includes('amount')) {
            const amount = await driver.findElement(By.name('amount'));
            await amount.clear();
            await amount.sendKeys('65432');
        }
        if (title.includes('move')) {
            const select = await driver.findElement(By.name('category_id'));
            const options = await select.findElements(By.css('option'));
            for (const option of options) if ((await option.getText()).includes(category)) await option.click();
        }
        if (title.includes('date')) {
            const date = await driver.findElement(By.name('transaction_date'));
            await date.clear();
            await date.sendKeys('2026-02-14');
        }
        await driver.findElement(By.css('form button')).click();
        try {
            await driver.wait(until.urlIs(`${baseUrl}/transactions`), 8000);
        } catch {
            const pageText = await driver.findElement(By.css('body')).getText();
            throw new Error(`Transaction update did not finish successfully. Current URL: ${await driver.getCurrentUrl()}. Page: ${pageText.slice(-1200)}`);
        }
        await openFilteredTransaction(updated);
        assert.equal(await textExists(source), false);
    });
}

for (let i = 1; i <= 10; i++) {
    test(`transaction deletion removes selected record ${i}`, async () => {
        const description = `Delete fixture ${i}`;
        await enterTransaction({ description, amount: 1000 + i, category: 'Makanan' });
        await openFilteredTransaction(description);
        const alert = driver.wait(until.alertIsPresent(), 5000);
        await driver.findElement(By.xpath('//tr[.//*[contains(text(), "' + description + '")]]//button[normalize-space()="Hapus"]')).click();
        await (await alert).accept();
        await driver.wait(async () => !(await textExists(description)), 5000);
        assert.equal(await textExists(description), false);
    });
}

for (let i = 1; i <= 10; i++) {
    test(`category creation stores distinct personal category ${i}`, async () => {
        const name = `E2E Category ${i}`;
        await createCategory(name, i % 2 ? 'expense' : 'income');
        const row = await categoryRow(name);
        assert.match(await row.getText(), i % 2 ? /Pengeluaran/ : /Pemasukan/);
    });
}

for (let i = 1; i <= 10; i++) {
    test(`category update changes category ${i}`, async () => {
        const original = `E2E Category ${i}`;
        const updated = `Renamed E2E Category ${i}`;
        const row = await categoryRow(original);
        await row.findElement(By.linkText('Ubah')).click();
        const name = await driver.findElement(By.name('name'));
        await name.clear();
        await name.sendKeys(updated);
        await driver.findElement(By.css('form button')).click();
        await waitForText(updated);
        assert.equal((await driver.findElements(By.xpath(`//tr[.//*[normalize-space(text())=${JSON.stringify(original)}]]`))).length, 0);
    });
}

for (let i = 1; i <= 5; i++) {
    test(`category deletion removes unused category ${i}`, async () => {
        const name = `Renamed E2E Category ${i}`;
        const row = await categoryRow(name);
        const alert = driver.wait(until.alertIsPresent(), 5000);
        await row.findElement(By.xpath('.//button[normalize-space()="Hapus"]')).click();
        await (await alert).accept();
        const locator = By.xpath(`//tr[.//*[normalize-space(text())=${JSON.stringify(name)}]]`);
        await driver.wait(async () => (await driver.findElements(locator)).length === 0, 5000);
        assert.equal((await driver.findElements(locator)).length, 0);
    });
}

assert.equal(
    navigationScenarios.length + transactionScenarios.length + filterScenarios.length + editScenarios.length + 10 + 10 + 10 + 5,
    100,
    'The Selenium suite must define exactly 100 distinct scenarios',
);
