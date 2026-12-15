<?php

namespace Tests\Feature;

use App\Models\PartCard;
use App\Models\Story;
use App\Models\User;
use App\Services\ImageService;
use App\Services\VarshphalService;
use App\Services\ViralStudioAiService;
use App\Support\PrebuiltReel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class VarshphalSeriesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        URL::forceRootUrl('http://localhost');

        Schema::dropIfExists('part_cards');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('stories');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('admin');
            $table->json('menus')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });

        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('source_url')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('status')->default('draft');
            $table->string('type')->default('story');
            $table->string('category')->nullable();
            $table->string('language')->default('hindi');
            $table->string('tts_mode')->nullable();
            $table->string('tts_voice')->nullable();
            $table->json('platforms')->nullable();
            $table->timestamps();
        });

        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        Schema::create('part_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('image_path')->nullable();
            $table->longText('text')->nullable();
            $table->text('ig_caption')->nullable();
            $table->timestamp('ig_posted_at')->nullable();
            $table->timestamp('fb_posted_at')->nullable();
            $table->timestamp('yt_posted_at')->nullable();
            $table->timestamps();
        });
    }

    private function admin(): User
    {
        return User::create([
            'name'     => 'Admin',
            'email'    => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role'     => 'admin',
        ]);
    }

    public function test_varshphal_service_builds_distinct_series_plans(): void
    {
        $ranking = VarshphalService::ranking();

        $months = VarshphalService::videoPlan(0, 'hindi', $ranking, 'months');
        $warning = VarshphalService::videoPlan(0, 'gujarati', $ranking, 'warning');
        $lucky = VarshphalService::videoPlan(4, 'english', $ranking, 'lucky');

        $this->assertSame('months', $months['series']);
        $this->assertCount(12, $months['months_grid']);
        $this->assertCount(3, array_filter($months['months_grid'], fn ($c) => $c['kind'] === 'best'));
        $this->assertCount(2, array_filter($months['months_grid'], fn ($c) => $c['kind'] === 'alert'));
        $this->assertSame(['calendar_grid', 'best_months', 'alert_months', 'year_tip'], array_column($months['scenes'], 'kind'));

        $this->assertSame('warning', $warning['series']);
        $this->assertSame(['alert_focus', 'mistake_watch', 'turning_point', 'deity_upay'], array_column($warning['scenes'], 'kind'));

        $this->assertSame('lucky', $lucky['series']);
        $this->assertSame(['lucky_rudraksha', 'lucky_mantra', 'lucky_day_color', 'lucky_blessing'], array_column($lucky['scenes'], 'kind'));
        $this->assertSame('surya', $lucky['kit']['lord']);
        $this->assertSame(1, $lucky['kit']['mukhi']);
        $this->assertSame('surya', $lucky['kit']['devta']);
    }

    public function test_index_renders_series_selector_and_generate_handles_all_new_series(): void
    {
        $user = $this->admin();

        $this->get(route('admin.varshphal.index'));
        $this->actingAs($user)
            ->get(route('admin.varshphal.index'))
            ->assertOk()
            ->assertSee('id="series"', false)
            ->assertSee('VarshphalSeriesEngine');

        $this->mock(ViralStudioAiService::class, function ($mock) {
            $mock->shouldReceive('generateVarshphalScript')
                ->once()
                ->withArgs(fn ($plans, $lang, $series) => $series === 'lucky' && $lang === 'hindi' && count($plans) === 1)
                ->andReturn([[
                    'hook'     => 'मेष का लकी किट देखें',
                    'intro'    => 'मेष राशि के लिए 2027 का खास लकी किट।',
                    'outro'    => 'इसे सेव कर लें।',
                    'upay'     => 'मंगलवार को हनुमान चालीसा पढ़ें।',
                    'caption'  => 'मेष 2027 लकी किट',
                    'question' => 'आपकी राशि क्या है?',
                    'hashtags' => '#Mesh2027',
                    'scenes'   => [
                        ['result' => '3 मुखी रुद्राक्ष', 'line' => 'तीन मुखी रुद्राक्ष शुभ रहेगा।'],
                        ['result' => 'ॐ अं अंगारकाय नमः', 'line' => 'रोज़ सुबह इस मंत्र का जाप करें।'],
                        ['result' => 'मंगलवार · #9', 'line' => 'शुभ दिन मंगलवार और अंक नौ है।'],
                        ['result' => 'हनुमान जी की कृपा', 'line' => 'सकारात्मक सोच से साल सफल होगा।'],
                    ],
                ]]);
        });

        $res = $this->actingAs($user)
            ->postJson(route('admin.varshphal.generate'), [
                'rashis'   => [0],
                'language' => 'hindi',
                'series'   => 'lucky',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('items.0.series', 'lucky')
            ->assertJsonPath('items.0.kit.mukhi', 3);

        $this->assertCount(12, $res->json('items.0.months_grid'));
    }

    public function test_save_isolates_new_series_collections_without_overwriting_kundli_cards(): void
    {
        $user = $this->admin();
        Storage::fake('public');

        $audioPath = 'tts/' . str_repeat('a', 40) . '.wav';
        Storage::disk('public')->put($audioPath, 'RIFFfakewav');

        $im = imagecreatetruecolor(108, 192);
        ob_start();
        imagejpeg($im);
        $jpgData = 'data:image/jpeg;base64,' . base64_encode((string) ob_get_clean());
        imagedestroy($im);

        Process::fake(function ($process) {
            $cmd = is_array($process->command) ? $process->command : [];
            $out = end($cmd);
            if (is_string($out) && str_ends_with($out, '.mp4')) {
                @mkdir(dirname($out), 0777, true);
                file_put_contents($out, str_repeat('fake-mp4-data-', 900));
            }
            return Process::result('', '', 0);
        });

        $this->mock(ImageService::class, function ($mock) {
            $mock->shouldReceive('saveVideoFrameCover')
                ->twice()
                ->andReturnUsing(function (string $jpgRel, string $mp4Rel, string $fallback) {
                    Storage::disk('public')->put($jpgRel, $fallback);
                    return 'video_frame';
                });
        });

        // 1. Existing classic kundli card saved first
        $this->actingAs($user)->post(route('admin.varshphal.save'), [
            'video'    => UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'),
            'cover'    => $jpgData,
            'audio'    => $audioPath,
            'lead'     => '1.2',
            'rashi'    => 0,
            'language' => 'hindi',
            'series'   => 'kundli',
            'text'     => 'Kundli 2027 text',
        ])->assertOk();

        // 2. New 'months' series card for the exact same rashi + language
        $this->actingAs($user)->post(route('admin.varshphal.save'), [
            'video'    => UploadedFile::fake()->create('clip.mp4', 10, 'video/mp4'),
            'cover'    => $jpgData,
            'audio'    => $audioPath,
            'lead'     => '1.2',
            'rashi'    => 0,
            'language' => 'hindi',
            'series'   => 'months',
            'text'     => 'Months 2027 text',
        ])->assertOk();

        $this->assertSame(2, Story::count(), 'Classic kundli and Months series must stay in separate collections');
        $this->assertSame(2, PartCard::count(), 'Saving Months series must NOT delete unposted Kundli card');
        $cards = PartCard::orderBy('id')->get();
        $this->assertStringStartsWith(PrebuiltReel::PREFIX . 'mesh-hindi-', $cards[0]->image_path);
        $this->assertStringStartsWith(PrebuiltReel::PREFIX . 'mesh-months-hindi-', $cards[1]->image_path);
    }
}
