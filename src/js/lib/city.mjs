// Ankara section maths: circular reveal radius and gentle image parallax (both in %).
import { clamp01 } from './progress.mjs';

export const clipRadius = (p) => 18 + 72 * clamp01(p);
export const parallaxY = (centerOffset) => -6 * centerOffset + 0; // + 0 turns -0 into 0
