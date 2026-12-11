<?php

namespace Tests\Unit;

use App\Support\VideoEmbed;
use Tests\TestCase;

class VideoEmbedTest extends TestCase
{
    public function test_youtube_watch_short_and_embed_urls_resolve(): void // T18
    {
        foreach ([
            'https://www.youtube.com/watch?v=YoHD9XEInc0' => 'YoHD9XEInc0',
            'https://youtu.be/YoHD9XEInc0' => 'YoHD9XEInc0',
            'https://www.youtube.com/shorts/YoHD9XEInc0' => 'YoHD9XEInc0',
            'https://www.youtube.com/embed/YoHD9XEInc0' => 'YoHD9XEInc0',
        ] as $url => $id) {
            $resolved = VideoEmbed::resolve($url);
            $this->assertNotNull($resolved, $url);
            $this->assertSame('youtube', $resolved['provider']);
            $this->assertSame($id, $resolved['id']);
            $this->assertSame('https://www.youtube-nocookie.com/embed/'.$id.'?rel=0', $resolved['embed_url']);
        }
    }

    public function test_vimeo_urls_resolve(): void // T19
    {
        foreach ([
            'https://vimeo.com/123456789' => '123456789',
            'https://player.vimeo.com/video/123456789' => '123456789',
        ] as $url => $id) {
            $resolved = VideoEmbed::resolve($url);
            $this->assertNotNull($resolved, $url);
            $this->assertSame('vimeo', $resolved['provider']);
            $this->assertSame('https://player.vimeo.com/video/'.$id.'?dnt=1', $resolved['embed_url']);
        }
    }

    public function test_invalid_urls_return_null(): void // T20
    {
        $this->assertNull(VideoEmbed::resolve(null));
        $this->assertNull(VideoEmbed::resolve(''));
        $this->assertNull(VideoEmbed::resolve('https://example.com/video'));
        $this->assertNull(VideoEmbed::resolve('not a url'));
        $this->assertNull(VideoEmbed::resolve('https://www.youtube.com/watch?v=x'));
    }

    public function test_javascript_and_data_urls_are_rejected(): void // T21
    {
        $this->assertNull(VideoEmbed::resolve('javascript:alert(1)'));
        $this->assertNull(VideoEmbed::resolve('data:text/html,<script>alert(1)</script>'));
        $this->assertNull(VideoEmbed::embedUrl('javascript:alert(1)'));
    }
}
