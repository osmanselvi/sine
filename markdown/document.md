# Sinema Kültürü Platformu - Proje Dökümantasyonu

Bu döküman, Laravel tabanlı sinema filmleri ve sinema kültürü platformunun mevcut durumunu, mimarisini ve özelliklerini özetlemektedir.

## 1. Genel Mimari ve Teknolojiler
- **Framework:** Laravel (PHP)
- **Veritabanı:** MySQL / SQLite (Migration dosyaları ile yönetilmektedir)
- **Frontend:** Blade şablonları, Tailwind CSS, Vite ve JavaScript (`resources/js/app.js`)
- **API & Kimlik Doğrulama:** Laravel Sanctum tabanlı API rotaları ve web oturumları

## 2. Temel Modeller ve Veritabanı Yapısı
- **Film:** Filmler, orijinal başlıklar, çok dilli alanlar, süre, yıl, poster/arkaplan görselleri, fragman URL'leri ve TMDB entegrasyonu ile desteklenmektedir. Bayesian ağırlıklı puanlama (weighted rating) sistemine sahiptir.
- **User (Kullanıcı):** Rol yönetimi (`UserRole` enum: admin, moderatör vb.), biyografi, profil gösterimi, takipçi/takip edilen ilişkileri, favori filmler ve izleme listesi (watchlist/diary).
- **Review & Comment:** Kullanıcıların filmlere eleştiri yazabilmesi, bu eleştirileri beğenebilmesi (like) ve iç içe (threaded) yorum yapabilmesi.
- **Collection (Koleksiyonlar):** Kullanıcıların küratörlüğünü yaptığı film koleksiyonları.
- **Interview & Article:** Sinema kültürü üzerine yazılmış makaleler ve röportajlar.
- **Person (Kişiler/Ekip):** Yönetmenler, oyuncular, senaristler, görüntü yönetmenleri ve besteciler gibi sinema çalışanları ve filmografileri.
- **FilmAward:** Film ve kişilere ait ödül bilgileri.

## 3. Servisler ve Entegrasyonlar
- **FilmService:** TMDB API ile entegre çalışarak popüler filmleri çekme, film detaylarını alma, arama yapma, fragman ve görselleri senkronize etme işlemlerini yürütür.

## 4. Test Altyapısı
- Feature ve Unit testleri (`tests/Feature/CinemaPlatformTest.php` vb.) ile API uç noktaları, kimlik doğrulama, rol tabanlı yetkilendirmeler, izleme listesi, çok dilli destek ve gelişmiş film keşif filtreleri kapsamlı bir şekilde test edilmektedir.

## 5. Faz Kapanışları (P0 → P3)

- **P0 Güvenlik/Moderasyon:** Dashboard auth + throttle, public yüzeylerde approved filtreleri, API'de `user_id` oturumdan.
- **P1-A Editoryal:** Film/makale/röportaj düzenleme (policy'li, slug sabit, yeniden moderasyon), makale/röportaj yorum-beğeni-kaydetme, güvenli Markdown (`App\Support\MarkdownRenderer`, `html_input=escape`, `[[film:slug]]` kartı), kapak görseli.
- **P1-B Bildirim/Arama/Ödül:** `ContentModeratedNotification` + moderasyon geçmişi (`moderation_logs`, zorunlu red notu), bildirim merkezi ve zil; küresel arama (`GlobalSearchService`, `/search` + `/api/search`); ödül filtreleri, `/festivals` arşivi, dashboard ödül CRUD.
- **P2 Medya/Puanlama/Sosyal:** Backdrop + `film_stills` galerisi/lightbox, `VideoEmbed` (YouTube nocookie + Vimeo), röportaj video oynatıcısı; Küratör/Sinefil vs Genel İzleyici puanları (`User::isCritic()`), önbellekli `weighted_rating` + `ReviewObserver`, ağırlıklı sıralama, yarım yıldız histogramı; `/feed` aktivite akışı; 1960/1980 on yıl filtreleri.
- **P3 Veri/Performans/QA:**
  - Komutlar: `cinema:audit-data` (read-only doluluk denetimi), `cinema:enrich-people`, `cinema:enrich-credits`, `cinema:backfill-media`, `cinema:recalculate-ratings`. Komutlar önce TMDB'yi dener; anahtar/geçersiz yanıtta `database/seeders/data/*.json` fallback dosyalarını kullanır. `--dry-run` ve `--force` desteklenir; dolu alanlar `--force` olmadan ezilmez.
  - Dashboard kişi editörü (`/dashboard/people`, yalnızca onaycılar; slug korunur).
  - Seedler: `FilmAwardSeeder` (referans veri, üretimde de çalıştırılabilir), `DemoSocialSeeder` (yalnızca local/testing; takip/koleksiyon/favori).
  - Performans: Ana sayfa bölümleri 5–10 dk cache (`home:fotd` vb., kritik aksiyonlarda `Cache::forget`), FilmService TMDB cache (detay 24 sa, liste/arama 1 sa), composite index'ler (`2026_12_11_100600`).
  - Canlı veri durumu `php artisan cinema:audit-data` ile raporlanabilir; bkz. `task4.md` kapanış notu.

## 6. Bilinen Sınırlamalar

- `.env` içindeki TMDB anahtarı geçersiz döndüğünde zenginleştirme komutları fallback JSON'a düşer; geçerli anahtar girilirse bir sonraki çalıştırmada TMDB verisiyle günceller.
- Route'ların çoğu closure tabanlı olduğundan `php artisan route:cache` kullanılamaz; `config:cache` ve `view:cache` önerilir.
- Demo sosyal verisi yalnızca local/testing ortamındadır; üretimde `DemoSocialSeeder` çalıştırılmamalıdır.
