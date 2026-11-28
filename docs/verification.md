# Doğrulama — 2. Ulusal Gebelik ve Beslenme Kongresi sitesi

Tarih: 27 Kasım 2026 · Yerel sürüm (`npm run dev`, http://localhost:4321)

## Nasıl çalıştırılır

```bash
npm test                      # birim + build testleri (node:test)
npm run dev                   # dist/ oluşturur ve 4321'de sunar
node tests/e2e/check.mjs      # ayrı terminalde: uçtan uca kontrol (headless Chrome, bağımlılık yok)
```

`check.mjs` Chrome'u DevTools protokolüyle sürer; Node 22+ ve yüklü bir Chrome yeterlidir. Ekran görüntüleri `docs/screens/<dil>-<sayfa>-<genişlik>.jpg` olarak yazılır (`--no-shots` ile kapatılır).

## Sonuçlar

| Kontrol | Sonuç |
|---|---|
| `npm test` | 59/59 geçti |
| 8 sayfa × TR/EN × 360/768/1280 px: konsol hatası yok, yatay taşma yok, kırık görsel yok, tek `h1` | 48/48 geçti (e2e toplam 65/65) |
| Azaltılmış hareket (TR 1280, EN 360): tabak→silüet tam silüet, 40 haftalık yolculukta 10 konunun hepsi meyve boyutlarıyla görünür, Ankara görseli açık | geçti |
| Klavye: ilk Tab "İçeriğe geç" bağlantısı, görünür odak halkası | geçti |
| Klavye: başlık bağlantıları ve dil değiştirici sırayla ulaşılır, hepsinde görünür odak | geçti |
| Klavye: mobil menü Enter ile açılır, odak menüde kalır, Esc kapatır ve odak düğmeye döner | geçti |
| Klavye: iletişim formu sırası ad › e-posta › konu › mesaj › gönder; boş gönderimde özet ve ilk hatalı alana odak | geçti |
| Metin denetimi (`copy-lint`, design-taste-frontend) | 0 FAIL; tek WARN geri sayım rakamları (canlı sayaç, kasıtlı) |
| Tasarım kapısı (`consistency.mjs --quick`, ana sayfa 1440): gerçek bulgular düzeltildi — yeşil metin #2f6e28 (5.2–5.6:1), yolculukta pasif adımlar opaklık .66 (≈5:1), "Duyurulacak" tarihleri #4a7894 (4.8:1), metin bağlantıları 44 px dokunma alanı | düzeltildi |
| Tasarım kapısının yapısal bulguları (sabitlenen sahneler, kaydırmayla açılan bölümler, ekran yüksekliği kuralları, morph tabağının taşması, geri sayımın h1'den büyük olması, `#` kayıt bağlantıları) | kasıtlı: kullanıcının istediği referans kaydırma mantığı ve onaylı spec; değiştirilmedi |
| Son inceleme düzeltmeleri (e2e bölüm 4): 40 hafta ortasında sayfa yenilenince aynı adım; kongre başlayınca "Kongre başladı" ekranda görünür; azaltılmış harekette Hakkında bölümü sabitlenmez; 320 px'te hiçbir sayfa taşmaz ve metin kesilmez | 5/5 geçti (toplam e2e 67/67) |
| İlk izlenim revizyonları (`tests/revisions.test.mjs`): SSS yok; hiçbir sayfada "duyurulacak/açıklanacak" yok; menüde ev ikonu (ekran okuyucuya "Ana sayfa"); çok kelimeli menü etiketleri iki satır; iletişim haritası Google Haritalar, Kayık Sk. 1/A iğnesi; geri sayım hero'nun sağ altında, "Başkentte buluşuyoruz" hero'dan hemen sonra; EN sayfalardaki iç bağlantılar EN'de kalır | 7/7 geçti |
| Üst çubuk sığma ölçümü (TR/EN × 1200, 1240, 1280, 1366, 1440, 1600, 1920, 2560): menü aralığı artırıldıktan sonra taşma yok; 1200 altında burger menü | geçti |
| İkinci revizyon: İlk 1000 Gün sayfası ve bağlantıları kaldırıldı; büyütülen geri sayım kartı hero görseliyle çakışmıyor (1200–2560); Bildiriler sayfasında gönderim kuralları (11 madde), değerlendirme (4 madde) ve dijital poster teknik özellikleri; 375/768/1440 px tarayıcıda bakıldı | geçti |
| Hero videosu: Adobe Firefly klibi (4 sn, dikey 720×1280; karın, karnı tutan el, kâseye meyve bırakan el ve kâse görünecek şekilde 720×720 kare kırpıldı; başı ve sonu aynı poz, döngü temiz), H.264 sessiz, kapak karesi WebP; 1440 ve 375 px’te diskte oynuyor; azaltılmış harekette kapak karesinde kalıyor | geçti |
| Hero görseli kemer pencere: üstü yarım daire, ayağı yumuşak köşeli, klip penceresi 7:9 (70×90 cqw; 720×926 klip, avokadonun üstü görünecek şekilde kesildi), meyve rozetleri kemerin 8 cqw dışında aynı yolda (offset-path; desteklemeyen tarayıcıda sabit konum), kaydırınca yol boyunca kayıyor, geri sayım kartı görselin altında (1200/1440/1920 px; tablet ve mobil kullanıcı isteğiyle bakılmadı) | geçti |
| Tarayıcıda göz kontrolü (1280 ve 375): ana sayfa imza anları, iç sayfalar, form doğrulama, sayaç | yapıldı |

Kontrol sırasında bulunup düzeltilenler: eksik favicon (404), Bildiriler sayfasında e-posta düğmesinin 360 px'te taşması, iletişim sayfasında harita iframe'inin formdan önce klavye odağını yutması (harita DOM'da formun arkasına taşındı), tasarım kapısındaki kontrast ve dokunma alanı bulguları.

## Gerçek telefonda denenecekler

Headless Chrome şunları kanıtlamaz: iOS Safari'de `100svh` ve adres çubuğu davranışı, dokunmatik kaydırmada yapışkan sahnelerin akıcılığı, düşük güçlü cihazlarda kaydırma performansı. Yayından önce bir iPhone ve bir Android telefonda ana sayfa baştan sona kaydırılmalı.

## Yayın öncesi yapılacaklar

1. **Görseller ve video** — 10 meyve ve 8 besin görseli `media/food/` altında yerinde (arka planı kesilmiş, kare WebP). Hero videosu ve Ankara fotoğrafı bitti (Ankara: Pexels 13982992, orijinal frame). Kalanlar:
   - `muz`: önizleme dosyasından (348 px, gömülü dama deseni) üretildi; lisanslı tam sürümüyle değiştirilmeli.
   - `ananas`: gömülü dama desenli önizlemeden geldi; lisans/atıf kaynağı doğrulanmalı.
   - Kullanıcının verdiği görsellerin (hashas, ahududu, limon, avokado, muz, misir, patlican, ananas, kavun, karpuz, brokoli, havuc, ispanak, ceviz, somon, nar) lisansı kullanıcıya ait; `yumurta` ve `yogurt` Unsplash Lisansı (atıf `credit` alanında).
   - `ankaraSkyline` girdisi kullanılmıyor (hâlâ yer tutucu); kaldırılabilir.
2. **Mekân** — kesinleşince `content/*.json` içinde `city` ve `inner.genel.info` (Yer) alanlarına eklenecek. İletişim haritası şimdilik sekretarya adresini (Kayık Sk. 1/A, Çankaya / Ankara) gösteriyor (`src/pages/iletisim.mjs`).
3. **Kurullar** — `kurullar.html` dört bölüm (`#baskan`, `#duzenleme`, `#bilimsel`, `#danisma`) henüz isimsiz; isimler gelince doldurulacak.
4. **Kayıt bağlantısı** — `content/*.json` → `site.registerUrl` şu an `#` (tıklayınca "yakında" bildirimi). Kayıt sistemi hazır olunca adres yazılacak; tüm "Kayıt ol" düğmeleri kendiliğinden bağlanır.
5. **İletişim formu** — pasif: doğrular, sonra sekretarya e-postasını gösterir. Bir gönderim servisi seçilince `src/js/contact.mjs` içindeki submit işleyicisine bağlanacak.
6. **Kayıt ücretleri, konaklama, iptal koşulları, bildiri kuralları ve tarihler** — henüz yok; metinler `content/*.json` → `inner.kayit`, `inner.bildiriler`, `dates.items`. Ana sayfadaki "Önemli tarihler" bölümü en az iki tarih dolunca kendiliğinden görünür.
7. **Sponsorlar** — `content/sponsors.json` → `tiers` boş; logo ve isimler eklenince ana sayfadaki alan otomatik dolar.
8. **Alan adı** — PDF'teki web adresi `www.gebelikvebeslenme2027.com`; canlıya alırken `hreflang` bağlantıları ve paylaşım etiketleri bu adrese göre kontrol edilmeli.
