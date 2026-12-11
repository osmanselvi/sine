<?php

namespace App\Support;

final class VideoEmbed
{
    /**
     * Resolve a YouTube/Vimeo watch URL to embed information.
     *
     * @return array{provider: string, id: string, embed_url: string, watch_url: string}|null
     */
    public static function resolve(?string $url): ?array
    {
        if (! filled($url)) {
            return null;
        }

        $url = trim($url);

        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        // YouTube
        if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})#i', $url, $m)) {
            $id = $m[1];

            return [
                'provider' => 'youtube',
                'id' => $id,
                'embed_url' => 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0',
                'watch_url' => 'https://www.youtube.com/watch?v='.$id,
            ];
        }

        // Vimeo
        if (preg_match('#(?:vimeo\.com/(?:channels/[^/]+/)?(?:video/)?|player\.vimeo\.com/video/)(\d{6,})#i', $url, $m)) {
            $id = $m[1];

            return [
                'provider' => 'vimeo',
                'id' => $id,
                'embed_url' => 'https://player.vimeo.com/video/'.$id.'?dnt=1',
                'watch_url' => 'https://vimeo.com/'.$id,
            ];
        }

        return null;
    }

    public static function embedUrl(?string $url): ?string
    {
        return self::resolve($url)['embed_url'] ?? null;
    }
}
