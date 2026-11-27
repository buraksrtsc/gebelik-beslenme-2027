import { hero } from '../sections/hero.mjs';
import { about } from '../sections/about.mjs';
import { journey } from '../sections/journey.mjs';
import { topicsGrid, committees, dates, sponsorsSection, city } from '../sections/home-rest.mjs';

// Homepage sections in order. The countdown lives inside the hero (sections/countdown.mjs).
export const SECTIONS = [hero, city, about, journey, topicsGrid, committees, dates, sponsorsSection];

export default (t, ctx) => SECTIONS.map((s) => s(t, ctx)).join('\n');
