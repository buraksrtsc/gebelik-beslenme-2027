import { esc } from './i18n.mjs';

export function layout({ t, lang, pageId, title, body, ctx }) {
  const { prefix, altHref, selfFile } = ctx;
  const trHref = lang === 'tr' ? selfFile : altHref;
  const enHref = lang === 'en' ? selfFile : altHref;
  return `<!doctype html>
<html lang="${lang}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${esc(title)}</title>
<meta name="description" content="${esc(t('site.description'))}">
<meta name="theme-color" content="#061e6b">
<link rel="icon" type="image/webp" href="${ctx.prefix}media/emblem-160.webp">
<link rel="alternate" hreflang="tr" href="${trHref}">
<link rel="alternate" hreflang="en" href="${enHref}">
<link rel="alternate" hreflang="x-default" href="${trHref}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap">
<link rel="stylesheet" href="${prefix}styles.css${ctx.v ? `?v=${ctx.v}` : ''}">
</head>
<body data-page="${pageId}">
${ctx.header ? ctx.header() : ''}
<main id="main">
${body}
</main>
${ctx.footer ? ctx.footer() : ''}
<script type="module" src="${prefix}js/site.mjs${ctx.v ? `?v=${ctx.v}` : ''}"></script>
</body>
</html>
`;
}
