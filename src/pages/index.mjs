import { hero } from '../sections/hero.mjs';
import { countdown } from '../sections/countdown.mjs';
import { about } from '../sections/about.mjs';

// Homepage sections in spec order; later sections are appended task by task.
export const SECTIONS = [hero, countdown, about];

export default (t, ctx) => SECTIONS.map((s) => s(t, ctx)).join('\n');
