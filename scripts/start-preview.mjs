import { spawn, spawnSync } from 'node:child_process';
import { closeSync, existsSync, openSync } from 'node:fs';
import { join } from 'node:path';
import { setTimeout } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../', import.meta.url));
const tools = join(root, '.tools');
const php = join(tools, 'php', 'php.exe');
const pgCtl = join(tools, 'postgres', 'pgsql', 'bin', 'pg_ctl.exe');
const pgData = join(tools, 'pgdata');
const router = join(root, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php');
const url = 'http://127.0.0.1:8000/';

function startInBackground(args, logName, cwd = root) {
  const log = openSync(join(tools, logName), 'a');
  try {
    const process = spawn(php, args, {
      cwd, detached: true, windowsHide: true, stdio: ['ignore', log, log],
    });
    process.on('error', (error) => { console.error(error.message); });
    process.unref();
  } finally {
    closeSync(log);
  }
}

async function previewIsReady() {
  try {
    const response = await fetch(url, { signal: AbortSignal.timeout(2_500) });
    return response.ok && (await response.text()).includes('data-page=');
  } catch {
    return false;
  }
}

async function startPreview() {
  for (const path of [php, pgCtl, router, join(pgData, 'PG_VERSION'), join(root, '.env'), join(root, 'public', 'build', 'manifest.json')]) {
    if (!existsSync(path)) throw new Error(`The portable preview is missing ${path}. See INSTALLATION.md for setup.`);
  }

  const status = spawnSync(pgCtl, ['-D', pgData, 'status'], { cwd: root, windowsHide: true, encoding: 'utf8' });
  if (status.status !== 0) {
    if (status.status !== 3) throw new Error(status.error?.message ?? status.stderr.trim());
    const log = openSync(join(tools, 'preview-postgres.log'), 'a');
    try {
      const start = spawnSync(pgCtl, ['-D', pgData, '-l', join(tools, 'postgres.log'), '-o', '-h 127.0.0.1 -p 55432', '-w', 'start'], {
        cwd: root, windowsHide: true, stdio: ['ignore', log, log],
      });
      if (start.status !== 0) throw new Error(start.error?.message ?? 'PostgreSQL failed to start. See .tools/preview-postgres.log.');
    } finally {
      closeSync(log);
    }
  }

  if (!await previewIsReady()) {
    startInBackground(['-S', '127.0.0.1:8000', router], 'preview-web.log', join(root, 'public'));
    for (let check = 0; check < 24; check++) {
      await setTimeout(500);
      if (await previewIsReady()) {
        console.log(`Retecho is ready at ${url}`);
        return;
      }
    }
    throw new Error('Retecho did not respond. See .tools/preview-web.log.');
  }

  console.log(`Retecho is already running at ${url}`);
}

startPreview().catch((error) => {
  console.error(error.message);
  process.exitCode = 1;
});
