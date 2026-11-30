# Proje kuralları

## Taban (baseline)
- Sitenin onaylı son hâli `main` dalıdır. Her yeni değişiklik `main`'in en son commit'inden başlar.
- Eski `claude/*` dallarındaki işler kendiliğinden geçerli değildir; birinden bir şey alınacaksa yalnızca istenen parça alınır, `main`'deki mevcut hâl bozulmaz.
- Bir bölümü değiştirirken diğer bölümlere (özellikle "Annenin tabağı" anne illüstrasyonu + tabak animasyonu ve "Kırk haftalık yolculuk") dokunma; işi bitirince `npm test` ve tarayıcıda ana sayfayı kontrol et.
- `main`'e push canlı siteye FTP ile yayın yapar; push öncesi kullanıcıdan onay al.
