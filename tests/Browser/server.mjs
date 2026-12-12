import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, writeFileSync, existsSync, rmSync, realpathSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve, basename, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const php = process.env.TANIMART_TEST_PHP || (process.platform === 'win32' && existsSync('C:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe') ? 'C:/laragon/bin/php/php-8.1.10-Win32-vs16-x64/php.exe' : 'php');
const drivers = execFileSync(php, ['-r', 'echo json_encode(PDO::getAvailableDrivers());'], { encoding: 'utf8' });
const args = JSON.parse(drivers).includes('sqlite') ? [] : ['-d', `extension=${process.platform === 'win32' ? 'php_pdo_sqlite.dll' : 'pdo_sqlite'}`];
const fixture = mkdtempSync(join(tmpdir(), 'tanimart-browser-'));
for (const part of ['storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'storage/logs', 'storage/app']) mkdirSync(join(fixture, part), { recursive: true });
writeFileSync(join(fixture, 'browser-test.marker'), 'TaniMart isolated browser fixture');
writeFileSync(join(fixture, 'browser.sqlite'), '');
const env = { ...process.env, TANIMART_BROWSER_DIR: fixture };
function cleanup() {
    const target = resolve(fixture);
    if (dirname(target).toLowerCase() === realpathSync(tmpdir()).toLowerCase() && basename(target).startsWith('tanimart-browser-') && existsSync(join(target, 'browser-test.marker'))) rmSync(target, { recursive: true, force: true });
}
try { execFileSync(php, [...args, join(here, 'setup.php')], { env, stdio: 'inherit' }); }
catch (error) { cleanup(); throw error; }
const server = spawn(php, [...args, '-S', '127.0.0.1:18770', join(here, 'router.php')], { env, stdio: ['ignore', 'inherit', 'ignore'], windowsHide: true });
server.on('exit', code => { cleanup(); process.exit(code ?? 1); });
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => server.kill());
