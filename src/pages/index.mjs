import { hero } from '../sections/hero.mjs';
import { countdown } from '../sections/countdown.mjs';
import { about } from '../sections/about.mjs';
import { journey } from '../sections/journey.mjs';
import { topicsGrid, committees, dates, sponsorsSection, city } from '../sections/home-rest.mjs';

// Homepage sections in spec order; later sections are appended task by task.
export const SECTIONS = [hero, countdown, about, journey, topicsGrid, committees, dates, sponsorsSection, city];

export default (t, ctx) => SECTIONS.map((s) => s(t, ctx)).join('\n');
