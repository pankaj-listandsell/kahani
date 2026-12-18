<?php

namespace Tests\Unit;

use App\Models\Story;
use App\Support\TrendingTags;
use PHPUnit\Framework\TestCase;

class TrendingTagsTest extends TestCase
{
    private function tags(string $text): array
    {
        preg_match_all('/#[\p{L}\p{M}\p{N}_]+/u', $text, $m);

        return array_map('mb_strtolower', $m[0]);
    }

    public function test_every_platform_gets_its_own_viral_tags_and_drops_the_others(): void
    {
        $story = new Story(['type' => 'pandit_studio', 'language' => 'gujarati']);
        $base = "ઘરમાં આ ભૂલ ન કરો 🙏\n\n#vastu #explore #instagood #fbreels";

        $ig = $this->tags(TrendingTags::add($base, 'instagram', $story));
        $fb = $this->tags(TrendingTags::add($base, 'facebook', $story));
        $yt = $this->tags(TrendingTags::add($base, 'youtube', $story));

        foreach ([$ig, $fb, $yt] as $t) {
            $this->assertContains('#viral', $t);
            $this->assertContains('#trending', $t);
            $this->assertContains('#vastu', $t);      // apne (AI) tags bane rehte hain
            $this->assertContains('#gujarati', $t);   // bhasha ke hisaab se
            $this->assertSame($t, array_unique($t));  // koi tag do baar nahi
        }

        $this->assertContains('#explore', $ig);
        $this->assertNotContains('#fbreels', $ig);
        $this->assertContains('#fbreels', $fb);
        $this->assertNotContains('#explore', $fb);
        $this->assertNotContains('#instagood', $fb);
        $this->assertContains('#shorts', $yt);
        $this->assertNotContains('#explore', $yt);
        $this->assertLessThanOrEqual(15, count($yt)); // YouTube 15 se zyada par sab ignore karta hai
    }

    public function test_long_youtube_video_has_no_shorts_tag_and_hindi_topic_tags(): void
    {
        $out = TrendingTags::add("साप्ताहिक राशिफल\n00:00 मेष\n#shorts #rashifal", 'youtube_long', new Story(['type' => 'rashifal']));
        $t = $this->tags($out);

        $this->assertNotContains('#shorts', $t);
        $this->assertContains('#viral', $t);
        $this->assertContains('#horoscope', $t);
        $this->assertContains('#hindi', $t);
        $this->assertStringContainsString("00:00 मेष\n", $out); // chapters wahi rahe
    }

    public function test_instagram_never_crosses_30_hashtags(): void
    {
        $full = 'Caption ' . implode(' ', array_map(fn ($i) => "#tag{$i}", range(1, 28)));
        $this->assertCount(30, $this->tags(TrendingTags::add($full, 'instagram')));

        $already = 'Caption ' . implode(' ', array_map(fn ($i) => "#tag{$i}", range(1, 30)));
        $this->assertSame($already, TrendingTags::add($already, 'instagram'));
    }
}
