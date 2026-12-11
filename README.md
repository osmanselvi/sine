# Cinema Culture — Sinema Kültürü Platformu

Film eleştirileri, sinema yazıları, yönetmen/oyuncu röportajları, koleksiyonlar ve festival arşivi barındıran, rol tabanlı moderasyon ve editoryal yayıncılık özellikleriyle çalışan Türkçe bir sinema platformu.

Platform; filmler için küratör/izleyici puan ayrımı, Bayesian ağırlıklı puan, backdrop/stills galerisi, ödül rozetleri ve takip akışı gibi keşif özelliklerinin yanında dashboard üzerinden içerik üretimi, moderasyon bildirimi ve kişi profili yönetimini kapsar.

## Özellik Özeti

- **Katalog & keşif:** Film detay sayfaları (poster/backdrop, fragman lightbox, ekip ve karakter rolleri, ödüller), on yıl/sıralama/sayfalama filtreleri, ödüllü film filtresi ve karta ödül rozetleri.
- **Küresel arama:** Film, kişi, makale, röportaj ve koleksiyonlarda aynı anda arama (`/search` + `/api/search`), üst çubukta canlı öneriler.
- **Editoryal içerik:** Makalelerde güvenli Markdown (başlık, alıntı, liste, tablo) ve `[[film:slug]]` film kartı gömme; röportajlarda otomatik Soru/Cevap blokları ve YouTube/Vimeo video oynatıcı; kapak görselleri.
- **Etkileşim:** Eleştiri ve yorumlar (threaded), makale/röportaj yorum-beğeni-kaydetme, `/profile/bookmarks` sayfası.
- **Moderasyon & bildirim:** Dashboard'dan film/makale/röportaj düzenleme, onay/red akışı, zorunlu red nedeni, moderasyon geçmişi ve içerik sahibine veritabanı bildirimi + üst çubuk zili.
- **Festival arşivi:** `/festivals` altında festivale ve yıla göre ödül listeleri (Cannes, Oscar, Berlinale, BAFTA, TIFF, Antalya Altın Portakal); dashboard'dan ödül CRUD.
- **Puanlama:** Küratör/Sinefil ve Genel İzleyici puanları ayrı kartlarda; önbellekli `weighted_rating`, ağırlıklı sıralama, yarım yıldız (0,5–5,0) histogramı, film içindeki puan grafikleri.
- **Sosyal:** Açık profiller, Favori 4 Film vitrini, takip sistemi ve `/feed` aktivite akışı; Günün Filmi vitrini ve küratör koleksiyonları.
- **Medya:** Backdrop hero görseli, "Film Kareleri" stills galerisi + lightbox; fragman ve röportaj videolarında YouTube (nocookie) + Vimeo embed ve sinema modu lightbox.
- **Çok dillilik:** Arayüz dili seçimi, eleştiri/yorum çeviri alanları, film başlığı çevirileri.

## Roller

| Rol | Yetki özeti |
| :--- | :--- |
| `admin` | Her şey + kullanıcı rolü yönetimi |
| `webadmin` | İçerik onay/red, düzenleme, ödül ve kişi yönetimi |
| `yonetmen` / `yapimci` | Film künyesi ve röportaj gönderme, kendi içeriğini düzenleme |
| `izleyici` | Eleştiri/yorum yazma, makale gönderme, kaydetme/beğenme |

Profesyonel roller (`admin`, `webadmin`, `yonetmen`, `yapimci`) puanlamada **Küratör/Sinefil** grubu olarak sayılır (`User::isCritic()`).

## Teknoloji

| Katman | Teknoloji |
| :--- | :--- |
| Backend | PHP ^8.3, Laravel ^13.17 |
| Frontend | Blade + Tailwind CSS v4 + Vite + Vanilla JS |
| Veritabanı | MySQL (geliştirmede SQLite ile de çalışır) |
| Kimlik doğrulama | Laravel Sanctum (API token) + web oturumu |
| Markdown | `league/commonmark` (GFM, XSS'e karşı escape) |
| Dış veri | TMDB API (zenginleştirme komutları; anahtar yoksa fallback JSON) |

## Hızlı Başlangıç

Gereksinimler: PHP 8.3+, Composer, Node.js, MySQL (veya SQLite).

```bash
composer install
npm install
cp .env.example .env      # DB_* ve TMDB_API_KEY değerlerini düzenleyin
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Uygulama varsayılan olarak `http://127.0.0.1:8000` adresinde açılır.

### Ortam değişkenleri

| Değişken | Açıklama |
| :--- | :--- |
| `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Veritabanı bağlantısı |
| `TMDB_API_KEY` | TMDB zenginleştirme komutları için (opsiyonel; yoksa fallback verisi kullanılır) |
| `CACHE_STORE` | Varsayılan `database`; testlerde `array` |

## Seed ve Veri Zenginleştirme

```bash
php artisan migrate --seed   # film kataloğu, kullanıcılar, makale/röportaj, ödüller
```

Seed sonrası medya ve künye verisini tamamlamak için:

```bash
php artisan cinema:backfill-media      # backdrop + stills (dry-run: --dry-run)
php artisan cinema:enrich-credits      # senarist/DoP/besteci + karakter adları
php artisan cinema:enrich-people       # kişi bio/fotoğraf/doğum/ülke
php artisan cinema:recalculate-ratings # weighted_rating önbelleğini tazele
php artisan cinema:audit-data          # doluluk raporu (--json destekler)
```

- Komutlar önce TMDB'yi dener; anahtar yoksa/geçersizse `database/seeders/data/*.json` fallback verilerini kullanır. Dolan alanlar `--force` olmadan ezilmez.
- `FilmAwardSeeder` referans ödül verisini yükler (üretimde de çalıştırılabilir, idempotent).
- `DemoSocialSeeder` (takip/koleksiyon/favori) **yalnızca `local`/`testing`** ortamında çalışır; üretimde çalıştırmayın.

## Yararlı Komutlar

```bash
php artisan test                 # 186 test, 818 assertion
php artisan route:list           # rotalar (dashboard/media/notifications/search/festivals)
npm run build                    # frontend derleme
php artisan view:cache           # görünüm önbelleği (route:cache closure rotalar nedeniyle kullanılamaz)
```

## Dokümantasyon

- Mimari ve faz özetleri: [`markdown/document.md`](markdown/document.md)
- Faz planları ve kapanış notları: [`markdown/task0.md`](markdown/task0.md) – [`markdown/task4.md`](markdown/task4.md)
- Notice karşılaştırması ve kapanış kanıtları: [`markdown/yapilmayanlar.md`](markdown/yapilmayanlar.md)
- Kullanıcı hikâyeleri ve geliştirme notları: `markdown/user-stories.md`, `markdown/gelistirme.md`

## Bilinen Sınırlamalar

- TMDB anahtarı geçersizse zenginleştirme fallback JSON ile çalışır; geçerli anahtarla aynı komutlar gerçek TMDB verisiyle günceller.
- Ahlat Ağacı için besteci kaydı bulunmadığından composer alanı 33/34 filmde doludur (uydurma veri yerine dürüst boşluk bırakıldı).
- Katalogda Venedik ödüllü film bulunmadığından festival çeşitliliği Cannes/Oscar/Berlinale/BAFTA/TIFF/Antalya üzerinden sağlanmaktadır.
- Closure tabanlı rotalar nedeniyle `route:cache` kullanılamaz; `config:cache` ve `view:cache` önerilir.
