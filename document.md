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
