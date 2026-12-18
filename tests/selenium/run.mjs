import { spawn, spawnSync } from 'node:child_process';
import { once } from 'node:events';
import { rm, writeFile } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import process from 'node:process';

const root = process.cwd();
const port = Number(process.env.SELENIUM_TEST_PORT ?? 8765);
const baseUrl = `http://127.0.0.1:${port}`;
const dbPath = path.join(os.tmpdir(), `fintracker-selenium-${process.pid}.sqlite`);
const php = process.env.PHP_BINARY ?? 'php';
const phpArgs = ['-d', 'extension=php_pdo_sqlite.dll', '-d', 'extension=php_sqlite3.dll'];
const env = {
    ...process.env,
    APP_NAME: 'finTracker Selenium',
    APP_ENV: 'testing',
    APP_KEY: 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    APP_DEBUG: 'true',
    APP_URL: baseUrl,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: dbPath,
    DB_URL: '',
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'array',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    BCRYPT_ROUNDS: '4',
    SE_CACHE_PATH: path.join(os.tmpdir(), 'fintracker-selenium-cache'),
};

await writeFile(dbPath, '');
const migrate = spawnSync(php, [...phpArgs, 'artisan', 'migrate:fresh', '--seed', '--force'], {
    cwd: root,
    env,
    encoding: 'utf8',
    stdio: 'ignore',
});
if (migrate.status !== 0) {
    await rm(dbPath, { force: true });
    process.exit(migrate.status ?? 1);
}

const server = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', 'public', 'public/index.php'], {
    cwd: root,
    env,
    stdio: 'ignore',
});
let serverReady = false;
try {
    for (let attempt = 0; attempt < 80; attempt++) {
        if (server.exitCode !== null) throw new Error(`Laravel test server exited with code ${server.exitCode}`);
        try {
            const response = await fetch(baseUrl);
            if (response.status < 500) {
                serverReady = true;
                break;
            }
        } catch {
            // The PHP server is still starting.
        }
        await new Promise(resolve => setTimeout(resolve, 250));
    }
    if (!serverReady) throw new Error(`Laravel test server did not become ready at ${baseUrl}`);

    const tests = spawn(process.execPath, ['--test', '--test-reporter=dot', 'tests/selenium/scenarios.test.mjs'], {
        cwd: root,
        env: { ...env, SELENIUM_BASE_URL: baseUrl },
        stdio: 'inherit',
    });
    const [code] = await once(tests, 'exit');
    process.exitCode = code ?? 1;
    if (process.exitCode === 0) console.log('Selenium E2E: all 100 distinct browser scenarios passed.');
} catch (error) {
    console.error(error);
    process.exitCode = 1;
} finally {
    server.kill();
    await once(server, 'exit').catch(() => {});
    await rm(dbPath, { force: true });
    await rm(`${dbPath}-journal`, { force: true });
    await rm(`${dbPath}-wal`, { force: true });
    await rm(`${dbPath}-shm`, { force: true });
}
