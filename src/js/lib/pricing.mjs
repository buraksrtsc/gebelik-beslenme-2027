// Registration total from content/registration.json. The server recomputes this;
// the browser figure is only what the visitor sees while filling the form.
const DAY = 86400000;
const utc = (iso) => Date.UTC(+iso.slice(0, 4), +iso.slice(5, 7) - 1, +iso.slice(8, 10));

export const periodFor = (cfg, todayIso) => (todayIso <= cfg.dates.earlyDeadline ? 'early' : 'normal');

export function nightsBetween(inIso, outIso) {
  if (!inIso || !outIso) return 0;
  return Math.max(0, Math.round((utc(outIso) - utc(inIso)) / DAY));
}

const TRANSFER_LEGS = { arrival: 1, departure: 1, both: 2 };

export function computePrice(cfg, sel = {}, todayIso = new Date().toISOString().slice(0, 10)) {
  const period = periodFor(cfg, todayIso);
  const items = [];
  const cat = cfg.categories.find((c) => c.id === sel.category);
  if (cat) items.push({ key: 'registration', id: cat.id, amount: cat[period] });

  const s = sel.stay;
  if (s?.want) {
    const hotel = cfg.hotels.find((h) => h.id === s.hotel);
    const nights = nightsBetween(s.checkIn, s.checkOut);
    // The double rate is per person; a companion sharing the room is paid for by the registrant.
    const people = s.room === 'double' && s.roommateType === 'companion' ? 2 : 1;
    if (hotel && hotel[s.room] && nights > 0) items.push({ key: 'stay', id: hotel.id, nights, people, amount: hotel[s.room] * nights * people });
  }

  const x = sel.extras ?? {};
  const ex = cfg.extras;
  const legs = TRANSFER_LEGS[x.transfer] ?? 0;
  if (legs) items.push({ key: 'transfer', legs, amount: ex.transfer.price * legs });
  for (const id of x.courses ?? []) {
    const c = ex.courses.find((k) => k.id === id);
    if (c) items.push({ key: 'course', id, amount: c.price });
  }
  if (x.gala) {
    const guests = Math.min(Math.max(0, Number(x.guests) || 0), ex.gala.maxGuests);
    items.push({ key: 'gala', guests, amount: ex.gala.price + guests * ex.gala.guestPrice });
  }
  return { period, items, total: items.reduce((a, i) => a + i.amount, 0) };
}
