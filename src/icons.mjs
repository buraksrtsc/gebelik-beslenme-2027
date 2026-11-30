// Inline SVG sprite. Use icon('arrow') wherever an icon is needed.
const S = 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
const SYMBOLS = {
  home: `<path ${S} d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1Z"/>`,
  arrow: `<path ${S} d="M5 12h14M13 6l6 6-6 6"/>`,
  check: `<path ${S} d="M5 12.5 10 17l9-10"/>`,
  mail: `<rect ${S} x="3" y="5" width="18" height="14" rx="2.5"/><path ${S} d="m4 7 8 6 8-6"/>`,
  pin: `<path ${S} d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21Z"/><circle ${S} cx="12" cy="9.5" r="2.5"/>`,
  calendar: `<rect ${S} x="3.5" y="5" width="17" height="15" rx="2.5"/><path ${S} d="M3.5 10h17M8 3v4M16 3v4"/>`,
  globe: `<circle ${S} cx="12" cy="12" r="9"/><path ${S} d="M3 12h18M12 3c2.8 3 2.8 15 0 18M12 3c-2.8 3-2.8 15 0 18"/>`,
  leaf: `<path ${S} d="M5 19c0-8 5-13 14-14-1 9-6 14-14 14Zm0 0 7-7"/>`,
  pill: `<g transform="rotate(-35 12 12)"><rect ${S} x="3" y="8.5" width="18" height="7" rx="3.5"/><path ${S} d="M12 8.5v7"/></g>`,
  wave: `<path ${S} d="M3 9c2-2 4-2 6 0s4 2 6 0 4-2 6 0M3 15c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/>`,
  scale: `<rect ${S} x="4" y="4" width="16" height="16" rx="3.5"/><path ${S} d="M8.5 10a4 4 0 0 1 7 0M12 10l1.5-2"/>`,
  shield: `<path ${S} d="M12 3 5 6v5.5c0 4.5 3 8 7 9.5 4-1.5 7-5 7-9.5V6l-7-3Z"/><path ${S} d="m9 12 2 2 4-4"/>`,
  drop: `<path ${S} d="M12 3s-6 6.6-6 11a6 6 0 0 0 12 0c0-4.4-6-11-6-11Z"/><path ${S} d="M10 14h4M12 12v4"/>`,
  pulse: `<path ${S} d="M3 12h4l2-5 4 10 2-5h6"/>`,
  dna: `<path ${S} d="M7 3c0 6 10 6 10 12 0 3-1.5 4.5-2 6M17 3c0 6-10 6-10 12 0 3 1.5 4.5 2 6M8.5 6.5h7M8.5 17.5h7"/>`,
  heart: `<path ${S} d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>`,
  bowl: `<path ${S} d="M3.5 11h17a8.5 8.5 0 0 1-17 0ZM9 7.5c0-1.5 1-2 1-3.5M14 7.5c0-1.5 1-2 1-3.5"/>`,
};

export function sprite() {
  return `<svg width="0" height="0" style="position:absolute" aria-hidden="true">${Object.entries(SYMBOLS)
    .map(([k, v]) => `<symbol id="i-${k}" viewBox="0 0 24 24">${v}</symbol>`).join('')}</svg>`;
}

export function icon(name, cls = 'ic') {
  if (!SYMBOLS[name]) throw new Error(`Unknown icon ${name}`);
  return `<svg class="${cls}" aria-hidden="true" focusable="false"><use href="#i-${name}"/></svg>`;
}
