import { esc } from '../i18n.mjs';
import { icon } from '../icons.mjs';

// The ten topics with icon, title and summary; order follows the 40-week journey.
export const topicList = (t) => `<ol class="topic-list" data-rv data-stagger>${t('topics').map((tp) => `<li>
      <span class="topic-ic">${icon(tp.icon)}</span>
      <div><h3>${esc(tp.title)}</h3><p>${esc(tp.text)}</p></div>
    </li>`).join('')}</ol>`;
