// Inline SVG sprite. Use icon('arrow') wherever an icon is needed.
const S = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
const SYMBOLS = {
  arrow: `<path ${S} d="M5 12h14M13 6l6 6-6 6"/>`,
  mail: `<rect ${S} x="3" y="5" width="18" height="14" rx="2.5"/><path ${S} d="m4 7 8 6 8-6"/>`,
  pin: `<path ${S} d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle ${S} cx="12" cy="9.5" r="2.5"/>`,
  calendar: `<rect ${S} x="3.5" y="5" width="17" height="15" rx="2.5"/><path ${S} d="M3.5 10h17M8 3v4M16 3v4"/>`,
  globe: `<circle ${S} cx="12" cy="12" r="9"/><path ${S} d="M3 12h18M12 3c2.8 3 2.8 15 0 18M12 3c-2.8 3-2.8 15 0 18"/>`,
  leaf: `<path ${S} d="M5 19c0-8 5-13 14-14-1 9-6 14-14 14Zm0 0 7-7"/>`,
};

export function sprite() {
  return `<svg width="0" height="0" style="position:absolute" aria-hidden="true">${Object.entries(SYMBOLS)
    .map(([k, v]) => `<symbol id="i-${k}" viewBox="0 0 24 24">${v}</symbol>`).join('')}</svg>`;
}

export function icon(name, cls = 'ic') {
  if (!SYMBOLS[name]) throw new Error(`Unknown icon ${name}`);
  return `<svg class="${cls}" aria-hidden="true" focusable="false"><use href="#i-${name}"/></svg>`;
}
