// Signature moment: 18 foods scattered on a plate gather into a pregnant silhouette.
// Stage is 400×500 (viewBox units); x/y below are percentages of the stage, r degrees, s scale.

export const SILHOUETTE_PATH =
  'M205 32C228 32 244 50 243 74C243 88 238 98 230 104L224 122C246 132 262 158 266 184C268 200 258 210 252 216' +
  'C292 236 326 268 326 300C326 336 298 360 268 368C258 396 250 440 238 492L180 492C176 440 164 396 160 360' +
  'C150 330 154 300 164 278C170 250 160 214 162 186C164 160 176 136 190 124L188 108C174 98 167 86 167 72' +
  'C167 50 183 32 205 32Z';

const KEYS = ['brokoli', 'havuc', 'ispanak', 'ceviz', 'yumurta', 'yogurt', 'somon', 'nar', 'avokado',
  'muz', 'limon', 'ahududu', 'misir', 'patlican', 'ananas', 'kavun', 'karpuz', 'hashas'];

// Body anchors inside the silhouette [X, Y, scale] in viewBox units, head to feet.
const BODY = [
  [205, 70, 0.62], [212, 148, 0.58], [242, 182, 0.56], [190, 178, 0.56], [218, 218, 0.62], [186, 232, 0.56],
  [252, 252, 0.66], [292, 280, 0.72], [214, 270, 0.62], [300, 318, 0.72], [258, 322, 0.74], [186, 302, 0.6],
  [226, 350, 0.64], [190, 362, 0.56], [214, 402, 0.56], [196, 442, 0.52], [224, 452, 0.5], [208, 480, 0.44],
];

const pct = (X, Y) => ({ x: +(X / 4).toFixed(2), y: +(Y / 5).toFixed(2) });

export const MORPH_ITEMS = KEYS.map((key, i) => {
  // Plate: golden-angle spiral inside a 120-unit radius around the plate centre (200, 250).
  const rad = 120 * Math.sqrt((i + 0.5) / KEYS.length);
  const a = (i * 137.508 * Math.PI) / 180;
  const [bx, by, bs] = BODY[i];
  return {
    key,
    plate: { ...pct(200 + rad * Math.cos(a), 250 + rad * Math.sin(a)), r: ((i * 47) % 70) - 35, s: 0.9 + ((i * 13) % 5) * 0.05 },
    body: { ...pct(bx, by), r: 0, s: bs },
  };
});
