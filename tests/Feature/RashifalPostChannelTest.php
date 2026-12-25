<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\RashifalPostController as Post;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** 📲 Rashifal Post → "Channel par bhejo": line + live Instagram post ka link. */
class RashifalPostChannelTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        foreach (['part_cards', 'parts', 'stories', 'settings', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password');
            $t->string('role')->default('admin'); $t->json('menus')->nullable(); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable(); $t->string('key'); $t->text('value')->nullable(); $t->timestamps();
        });
        Schema::create('stories', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable(); $t->string('title'); $t->string('slug');
            $t->string('status')->default('draft'); $t->string('type')->default('story'); $t->string('category')->nullable();
            $t->string('language')->default('hindi'); $t->string('tts_mode')->nullable(); $t->string('tts_voice')->nullable();
            $t->json('platforms')->nullable(); $t->timestamps();
        });
        Schema::create('parts', function (Blueprint $t) {
            $t->id(); $t->foreignId('story_id'); $t->unsignedInteger('sort_order')->default(1);
            $t->string('title')->nullable(); $t->longText('body')->nullable(); $t->string('image_path')->nullable(); $t->timestamps();
        });
        Schema::create('part_cards', function (Blueprint $t) {
            $t->id(); $t->foreignId('part_id'); $t->unsignedInteger('sort_order')->default(1);
            $t->string('image_path')->nullable(); $t->longText('text')->nullable();
            $t->longText('answer_text')->nullable(); $t->text('ig_caption')->nullable(); $t->text('yt_caption')->nullable();
            foreach (['ig', 'fb', 'yt'] as $p) {
                $t->string("{$p}_status")->nullable(); $t->timestamp("{$p}_posted_at")->nullable(); $t->text("{$p}_error")->nullable(); $t->string("{$p}_media_id")->nullable();
            }
            $t->timestamps();
        });
        $this->user = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'x', 'role' => 'admin']);
        Setting::putFor($this->user->id, 'ig_access_token', 'IGtest');
    }

    private function card(?string $status, ?string $media, string $language = 'gujarati', int $order = 1): PartCard
    {
        $story = Story::create(['user_id' => $this->user->id, 'type' => Post::TYPE, 'category' => now()->addDay()->toDateString(), 'language' => $language, 'title' => 'x', 'status' => 'draft', 'platforms' => []]);

        return $story->parts()->create(['sort_order' => 1])->cards()->create([
            'sort_order' => $order, 'text' => 'Mesh – Kanya', 'image_path' => 'cards/x.jpg', 'answer_text' => '["cards/x.jpg"]',
            'ig_status' => $status, 'ig_media_id' => $media, 'fb_status' => 'skipped', 'yt_status' => 'skipped',
        ]);
    }

    public function test_button_only_on_live_post_and_opens_it(): void
    {
        Http::fake(['*' => Http::response(['permalink' => 'https://www.instagram.com/p/ABC/'])]);
        $live = $this->card('posted', '111');
        $waiting = $this->card(null, null);
        $url = fn ($c) => route('admin.rashifal_post.channel', $c);

        $this->actingAs($this->user)->get(route('admin.rashifal_post.index'))->assertOk()
            ->assertSee($url($live), false)->assertDontSee($url($waiting), false)
            ->assertSee(Post::channelLine($live->part->story, $live));

        $this->get($url($live))->assertRedirect('https://www.instagram.com/p/ABC/');
        $this->get($url($live))->assertRedirect('https://www.instagram.com/p/ABC/');
        Http::assertSentCount(1); // doosri baar cache se
        $this->get($url($waiting))->assertRedirect(route('admin.rashifal_post.index'))->assertSessionHas('error');
    }

    public function test_instagram_error_returns_to_page_and_other_user_is_blocked(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Token expired']], 400)]);
        $card = $this->card('posted', '222');
        $this->actingAs($this->user)->get(route('admin.rashifal_post.channel', $card))
            ->assertRedirect(route('admin.rashifal_post.index'))->assertSessionHas('error', fn ($m) => str_contains($m, 'Token expired'));

        $other = User::create(['name' => 'B', 'email' => 'b@example.com', 'password' => 'x', 'role' => 'user']);
        $code = $this->actingAs($other)->get(route('admin.rashifal_post.channel', $card))->status();
        $this->assertContains($code, [403, 404]);
    }

    public function test_line_follows_language_date_and_half(): void
    {
        $line = function (string $lang, int $order) {
            $c = $this->card('posted', '1', $lang, $order);
            $c->part->story->category = '2026-12-26';

            return Post::channelLine($c->part->story, $c);
        };
        $this->assertStringContainsString('26 ડિસેમ્બરનું રાશિફળ', $line('gujarati', 1));
        $this->assertStringContainsString('તુલાથી મીન', $line('gujarati', 2));
        $this->assertStringContainsString('26 दिसम्बर का राशिफल', $line('hindi', 1));
    }
}
