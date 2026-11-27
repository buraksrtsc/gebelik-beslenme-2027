import { esc } from '../i18n.mjs';

// A row of info cards: [title, what the card covers].
export const tbaBlocks = (t, blocks) => `<ul class="tba-grid" data-rv data-stagger>${blocks.map(([h, p]) => `<li class="tba-card">
      <h2>${esc(h)}</h2>
      <p>${esc(p)}</p>
    </li>`).join('')}</ul>`;

export const mailLink = (t, cls = 'text-link') => `<a class="${cls}" href="mailto:${esc(t('secretariat.email'))}">${esc(t('secretariat.email'))}</a>`;
