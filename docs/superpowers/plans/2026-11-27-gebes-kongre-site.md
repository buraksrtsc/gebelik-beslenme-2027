# 2. Ulusal Gebelik ve Beslenme Kongresi Sitesi — Uygulama Planı

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Referans sitenin (cocukdishekimlerikongresi2027.org) yapısını ve scroll mantığını kendi kodumuzla yeniden kurup 2. Ulusal Gebelik ve Beslenme Kongresi için TR + EN, 9 sayfalık statik bir site üretmek.

**Architecture:** Bağımlılıksız Node derleme betiği (`build.mjs`) sayfa şablonlarını (`src/pages/*.mjs`, her biri `(t, ctx) => html` döndüren fonksiyon) `content/tr.json` ve `content/en.json` ile birleştirip `dist/` (TR) ve `dist/en/` (EN) altına yazar. Tarayıcı kodu ES modülleri: saf hesaplar `src/js/lib/*.mjs` içinde (Node ile test edilir), DOM'a bağlayan kısımlar `src/js/*.mjs` içinde. Tek CSS dosyası, token'lar `:root` üzerinde.

**Tech Stack:** HTML, CSS, vanilla JS (ES modules), Node ≥18 (`node:test`, `node:fs`, `node:http`), Montserrat (Google Fonts). Tarayıcı doğrulaması: Playwright / yerleşik tarayıcı.

**Spec:** `docs/superpowers/specs/2026-11-27-gebes-kongre-site-design.md`

## Global Constraints

- Hiçbir npm bağımlılığı yok; sadece Node yerleşik modülleri.
- Referansın kodu, görseli, videosu, logosu, metni kopyalanmaz; `ref/` analiz kopyası projeye girmez.
- Sağ tık / F12 / kısayol engelleme kodu yok.
- Kongre: "2. Ulusal Gebelik ve Beslenme Kongresi" · 3–4 Aralık 2027 · Ankara · mekân "Duyurulacak" / "To be announced".
- Geri sayım hedefi: `Date.UTC(2027, 11, 3, 6, 0, 0)` (3 Aralık 2027 09:00 TSİ).
- Sekretarya: Simple Event Turizm Organizasyon Ltd. Şti., Kayık Sk. 1/A Çankaya / Ankara, gebelikvebeslenme@simpleevent.com.tr.
- Sitede sponsorluk paketi/dosyası/IBAN geçmez; sadece sponsor isim/logo alanı.
- Belli olmayan bilgi uydurulmaz: kurullar, konuşmacılar, ücretler, bildiri tarihleri, mekân → "Duyurulacak".
- "Kayıt Ol" butonları tek bir ayardan (`content/*.json → site.registerUrl`, şimdilik `"#"` + `data-soon` mesajı) beslenir.
- İletişim formu doğrular ama göndermez.
- Her scroll efektinin `prefers-reduced-motion: reduce` karşılığı: son durum statik gösterilir, tüm içerik okunur.
- Masaüstü sabitleme (pin) eşiği: `min-width: 1024px`; altında kartlar akış içinde oynar.
- Sayfa kodundan önce şu beceriler yüklenir ve uygulanır: `design-dna`, `design-taste-frontend`, `frontend-design`, `scroll-craft`. Çakışmada düzen/scroll referanstan, görünüm DNA'dan, kalite tabanı `design-taste-frontend`'den.
- Görseller gelene kadar aynı oranda SVG yer tutucular; her görsel `content/media.json` içindeki bir anahtarla çağrılır, gerçek dosya gelince sadece bu dosya değişir.

## Review Focus

1. **Taşan metin:** 360 px genişlikte uzun Türkçe sözcükler ("GEBELİK", "Hiperemezis gravidarum") ve daha uzun İngilizce başlıklar yatay kaydırma yaratmamalı → Task 8'de her sayfa 360/768/1280 px'te `scrollWidth <= innerWidth` kontrolü.
2. **Reduced motion'da kayıp içerik:** sabitlenen iki imza anında hareket kapalıyken 10 konunun ve tam silüetin görünmesi beklenir → Task 4 ve 5'te reduced-motion tarayıcı kontrolü.
3. **Ortadan girilen sahne:** çapa bağlantısı ya da sayfa yenileme ile 40 hafta bölümünün ortasına inildiğinde doğru hafta/konu gösterilmeli (durum artımlı değil, konumdan hesaplanır) → Task 5 `stageAt` testleri + tarayıcı kontrolü.
4. **Eksik çeviri:** EN'de bir anahtar eksikse sayfada "undefined" çıkmamalı; derleme hata vererek durmalı → Task 1 testi.
5. **Kongre tarihi geçince geri sayım:** negatif sayı yerine sıfırlar ve "Kongre başladı" metni → Task 3 testi.

---

### Task 1: Derleme hattı, içerik dosyaları ve yerel sunucu

**Files:**
- Create: `package.json`, `build.mjs`, `serve.mjs`, `.gitignore`, `.claude/launch.json`
- Create: `src/i18n.mjs`, `src/layout.mjs`, `src/pages/index.mjs` (geçici iskelet), `content/tr.json`, `content/en.json`, `content/media.json`
- Test: `tests/build.test.mjs`, `tests/i18n.test.mjs`

**Interfaces:**
- Produces:
  - `PAGES` (in `build.mjs`): `[{ id: 'index'|'davet'|'kurullar'|'program'|'genel-bilgiler'|'kayit-konaklama'|'bildiriler'|'iletisim'|'ilk-1000-gun', file: '<id>.html' (index → 'index.html') }]`
  - `createT(dict: object, lang: 'tr'|'en') -> t(key: string) -> string` — nokta yollu anahtar (`'hero.title'`); anahtar yoksa `Error("Missing key <lang>:<key>")` fırlatır.
  - `layout({ t, lang, pageId, title, body, ctx }) -> string` — `<html lang>`, `<head>` (title, description, `hreflang` tr/en/x-default, Montserrat, `styles.css`), header, `<main id="main">`, footer, `<script type="module" src="<prefix>js/site.mjs">`.
  - `ctx = { lang, prefix ('' | '../'), altHref (diğer dildeki aynı sayfa), media(key) -> {src, w, h, alt} }`
  - `build({ outDir = 'dist' }) -> Promise<void>`; `src/styles.css`, `src/js/**`, `media/**` olduğu gibi `dist/` altına kopyalanır.
  - npm scripts: `build`, `test` (`node --test tests/`), `serve` (`node serve.mjs`, port 4321, `dist/` sunar).

- [ ] **Step 1: Write the failing tests**
  - `i18n.test.mjs`: `createT({a:{b:'x'}},'tr')('a.b') === 'x'`; `'a.c'` → `/Missing key tr:a.c/` fırlatır; `tr.json` ve `en.json` anahtar kümeleri birebir aynı (düzleştirilmiş yollar karşılaştırılır).
  - `build.test.mjs`: `build({outDir: tmp})` sonrası her `PAGES` öğesi için `tmp/<file>` ve `tmp/en/<file>` var; `index.html` içinde `<html lang="tr"`, `en/index.html` içinde `<html lang="en"`; her sayfada `hreflang="tr"` ve `hreflang="en"` var; tüm göreli `href`/`src` değerleri (`#`, `http`, `mailto:` hariç) `tmp` içinde var olan dosyaya çözülüyor; hiçbir çıktıda `undefined` metni yok.
- [ ] **Step 2: Run** `npm test` → FAIL (modüller yok).
- [ ] **Step 3: Implement** `src/i18n.mjs`, `src/layout.mjs`, `build.mjs`, iskelet sayfalar (her `PAGES` öğesi için başlık + `t('pages.<id>.title')` yazan geçici şablon), `content/*.json` (site, nav, footer, sekretarya anahtarları), `serve.mjs` (`node:http`, MIME tablosu, `/` → `index.html`), `.claude/launch.json` (`npm run build && npm run serve`, port 4321).
- [ ] **Step 4: Run** `npm test` → PASS; `npm run build && npm run serve` → `http://localhost:4321/` ve `/en/` açılır.
- [ ] **Step 5: Commit** — `git init` (ilk görevde), `git add -A && git commit -m "feat: build pipeline, i18n and local server"`

### Task 2: Tasarım DNA'sı, logo, token'lar ve site iskeleti (header, menü, ilerleme, reveal, footer)

**Files:**
- Create: `docs/design-dna.json`, `media/logo.webp` (+ `media/logo@2x.webp`), `media/placeholders/*.svg`
- Create: `src/styles.css`, `src/js/site.mjs`, `src/js/header.mjs`, `src/js/menu.mjs`, `src/js/reveal.mjs`, `src/js/footer-lines.mjs`, `src/js/lib/progress.mjs`, `src/icons.mjs` (SVG sprite: beslenme ikonları, menü, ok, dil)
- Modify: `src/layout.mjs` (gerçek header/footer)
- Test: `tests/progress.test.mjs`

**Interfaces:**
- Produces:
  - `clamp01(x: number) -> number`
  - `sectionProgress(top: number, height: number, vh: number, start = 1, end = 0) -> number` — öğenin üstü `vh*start`'tayken 0, altı `vh*end`'e geldiğinde 1, `clamp01` ile sınırlı.
  - `pageProgress(scrollY, scrollHeight, vh) -> number`
  - `onScroll(fn)` (in `site.mjs`): tek `requestAnimationFrame` kuyruğu; tüm scroll efektleri buna kaydolur; `resize`'da da çağrılır.
  - `REDUCED: boolean` (in `site.mjs`)
  - HTML sözleşmesi: `[data-rv]` belirme, `[data-stagger]` çocuklara 80 ms gecikme; `#header.scrolled` (scrollY > 8); `#progress` `scaleX`; `html.menu-open`.

- [ ] **Step 1: Skills** — `design-dna` (girdi: PDF kapağı `pdf-p1.png` + referans ekran görüntüleri; çıktı `docs/design-dna.json`), ardından `design-taste-frontend`, `frontend-design`, `scroll-craft`'ı yükle; kararları `design-dna.json`'a işle.
- [ ] **Step 2: Logo** — sponsorluk PDF'i 1. sayfa sol üst logoyu PDFKit ile yüksek çözünürlükte kırp, beyaz zemini şeffaf yap, `media/logo.webp` olarak kaydet.
- [ ] **Step 3: Write the failing test** `progress.test.mjs`: `clamp01(-1)===0`, `clamp01(2)===1`; `sectionProgress(800, 400, 800)===0`; `sectionProgress(-400, 400, 800)===1`; `pageProgress(500, 1500, 500)===0.5`; `pageProgress(0, 500, 500)===0` (sıfıra bölme yok).
- [ ] **Step 4: Run** → FAIL. **Step 5: Implement** lib + modüller + CSS token'ları (açık tema; `body` arka planı açık), header/menü/footer şablonu, footer çizgisi (`stroke-dashoffset`, `sectionProgress` ile).
- [ ] **Step 6: Run** `npm test` → PASS. **Step 7: Browser** — 1280 ve 375 px'te header küçülme, menü aç/kapa (Esc, odak dönüşü), ilerleme çubuğu, dil değiştirici aynı sayfanın EN karşılığına gidiyor.
- [ ] **Step 8: Commit** `feat: design tokens, logo and site chrome`

### Task 3: Hero ve geri sayım

**Files:**
- Create: `src/pages/index.mjs` (hero + geri sayım bölümleri), `src/js/countdown.mjs`, `src/js/hero-video.mjs`, `src/js/lib/countdown.mjs`
- Test: `tests/countdown.test.mjs`

**Interfaces:**
- Produces: `TARGET = Date.UTC(2027, 11, 3, 6, 0, 0)`; `timeLeft(target: number, now: number) -> { d, h, m, s, done: boolean }`; `pad2(n) -> string`.

- [ ] **Step 1: Write the failing test**: `timeLeft(TARGET, TARGET - 90061000)` → `{d:1,h:1,m:1,s:1,done:false}`; `timeLeft(TARGET, TARGET + 5000)` → `{d:0,h:0,m:0,s:0,done:true}`; `pad2(5)==='05'`.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement** lib; DOM: 60 çentikli SVG halka (her saniye kalan saniye kadar çentik yanar), `aria-live` ekran okuyucu metni ("Kongreye X gün Y saat kaldı."), `done` olunca `t('countdown.started')`. Hero: sol başlık bloğu, tarih + "Ankara", Kayıt Ol (`data-soon`) ve Programı Gör; sağda dairesel maske içinde `media('heroVideo')` (yer tutucu poster) + ikon halkası; altta Ankara silüeti şeridi. Video: 1,4 sn sonra oynar, bitince 15 sn bekler, görünür değilse durur; reduced motion'da sadece poster.
- [ ] **Step 4: Run** → PASS. **Step 5: Browser** 1280/768/375 px + reduced motion. **Step 6: Commit** `feat: hero and countdown`

### Task 4: İmza anı 1 — "Tabaktan hayata" (besinler gebe silüetine toplanır)

**Files:**
- Create: `src/js/plate-morph.mjs`, `src/js/lib/morph.mjs`, `src/data/morph-layout.mjs`
- Modify: `src/pages/index.mjs` (kongre tanıtım bölümü + sabitlenen kart), `src/styles.css`
- Test: `tests/morph.test.mjs`

**Interfaces:**
- Produces:
  - `MORPH_ITEMS` (in `morph-layout.mjs`): 18 öğe `{ key (media.json anahtarı), plate: {x, y, r, s}, body: {x, y, r, s} }` — x/y kart genişliğine göre yüzde, r derece, s ölçek. `plate` konumları tabak dairesi içinde dağınık; `body` konumları silüet yolunun içinde.
  - `SILHOUETTE_PATH`: gebe silüetinin SVG `d` değeri (viewBox `0 0 400 500`).
  - `easeInOutCubic(t) -> number`; `itemPose(item, t, index, count) -> {x, y, r, s}` — her öğe kendi gecikmesiyle (`index/count * 0.35`) hareket eder, `t=0` → `plate`, `t=1` → `body`.
- Consumes: `sectionProgress`, `onScroll`, `REDUCED` (Task 2).

- [ ] **Step 1: Write the failing test**: `itemPose(item,0,0,18)` `plate`'e eşit; `itemPose(item,1,17,18)` `body`'ye eşit; `t=0.5`'te her öğenin x'i iki uç arasında; `easeInOutCubic(0)===0`, `(1)===1`, `(0.5)===0.5`; `MORPH_ITEMS.length===18` ve her `key` `content/media.json` içinde var.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement**: sol metin ("Annenin tabağı, bebeğin ilk sofrası." + hedef kitle etiketleri), sağ kart; ≥1024 px'te kart `position: sticky` bir kap (`.morph-pin`, yükseklik 250vh) içinde, ilerleme kap üzerinden; <1024 px'te ilerleme kartın ekrandan geçişinden (`sectionProgress(top, height, vh, 0.85, 0.15)`). Öğeler `transform` ile (layout tetiklemeden), silüet çizgisi `stroke-dashoffset` ile `t>0.6`'dan sonra çizilir, köşe halkası ilerlemeyi gösterir. Reduced motion: `t=1` sabit.
- [ ] **Step 4: Run** → PASS. **Step 5: Browser**: 1280 px'te kaydırma boyunca 0/0.5/1 ekran görüntüleri; 375 px; reduced motion'da tam silüet görünür; Chrome performans panelinde kaydırmada uzun kare yok. **Step 6: Commit** `feat: plate-to-silhouette scroll moment`

### Task 5: İmza anı 2 — "40 haftalık yolculuk"

**Files:**
- Create: `src/js/journey.mjs`, `src/js/lib/journey.mjs`
- Modify: `content/tr.json`, `content/en.json` (`topics` dizisi), `src/pages/index.mjs`, `src/styles.css`
- Test: `tests/journey.test.mjs`

**Interfaces:**
- Produces:
  - `STAGES` (in `lib/journey.mjs`): `[{week:4,fruit:'hashas'}, {8,'ahududu'}, {12,'limon'}, {16,'avokado'}, {20,'muz'}, {24,'misir'}, {28,'patlican'}, {32,'ananas'}, {36,'kavun'}, {40,'karpuz'}]`
  - `stageAt(p: number) -> { index: 0..9, week: 4..40, trimester: 1|2|3 }` — `index = min(9, floor(p*10))`, `week = round(4 + 36*p)`, trimester: hafta ≤13 → 1, ≤27 → 2, aksi 3.
  - `topics` içerik dizisi (10 öğe, sırası STAGES ile aynı): `{ title, text, icon }` — başlıklar spec §8 tablosundan: Mikro besinler ve takviyeler, Hiperemezis gravidarum, Gebelikte kilo yönetimi, Vejetaryen ve vegan gebelik, Gıda güvenliği, Gestasyonel diyabet, Preeklampsi, Fetal programlama, Emzirme ve laktasyon, Doğum sonrası beslenme.
- Consumes: `sectionProgress`, `onScroll`, `REDUCED`.

- [ ] **Step 1: Write the failing test**: `stageAt(0)` → `{index:0,week:4,trimester:1}`; `stageAt(1)` → `{index:9,week:40,trimester:3}`; `stageAt(0.5)` → `{index:5,week:22,trimester:2}`; `stageAt(-1)` ve `stageAt(2)` sınırlarda kalır; `STAGES.length === topics.length === 10` (TR ve EN).
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement**: `.journey` bölümü, her konu bir `.step` (akışta, okunabilir), ortada sticky sahne: hafta sayacı, meyve görseli (bir önceki küçülüp solar, yenisi büyür — `scale` + `opacity`), trimester çubuğu (3 parça), etkin konu adı. Mobilde sahne üstte küçük sticky şerit. Durum her karede konumdan hesaplanır (`stageAt`), artımlı değil. Reduced motion: sahne gizlenir, 10 konu meyve küçük görselleriyle liste olarak görünür.
- [ ] **Step 4: Run** → PASS. **Step 5: Browser**: `#yolculuk` çapasıyla ortaya inip yenile → doğru hafta; 1280/768/375 px; reduced motion. **Step 6: Commit** `feat: 40-week journey scroll moment`

### Task 6: Anasayfanın kalan bölümleri

**Files:**
- Modify: `src/pages/index.mjs`, `content/*.json`, `src/styles.css`
- Create: `src/js/city.mjs`, `src/js/lib/city.mjs`, `content/sponsors.json`
- Test: `tests/city.test.mjs`, `tests/build.test.mjs` (genişlet)

**Interfaces:**
- Produces: `clipRadius(p) -> number` (`18 + 72*clamp01(p)`, yüzde); `parallaxY(centerOffset: number) -> number` (`-6 * centerOffset`, yüzde). `sponsors.json`: `{ "tiers": [{ "name": {tr,en}, "items": [{ "name", "logo", "url" }] }] }` — şimdilik boş `tiers`.

- [ ] **Step 1: Write the failing tests**: `clipRadius(0)===18`, `clipRadius(1)===90`, `clipRadius(5)===90`; build testi: `sponsors.json` boşken anasayfada `t('sponsors.soon')` metni var; bir sahte sponsor eklenince (`build` seçeneğiyle) logo `<img alt="<name>">` ile çıkıyor.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement** sırayla: Ana konular ızgarası (10 kart, ikon + kısa metin), Konuşmacılar ve Kurullar ("Duyurulacak" kartları, kurul başlıkları → `kurullar.html#…`), Önemli tarihler (kongre tarihi kesin; bildiri/erken kayıt "Duyurulacak"), Sponsorlar, Kongre yeri ("Ankara · Mekân duyurulacak"), Ankara (daire maskeli görsel, `--r` = `clipRadius`, paralaks), footer.
- [ ] **Step 4: Run** → PASS. **Step 5: Browser** tam sayfa 1280/375 + reduced motion. **Step 6: Commit** `feat: remaining homepage sections and sponsors`

### Task 7: İç sayfalar (TR + EN)

**Files:**
- Create: `src/pages/{davet,kurullar,program,genel-bilgiler,kayit-konaklama,bildiriler,iletisim,ilk-1000-gun}.mjs`, `src/partials/page-hero.mjs`, `src/js/contact-form.mjs`, `src/js/lib/validate.mjs`
- Modify: `content/*.json`
- Test: `tests/validate.test.mjs`, `tests/build.test.mjs` (genişlet)

**Interfaces:**
- Produces: `pageHero({ t, eyebrow, title, lead })` — referanstaki `ph-` başlık bloğu (küçük kadran yerine küçük 40 hafta halkası). `validateField({ value, type, required }, lang) -> '' | hata metni` (TR: "Bu alan zorunlu." / "Geçerli bir e-posta adresi girin (örnek: ad@alan.com)."; EN karşılıkları).
- Consumes: `layout`, `createT`, `media()`, `topics`.

- [ ] **Step 1: Write the failing tests**: `validateField({value:'',required:true},'tr')==='Bu alan zorunlu.'`; `validateField({value:'a@b',type:'email'},'tr')` e-posta hatası; geçerli e-posta → `''`; build: `davet.html` PDF'deki "Değerli Sağlık Profesyonelleri" ile başlıyor, `en/davet.html` "Dear Healthcare Professionals" ile; `kayit-konaklama.html` içinde `TR85` geçmiyor; `iletisim.html` içinde `gebelikvebeslenme@simpleevent.com.tr` var.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement** sayfalar: Davet (PDF s.2 metni + imza), Kurullar (4 başlık, "Duyurulacak"), Program (10 konu ekseni + "Ayrıntılı program duyurulacak"), Genel Bilgiler (künye: dil, yaka kartı, katılım belgesi, stand alanı; Ankara; SSS taslağı), Kayıt ve Konaklama (ücret/konaklama/iptal "Duyurulacak", Kayıt Ol), Bildiriler ("Duyurulacak"), İletişim (sekretarya kartı, e-posta kopyala butonu, pasif form: gönderimde "Form henüz aktif değil…" notu, Ankara haritası iframe'i), İlk 1000 Gün (neden 1000 gün, üç dönem: gebelik / emzirme / erken çocukluk, sayaç 0→1000, 10 konu). Tüm metinler TR yazılır, EN'e çevrilir.
- [ ] **Step 4: Run** → PASS. **Step 5: Browser** her sayfa TR/EN 1280/375. **Step 6: Commit** `feat: inner pages in TR and EN`

### Task 8: Uçtan uca doğrulama

**Files:**
- Create: `tests/e2e/check.mjs` (Playwright, `webapp-testing` becerisiyle), `docs/verification.md`

- [ ] **Step 1:** Her sayfa × {tr, en} × {360, 768, 1280} px: konsol hatası yok, `document.documentElement.scrollWidth <= innerWidth`, kırık görsel yok; ekran görüntüleri `docs/screens/`.
- [ ] **Step 2:** Reduced motion (`emulateMedia({reducedMotion:'reduce'})`): iki imza anında tüm konular ve tam silüet görünür.
- [ ] **Step 3:** Klavye: menü, dil değiştirici, form tab sırası, Esc; odak görünür.
- [ ] **Step 4:** `design-taste-frontend` bitiş kapısını çalıştır; bulguları düzelt.
- [ ] **Step 5:** `docs/verification.md`'ye sonuçları ve yayın öncesi yapılacakları (gerçek görseller, mekân, kurullar, kayıt bağlantısı, form) yaz. **Commit** `test: end-to-end verification`

## Medya geldiğinde

`media/` altına dosyayı koy, `content/media.json`'daki anahtarın `src`/`w`/`h` değerini güncelle, `npm run build`. Anahtarlar: `heroVideo`, `heroPoster`, `aboutPhoto`, `ankara`, `ankaraSkyline`, meyveler (`hashas`, `ahududu`, `limon`, `avokado`, `muz`, `misir`, `patlican`, `ananas`, `kavun`, `karpuz`), ek besinler (`brokoli`, `havuc`, `ispanak`, `ceviz`, `yumurta`, `yogurt`, `somon`, `nar`).
