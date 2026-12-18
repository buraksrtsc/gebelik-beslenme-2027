// The management panel's PHP tests. Skipped on a machine without PHP.
import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtemp, readdir, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { setup } from './php/setup.mjs';

const here = fileURLToPath(new URL('./php/', import.meta.url));
const php = spawnSync('php', ['-r', 'echo extension_loaded("pdo_sqlite") ? "ok" : "";'], { encoding: 'utf8' });
const skip = php.stdout === 'ok' ? false : 'PHP (pdo_sqlite) yok';

for (const file of (await readdir(here)).filter((f) => f.endsWith('_test.php')).sort()) {
  test(`panel: ${file}`, { skip }, async () => {
    const dir = await mkdtemp(join(tmpdir(), 'panel-'));
    try {
      await setup(dir);
      const run = spawnSync('php', [join(here, file), dir], { encoding: 'utf8' });
      assert.equal(run.status, 0, run.stdout + run.stderr);
    } finally {
      await rm(dir, { recursive: true, force: true });
    }
  });
}
