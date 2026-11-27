export function createT(dict, lang) {
  return (key) => {
    const v = key.split('.').reduce((o, k) => (o == null ? undefined : o[k]), dict);
    if (v === undefined || v === null) throw new Error(`Missing key ${lang}:${key}`);
    return v;
  };
}

export function flatKeys(obj, prefix = '') {
  return Object.entries(obj).flatMap(([k, v]) => {
    const p = prefix ? `${prefix}.${k}` : k;
    return v && typeof v === 'object' && !Array.isArray(v) ? flatKeys(v, p) : [p];
  });
}

export const esc = (s) =>
  String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
