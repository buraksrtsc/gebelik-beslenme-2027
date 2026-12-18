// Builds the site into the given folder and points its API at a throw-away SQLite file
// with the "log" mail driver. Used by tests/panel.test.mjs and for trying the panel by hand:
//   node tests/php/setup.mjs <folder>
import { mkdir, rm, writeFile } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { build } from '../../build.mjs';

export async function setup(dir) {
  await mkdir(dir, { recursive: true });
  await build({ outDir: dir });
  await writeFile(join(dir, 'api/config.php'), `<?php
return [
    'db' => ['dsn' => 'sqlite:' . __DIR__ . '/test.sqlite'],
    'mail' => ['driver' => 'log', 'from' => 'test@example.com', 'fromName' => 'Test', 'notify' => 'ofis@example.com'],
    'siteUrl' => 'http://localhost/',
    'setupToken' => 'yerel-kurulum-anahtari',
    'acceptDraft' => true,
];
`);
  await rm(join(dir, 'api/test.sqlite'), { force: true });
  return dir;
}

if (process.argv[1] && import.meta.url === pathToFileURL(resolve(process.argv[1])).href) {
  if (!process.argv[2]) { console.error('kullanım: node tests/php/setup.mjs <hedef>'); process.exit(2); }
  await setup(resolve(process.argv[2]));
}
