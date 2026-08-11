import { cp, mkdir, readFile, rm, writeFile } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { resolve } from 'node:path';

const root = process.cwd();
const payload = resolve(root, 'desktop/payload');
const appTarget = resolve(payload, 'stockflow');
const runtimeTarget = resolve(payload, 'runtime/php');
const phpSource = process.env.DESKTOP_PHP_DIR || 'C:/laragon/bin/php/php-8.4.23-Win32-vs17-x64';
const tauriConfig = JSON.parse(await readFile(resolve(root, 'src-tauri/tauri.conf.json'), 'utf8'));

const copy = async (source, destination, filter) => {
  if (!existsSync(source)) throw new Error(`Required desktop build asset is missing: ${source}`);
  await cp(source, destination, { recursive: true, filter });
};

await rm(payload, { recursive: true, force: true });
await mkdir(appTarget, { recursive: true });

for (const entry of ['app', 'bootstrap', 'config', 'database/migrations', 'database/seeders', 'lang', 'public', 'resources/views', 'routes', 'vendor']) {
  const source = resolve(root, entry);
  const target = resolve(appTarget, entry);
  await copy(source, target, (path) => {
    const normalized = path.replaceAll('\\', '/');
    return !normalized.includes('storage/framework/views')
      && !normalized.endsWith('/public/storage')
      && !normalized.endsWith('/storage/installed');
  });
}

for (const file of ['artisan', 'composer.json', 'composer.lock', 'server.php']) {
  const source = resolve(root, file);
  if (existsSync(source)) await copy(source, resolve(appTarget, file));
}

await copy(resolve(root, 'desktop/laravel-router.php'), resolve(appTarget, 'server.php'));
await writeFile(resolve(appTarget, '.desktop-version'), `${tauriConfig.version}\n`);
await copy(resolve(root, 'node_modules/alpinejs/dist/cdn.min.js'), resolve(appTarget, 'public/vendor/alpinejs/cdn.min.js'));

await writeFile(resolve(appTarget, '.env.desktop'), `APP_NAME=StockFlowPOS\nAPP_ENV=production\nAPP_DEBUG=false\nAPP_URL=http://127.0.0.1:0\nAPP_KEY=\nAPP_TIMEZONE=Africa/Nairobi\nLOG_CHANNEL=single\nLOG_LEVEL=warning\nDB_CONNECTION=sqlite\nDB_DATABASE=database/database.sqlite\nSESSION_DRIVER=file\nSESSION_SECURE_COOKIE=false\nSESSION_SAME_SITE=lax\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nFILESYSTEM_DISK=public\nSANCTUM_STATEFUL_DOMAINS=127.0.0.1,localhost\n`);

await mkdir(runtimeTarget, { recursive: true });
await copy(phpSource, runtimeTarget);

// Laragon's development php.ini contains absolute paths such as
// C:/laragon/.../ext and enables Xdebug. Those paths do not exist on a
// customer's computer. PHP resolves "ext" relative to php.exe on Windows,
// which keeps the bundled runtime self-contained.
const phpIniPath = resolve(runtimeTarget, 'php.ini');
if (!existsSync(phpIniPath)) {
  throw new Error(`Bundled PHP is missing php.ini: ${phpIniPath}`);
}

const portablePhpIni = (await readFile(phpIniPath, 'utf8'))
  .replace(/^\s*extension_dir\s*=.*$/mi, 'extension_dir = "ext"')
  .replace(/^\s*zend_extension\s*=.*xdebug.*(?:\r?\n|$)/gmi, '')
  .replace(/^\s*error_log\s*=.*(?:\r?\n|$)/gmi, 'error_log=\n')
  .replace(/^\s*include_path\s*=.*(?:\r?\n|$)/gmi, 'include_path="."\n')
  .replace(/^\s*sendmail_path\s*=.*(?:\r?\n|$)/gmi, 'sendmail_path=\n')
  .replace(/^\s*session\.save_path\s*=.*(?:\r?\n|$)/gmi, 'session.save_path=\n')
  .replace(/^\s*curl\.cainfo\s*=.*(?:\r?\n|$)/gmi, 'curl.cainfo=\n')
  .replace(/\[Xdebug\][^\[]*(\r?\n[^\[].*)*/gmi, '');

await writeFile(phpIniPath, portablePhpIni);
console.log(`Desktop payload prepared with PHP from ${phpSource}`);
