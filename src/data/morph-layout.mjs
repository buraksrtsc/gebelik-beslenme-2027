// Signature moment: 18 foods scattered on a plate gather into the bowl a pregnant mother holds.
// Stage is 400×500 (viewBox units); x/y below are percentages of the stage, r degrees, s scale.

// The mother is two painted 4:5 illustrations: side profile (media/mom/anne-*) and turned to the viewer,
// smiling (media/mom/anne-smile-*). Her bowl sits in the same place in both.
// MOM_FRONT / MOM_FRONT_SMILE clip the copy of each that sits above the foods (the bowl's front wall
// and the hands), as percentages of the image, so the foods look as if they drop inside the bowl.
export const MOM_FRONT = [[57.2, 26.5], [58.8, 27.3], [61.5, 27.8], [65.9, 28], [70.4, 27.8], [73.1, 27.3], [74.5, 26.5],
  [75.3, 26.5], [75.3, 34.2], [56.2, 34.2], [56.2, 26.5]];
export const MOM_FRONT_SMILE = [[57.2, 26.4], [59, 26.9], [62, 27.2], [65.8, 27.3], [70, 27.2], [73, 26.9], [74.4, 26.4],
  [75.3, 26.4], [75.3, 33], [56, 33], [56, 26.4]];

// Bowl pile [X, Y, scale] in viewBox units (bowl rim ≈ x 229–298, y 133), big foods on the bottom row.
const PILE = {
  karpuz: [237, 135, 0.34], kavun: [250, 136, 0.34], ananas: [263, 134, 0.34], patlican: [276, 136, 0.34], misir: [289, 135, 0.34],
  avokado: [240, 125, 0.32], muz: [251.5, 124, 0.32], nar: [263, 125, 0.32], brokoli: [274.5, 124, 0.32], somon: [286, 125, 0.32],
  ispanak: [246, 115, 0.31], limon: [258, 114, 0.31], yumurta: [270, 115, 0.31], ceviz: [282, 114, 0.31],
  yogurt: [252, 105, 0.3], ahududu: [264, 104, 0.3], havuc: [276, 105, 0.3],
  hashas: [264, 95, 0.28],
};

const KEYS = ['brokoli', 'havuc', 'ispanak', 'ceviz', 'yumurta', 'yogurt', 'somon', 'nar', 'avokado',
  'muz', 'limon', 'ahududu', 'misir', 'patlican', 'ananas', 'kavun', 'karpuz', 'hashas'];

const pct = (X, Y) => ({ x: +(X / 4).toFixed(2), y: +(Y / 5).toFixed(2) });

export const MORPH_ITEMS = KEYS.map((key, i) => {
  // Plate: golden-angle spiral inside a 120-unit radius around the plate centre (200, 250).
  const rad = 120 * Math.sqrt((i + 0.5) / KEYS.length);
  const a = (i * 137.508 * Math.PI) / 180;
  const [bx, by, bs] = PILE[key];
  return {
    key,
    plate: { ...pct(200 + rad * Math.cos(a), 250 + rad * Math.sin(a)), r: ((i * 47) % 70) - 35, s: 0.9 + ((i * 13) % 5) * 0.05 },
    body: { ...pct(bx, by), r: ((i * 29) % 24) - 12, s: bs },
  };
});
