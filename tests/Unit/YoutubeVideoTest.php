<?php

namespace Tests\Unit;

use App\Support\YoutubeVideo;
use PHPUnit\Framework\TestCase;

class YoutubeVideoTest extends TestCase
{
    public function test_parses_watch_url(): void
    {
        $this->assertSame('dQw4w9WgXcQ', YoutubeVideo::parseId('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
    }

    public function test_parses_short_url(): void
    {
        $this->assertSame('dQw4w9WgXcQ', YoutubeVideo::parseId('https://youtu.be/dQw4w9WgXcQ'));
    }

    public function test_parses_raw_id(): void
    {
        $this->assertSame('dQw4w9WgXcQ', YoutubeVideo::parseId('dQw4w9WgXcQ'));
    }

    public function test_rejects_invalid_url(): void
    {
        $this->assertNull(YoutubeVideo::parseId('https://example.com/not-youtube'));
    }

    public function test_thumbnail_url(): void
    {
        $this->assertSame(
            'https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
            YoutubeVideo::thumbnailUrl('dQw4w9WgXcQ')
        );
    }

    public function test_parses_embed_url(): void
    {
        $this->assertSame(
            'dQw4w9WgXcQ',
            YoutubeVideo::parseId('https://www.youtube.com/embed/dQw4w9WgXcQ')
        );
    }

    public function test_embed_uses_youtube_domain(): void
    {
        $this->assertStringStartsWith(
            'https://www.youtube.com/embed/',
            YoutubeVideo::embedUrl('dQw4w9WgXcQ')
        );
    }
}
