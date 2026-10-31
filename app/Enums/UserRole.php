<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case WebAdmin = 'webadmin';
    case Yonetmen = 'yonetmen';
    case Yapimci = 'yapimci';
    case Izleyici = 'izleyici';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Sistem Yöneticisi (Admin)',
            self::WebAdmin => 'Web Editörü (Onay & Kürasyon)',
            self::Yonetmen => 'Yönetmen (Film, Röportaj & Sinema Yazısı)',
            self::Yapimci => 'Yapımcı (Film Künyesi & Röportaj)',
            self::Izleyici => 'İzleyici (Eleştiri, Puanlama & Arşiv)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Kullanıcı rollerini yönetir, tüm içerikleri onaylar/düzenler ve sistem ayarlarını denetler.',
            self::WebAdmin => 'Yapımcı ve yönetmenlerin girdiği film bilgilerini, röportajları, sinema yazılarını ve eleştirileri inceler, onaylar veya reddeder.',
            self::Yonetmen => 'Sinema yazıları/makaleler kaleme alır, yönetmen-oyuncu röportajları ekler ve film projelerini sisteme girer.',
            self::Yapimci => 'Yeni film künye bilgilerini, afiş/fragman materyallerini ve film ekibi röportajlarını sisteme girer.',
            self::Izleyici => 'Filmlere eleştiri ve puan verir, tartışmalara katılır, sinema yazısı önerir ve kişisel seyir arşivini tutar.',
        };
    }
}
