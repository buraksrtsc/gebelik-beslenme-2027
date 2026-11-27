# 2. Ulusal Gebelik ve Beslenme Kongresi — Web Sitesi Tasarım Dokümanı

Tarih: 27 Kasım 2026 · Durum: Onay bekliyor

## 1. Amaç ve neden

2. Ulusal Gebelik ve Beslenme Kongresi'nin (3–4 Aralık 2027, Ankara) tanıtım sitesi. Sayfa yapısını ve scroll mantığını referans siteden (cocukdishekimlerikongresi2027.org) birebir alıyoruz; içerik, görseller ve konsept bu kongreye özgü olacak. Kullanıcının en çok beğendiği şey referanstaki scroll deneyimi; bu yüzden scroll anları sitenin omurgası.

Şimdilik yerelde çalışılacak. Canlıya alma, İngilizce, mobil ve tablet testleri yayın öncesinde yapılacak.

## 2. Hedefler / hedef dışı / başarısızlık sayılacaklar

**Hedefler**
- Referansın 9 sayfalık yapısı, bölüm sırası, header/menü davranışı ve scroll efektleri bu kongreye uyarlanmış şekilde
- Türkçe ve İngilizce (`/` ve `/en/`), tek kaynaktan üretilen sayfalar
- Masaüstü, tablet, mobil ve "azaltılmış hareket" (reduced motion) durumlarında düzgün çalışan scroll anları
- Henüz belli olmayan her bilgi için düzgün görünen "Duyurulacak" durumları

**Hedef dışı (şimdilik)**
- Kayıt sistemi ("Kayıt Ol" butonu ileride ayrı yapılacak sisteme bağlanacak, şimdilik bağlantı yeri hazır)
- Çalışan iletişim formu (pasif; doğrulama çalışır, gönderim yapmaz)
- Sponsorluk paketleri / sponsorluk dosyası (sitede bahsedilmeyecek)
- Hosting, alan adı, yayına alma

**Başarısızlık sayılacaklar**
- Referansın kodunu, fotoğraflarını, videolarını, logosunu veya metinlerini kopyalamak (başka bir firmanın işi; mantığı kendi kodumuzla yeniden kuruyoruz)
- Mobilde takılan, kasan scroll anları
- Belli olmayan bilgiyi uydurmak (tarih, yer, isim, ücret)

## 3. Sabit bilgiler

- Kongre: 2. Ulusal Gebelik ve Beslenme Kongresi
- Tarih: 3–4 Aralık 2027 · Yer: Ankara (kongre mekânı "duyurulacak")
- Dil: Türkçe · Web: www.gebelikvebeslenme2027.com
- Düzenleyen: Gebelik ve Beslenme Derneği
- Sekretarya: Simple Event Turizm Organizasyon Ltd. Şti., Kayık Sk. 1/A Çankaya / Ankara, gebelikvebeslenme@simpleevent.com.tr
- Geri sayım hedefi: 3 Aralık 2027 09:00 (Türkiye saati, UTC+3) — *benim kararım, açılış saati belli olunca güncellenir*
- Davet mektubu: sponsorluk dosyasındaki metin (s. 2) kullanılacak, İngilizceye çevrilecek

## 4. Konsept: "İlk 1000 Gün"

Referanstaki "360° Pedodonti — Eksiksiz Bilgi, Bütüncül Klinik" konseptinin karşılığı.

- Ana mesaj: **İlk 1000 Gün** — gebeliğin 40 haftası ve sonrası, ömür boyu sağlığın temelini atar
- Slogan (öneri, benim kararım): *"Sağlıklı bir ömür, ilk 1000 günde başlar."* / EN: *"A healthy life begins in the first 1000 days."*
- Header sağındaki özel buton ("360° Pedodonti" karşılığı): **"İlk 1000 Gün"** → konsept sayfası
- Sayaç animasyonu (referansta 0→360): 0→1000

## 5. Kimlik

- Logo: sponsorluk dosyası kapağının sol üstündeki Gebelik ve Beslenme Derneği logosu (PDF'den kırpılacak, kalıcı logo gelince değiştirilecek)
- Renkler (PDF kapağından): lacivert (başlıklar), kraliyet mavisi (vurgu), mint/teal geçişi (yüzeyler, dalgalar), logodaki mercan/pembe (ikincil vurgu, referanstaki turuncunun karşılığı), yeşil (yaprak/beslenme detayları). Kesin tonlar `design-dna` aşamasında token olarak çıkarılacak.
- Yazı tipi: referanstaki gibi Montserrat (Google Fonts) — *benim kararım, birebir uyum için*

## 6. Teknik yaklaşım (onaylandı)

- Düz HTML + tek CSS + tek vanilla JS, framework yok (referansla aynı)
- Bağımlılıksız küçük bir Node derleme betiği (`build.mjs`): sayfa şablonları + `content/tr.json`, `content/en.json` → `dist/` altında TR (`/`) ve EN (`/en/`) sayfaları
- Header'da TR/EN dil değiştirici, aynı sayfanın diğer dildeki karşılığına gider; `hreflang` etiketleri
- Yerel önizleme: `node build.mjs` + basit statik sunucu (`.claude/launch.json` ile tarayıcı panelinde)
- Görseller: webp, gerekirse iki boyut (srcset); video: mp4 + webm + poster
- Referanstaki sağ tık / F12 engelleme kodu **alınmayacak**

### Klasör yapısı (öneri)
```
gebes kongre/
  build.mjs
  content/   tr.json, en.json
  src/       layout + sayfa şablonları, styles.css, site.js
  media/     görseller (kaynak)
  dist/      üretilen site (yerelde bundan sunulur)
  docs/
```

## 7. Sayfalar

| Referans | Bizim sayfa | İçerik durumu |
|---|---|---|
| index | Anasayfa | Aşağıda ayrıntılı |
| davet | Davet | PDF'deki davet metni |
| kurullar | Kurullar | "Duyurulacak" (bölüm başlıkları hazır: Kongre Başkanı, Düzenleme Kurulu, Bilimsel Kurul, Danışma Kurulu) |
| program | Bilimsel Program | 10 ana konu + "Ayrıntılı program duyurulacak"; arama altyapısı program gelince açılır |
| genel-bilgiler | Genel Bilgiler | Kongre künyesi (PDF s. 3: dil, yaka kartı, katılım belgesi), Ankara, SSS (benim taslağım) |
| kayit-konaklama | Kayıt ve Konaklama | Ücretler, konaklama, iptal koşulları "duyurulacak"; IBAN gösterilmeyecek (PDF'deki IBAN sponsorluk içindir — *benim kararım*) |
| bildiriler | Bildiriler | Kurallar ve tarihler "duyurulacak" |
| iletisim | İletişim | Simple Event bilgileri, pasif form, Ankara haritası (mekân belli olunca güncellenir) |
| 360-pedodonti | İlk 1000 Gün | Konsept sayfası: neden 1000 gün, üç dönem (gebelik / emzirme / erken çocukluk), 10 konu |
| — | Sponsorlar (anasayfa bölümü + footer şeridi) | Sponsor yokken "Sponsorlarımız yakında" durumu; logolar/isimler veriden okunur |

Referanstaki "Kurs ve Masterclass" bölümü ve 3D dönen kart lightbox'ı: kurs bilgisi olmadığı için **şimdilik yer almayacak**; altyapı ileride kurs/atölye eklenirse kullanılmak üzere hazır tutulacak — *benim kararım*.

## 8. Anasayfa akışı ve scroll anları

Bölüm sırası referansla aynı; her bölümün karşılığı:

1. **Header** — logo, menü, TR/EN, "İlk 1000 Gün" butonu. Kaydırınca küçülür; üstte okuma ilerleme çubuğu. Mobilde tam ekran menü, maddeler sırayla gelir.
2. **Hero** — sol: "2. Ulusal / Gebelik ve Beslenme / Kongresi", "İlk 1000 Gün" alt başlığı, tarih + "Ankara", "Kayıt Ol" ve "Programı Gör" butonları. Sağ: dairesel maske içinde döngülü video, çevresinde beslenme ikonları olan halka (referanstaki gibi). Alt: Ankara silüeti.
3. **Geri sayım** — dakika halkalı SVG sayaç (gün/saat/dakika/saniye), yanında tarih + Kayıt Ol.
4. **Kongre tanıtımı + İMZA ANI ("Tabaktan hayata")** — sol: güçlü cümle ("Annenin tabağı, bebeğin ilk sofrası." — öneri) + kısa metin + hedef kitle etiketleri (kadın doğum uzmanları, diyetisyenler, ebeler, hemşireler, pediatristler, akademisyenler). Sağ: sabitlenen kart. Kaydırdıkça 15–18 besin fotoğrafı tabakta dağınık halden kalkıp gebe silüetinin içini doldurur, silüet çizgisi kendini çizer, kartın köşesindeki halka ilerlemeyi gösterir. Masaüstünde kart sabit (pinned), mobilde kart ekrandan geçerken oynar (referanstaki ≥1024 / <1024 ayrımı). Kod: konumlar JS ile hesaplanan `transform`'larla, canvas/video yok.
5. **İMZA ANI 2 ("40 haftalık yolculuk" — referanstaki kadranın yerine)** — ortada sabit sahne. Kaydırdıkça hafta sayacı 4→40 ilerler, meyve bir sonrakine dönüşerek büyür, yanda o aşamanın konusu açılır; üstte üç trimesterlik ilerleme çubuğu. Mobilde sahne üstte küçük, konular altından akar.

   | Hafta | Meyve (boy) | Konu |
   |---|---|---|
   | 4 | haşhaş tohumu | Mikro besinler ve takviyeler |
   | 8 | ahududu | Hiperemezis gravidarum |
   | 12 | limon | Gebelikte kilo yönetimi |
   | 16 | avokado | Vejetaryen ve vegan gebelik |
   | 20 | muz | Gıda güvenliği |
   | 24 | mısır koçanı | Gestasyonel diyabet |
   | 28 | patlıcan | Preeklampsi |
   | 32 | ananas | Fetal programlama |
   | 36 | kavun | Emzirme ve laktasyon |
   | 40 | karpuz | Doğum sonrası beslenme |

   *Hafta–konu eşleşmesi benim önerim; bilimsel kurul değiştirebilir.*
6. **Ana konular ızgarası** — 10 konu kartı, ikon + kısa açıklama (referanstaki "on yönü").
7. **Konuşmacılar ve kurullar** — "Duyurulacak" durumu, kurul başlıkları.
8. **Önemli tarihler / Kayıt** — "Yerinizi şimdiden planlayın"; kongre tarihi kesin, diğerleri "duyurulacak".
9. **Sponsorlar** — logo ızgarası (boşken "yakında").
10. **Kongre yeri** — "Ankara · Mekân duyurulacak".
11. **Ankara** — daire şeklinde açılan şehir görseli + hafif paralaks, "Başkentte buluşuyoruz".
12. **Footer** — kaydırdıkça kendini çizen mavi ve mercan çizgiler, menü, sekretarya bilgileri.

Ortak davranışlar: bölümler ekrana girerken sırayla belirir (stagger); tüm efektlerin reduced-motion karşılığı vardır (son hali statik gösterilir).

## 9. Uygulama sırasında zorunlu beceriler

Kullanıcının genel talimatı gereği, sayfa kodundan önce: `design-dna` (PDF kapağı + referanstan DNA çıkarma), `design-taste-frontend`, `frontend-design`, `scroll-craft`; bitince gerçek tarayıcıda masaüstü, mobil ve reduced-motion doğrulaması. Çakışmada: düzen ve scroll mantığı referanstan (kullanıcının "birebir" isteği), görünüm detayları design DNA'dan, kalite tabanı `design-taste-frontend`'den.

## 10. Medya ihtiyacı

Lisanslı stok, kullanıcı sağlayacak. Liste ve tarifler ayrıca verildi; gelene kadar aynı oranlarda yer tutucular kullanılır, gelince dosya adıyla değiştirilir.

## 11. Yaklaşımlar (değerlendirilen)

- **Konular:** (A) Meyve boyu yolculuğu — **seçildi**; (B) Sağlıklı tabak — referans kadranına fazla benziyordu; (C) Yatay 40 hafta şeridi — daha az özgün.
- **İmza anı:** Kodla çizim (stok besin fotoğrafları silüete toplanır) — **seçildi**; video kare dizisi — bu dönüşümün stok videosu bulunamaz, sayfa ağırlaşır.
- **Altyapı:** Düz HTML + Node derleme betiği — **seçildi**; elle 18 sayfa — çeviri bakımı zor; framework (Astro/Next) — referansla uyumsuz ve gereksiz.

## 12. Uygulayıcıya kalanlar

- Kesin renk tokenları, aralıklar, ikon seti (beslenme ikonları SVG olarak çizilecek)
- SSS ve konsept sayfası metinleri (taslak benden, kullanıcı onaylar)
- İngilizce çeviriler
- Yer tutucu görsellerin üretimi
