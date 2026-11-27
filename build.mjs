import { readFileSync, writeFileSync, mkdirSync, cpSync, existsSync, rmSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { createT } from './src/i18n.mjs';
import { layout } from './src/layout.mjs';

const ROOT = dirname(fileURLToPath(import.meta.url));
export const LANGS = ['tr', 'en'];
export const PAGES = ['index', 'davet', 'kurullar', 'program', 'genel-bilgiler', 'kayit-konaklama', 'bildiriler', 'iletisim', 'ilk-1000-gun']
  .map((id) => ({ id, file: `${id}.html` }));

const readJSON = (p) => JSON.parse(readFileSync(join(ROOT, p), 'utf8'));

export function makeMedia(manifest, lang, prefix) {
  return (key) => {
    const m = manifest[key];
    if (!m) throw new Error(`Missing media key: ${key}`);
    return { ...m, src: prefix + m.src, poster: m.poster ? prefix + m.poster : undefined, alt: m.alt ? m.alt[lang] ?? '' : '' };
  };
}

async function loadPage(id) {
  const f = join(ROOT, 'src/pages', `${id}.mjs`);
  const mod = await import(pathToFileURL(existsSync(f) ? f : join(ROOT, 'src/pages/_stub.mjs')).href + `?v=${Date.now()}`);
  return mod.default;
}

export async function build({ outDir = join(ROOT, 'dist'), overrides = {} } = {}) {
  rmSync(outDir, { recursive: true, force: true });
  mkdirSync(outDir, { recursive: true });
  const manifest = readJSON('content/media.json');
  const sponsors = overrides.sponsors ?? (existsSync(join(ROOT, 'content/sponsors.json')) ? readJSON('content/sponsors.json') : { tiers: [] });
  const chrome = existsSync(join(ROOT, 'src/chrome.mjs')) ? await import(pathToFileURL(join(ROOT, 'src/chrome.mjs')).href + `?v=${Date.now()}`) : null;

  for (const lang of LANGS) {
    const dict = readJSON(`content/${lang}.json`);
    const t = createT(dict, lang);
    const prefix = lang === 'tr' ? '' : '../';
    for (const page of PAGES) {
      const ctx = {
        lang, prefix, pageId: page.id, selfFile: page.file, dict, sponsors,
        altHref: lang === 'tr' ? `en/${page.file}` : `../${page.file}`,
        media: makeMedia(manifest, lang, prefix),
      };
      if (chrome) { ctx.header = () => chrome.header(t, ctx); ctx.footer = () => chrome.footer(t, ctx); }
      const render = await loadPage(page.id);
      const body = render(t, ctx);
      const title = page.id === 'index' ? t('site.title') : `${t(`pages.${page.id}.title`)} · ${t('site.short')}`;
      const html = layout({ t, lang, pageId: page.id, title, body, ctx });
      const dest = join(outDir, lang === 'tr' ? '' : 'en', page.file);
      mkdirSync(dirname(dest), { recursive: true });
      writeFileSync(dest, html);
    }
  }
  for (const [src, dst] of [['src/styles.css', 'styles.css'], ['src/js', 'js'], ['src/data', 'data'], ['media', 'media']]) {
    if (existsSync(join(ROOT, src))) cpSync(join(ROOT, src), join(outDir, dst), { recursive: true });
  }
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
  await build();
  console.log('built → dist/');
}
