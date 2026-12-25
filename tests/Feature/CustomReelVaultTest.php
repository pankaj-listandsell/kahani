<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CustomReelController;
use App\Models\PartCard;
use App\Models\User;
use App\Support\Menu;
use App\Support\PrebuiltReel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomReelVaultTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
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
            $table->string('role')->default('user');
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
            $table->string('answer_image_path')->nullable();
            $table->longText('text')->nullable();
            $table->longText('answer_text')->nullable();
            $table->text('ig_caption')->nullable();
            $table->string('ig_status')->nullable();
            $table->string('ig_media_id')->nullable();
            $table->timestamp('ig_posted_at')->nullable();
            $table->text('ig_error')->nullable();
            $table->string('yt_status')->nullable();
            $table->string('yt_video_id')->nullable();
            $table->timestamp('yt_posted_at')->nullable();
            $table->text('yt_error')->nullable();
            $table->text('yt_caption')->nullable();
            $table->string('fb_status')->nullable();
            $table->string('fb_post_id')->nullable();
            $table->timestamp('fb_posted_at')->nullable();
            $table->text('fb_error')->nullable();
            $table->timestamps();
        });
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'name'     => ucfirst($role),
            'email'    => $role . '@example.com',
            'password' => bcrypt('secret'),
            'role'     => $role,
        ]);
    }

    /** User ki pandit_studio video (story → part → card) seedha DB me. */
    private function studioCard(User $owner, string $title): PartCard
    {
        $story = \App\Models\Story::create(['user_id' => $owner->id, 'title' => 'Pandit Video Studio', 'slug' => 'ps-' . $owner->id . '-' . uniqid(), 'type' => 'pandit_studio', 'category' => 'Pandit Video Studio']);
        $part = $story->parts()->create(['sort_order' => 1, 'body' => 'x']);

        return $part->cards()->create(['sort_order' => 1, 'image_path' => 'cards/x.jpg', 'text' => $title]);
    }

    public function test_pandit_studio_is_its_own_menu_that_admin_can_give_to_users(): void
    {
        $admin = $this->makeUser('admin');
        $allowed = $this->makeUser('user');
        $allowed->update(['menus' => ['pandit_studio']]);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.com', 'password' => bcrypt('secret'), 'role' => 'user', 'menus' => ['pandit_studio']]);
        $blocked = User::create(['name' => 'Blocked', 'email' => 'blocked@example.com', 'password' => bcrypt('secret'), 'role' => 'user', 'menus' => ['rashifal']]);

        // Menu: restrictable (user form me on/off), admin + diye gaye user ko dikhe
        $this->assertContains('pandit_studio', Menu::restrictableKeys());
        $this->assertArrayHasKey('pandit_studio', Menu::forUser($admin));
        $this->assertArrayHasKey('pandit_studio', Menu::forUser($allowed->fresh()));
        $this->assertArrayNotHasKey('pandit_studio', Menu::forUser($blocked));

        $mine = $this->studioCard($allowed, 'Meri pandit video');
        $theirs = $this->studioCard($other, 'Dusre ki pandit video');

        // Diya gaya user: page khule, sirf apni video, builder studio routes par, upload box nahi
        $this->actingAs($allowed->fresh())->get(route('admin.pandit_studio.index'))
            ->assertOk()
            ->assertSee('Pandit Video Studio')
            ->assertSee('Meri pandit video')
            ->assertDontSee('Dusre ki pandit video')
            ->assertSee('pandit-studio\\/generate', false)   // @json me slash escaped
            ->assertDontSee('Vault me Nayi Reel Save Karein');

        // Dusre ki video delete nahi
        $this->actingAs($allowed->fresh())->delete(route('admin.pandit_studio.destroy', $theirs))->assertForbidden();
        $this->assertNotNull(PartCard::find($theirs->id));

        // Admin: sabki video
        $this->actingAs($admin)->get(route('admin.pandit_studio.index'))
            ->assertOk()->assertSee('Meri pandit video')->assertSee('Dusre ki pandit video');

        // Studio ki video Admin Vault me nahi (alag type)
        $this->actingAs($admin)->get(route('admin.custom_reels.index'))->assertOk()->assertDontSee('Meri pandit video');

        // Menu nahi diya → studio band; Vault regular user ke liye band hi
        $this->actingAs($blocked)->get(route('admin.pandit_studio.index'))->assertForbidden();
        $this->actingAs($blocked)->postJson(route('admin.pandit_studio.generate'), ['youtube_url' => 'https://youtu.be/Symiy2kiQNw'])->assertForbidden();
        $this->actingAs($allowed->fresh())->get(route('admin.custom_reels.index'))->assertForbidden();

        // Apni video delete ho jaaye
        $this->actingAs($allowed->fresh())->delete(route('admin.pandit_studio.destroy', $mine))->assertRedirect();
        $this->assertNull(PartCard::find($mine->id));
    }

    public function test_menu_shows_vault_only_to_admin_and_blocks_regular_users(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');

        $this->assertArrayHasKey('custom_reels', Menu::forUser($admin));
        $this->assertArrayNotHasKey('custom_reels', Menu::forUser($user));

        $this->actingAs($user)->get(route('admin.custom_reels.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.custom_reels.store'), [])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.custom_reels.index'))
            ->assertOk()
            ->assertSee('Admin Video Vault');
    }

    public function test_admin_can_upload_download_update_and_delete_vault_reel(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');

        $video = UploadedFile::fake()->create('demo.mp4', 50, 'video/mp4');
        $cover = UploadedFile::fake()->image('cover.jpg', 720, 1280);

        $this->actingAs($admin)->post(route('admin.custom_reels.store'), [
            'title'    => '12/12 Shiv Katha',
            'video'    => $video,
            'cover'    => $cover,
            'caption'  => "Har Har Mahadev\nLine two",
            'hashtags' => '#Mahadev #Bhakti',
        ])->assertRedirect(route('admin.custom_reels.index'));

        $card = PartCard::firstOrFail();
        $this->assertSame('12/12 Shiv Katha', $card->text);
        $this->assertSame("Har Har Mahadev\nLine two\n\n#Mahadev #Bhakti", $card->ig_caption);

        $mp4 = PrebuiltReel::path($card);
        $this->assertNotNull($mp4);
        Storage::disk('public')->assertExists($mp4);
        Storage::disk('public')->assertExists($card->image_path);

        // Index renders separated caption & hashtags with copy buttons
        $this->actingAs($admin)->get(route('admin.custom_reels.index'))
            ->assertOk()
            ->assertSee('12/12 Shiv Katha')
            ->assertSee('#Mahadev #Bhakti')
            ->assertSee('Copy Caption')
            ->assertSee('Copy Hashtags');

        // Download endpoints work
        $this->actingAs($admin)->get(route('admin.custom_reels.download_video', $card))->assertOk();
        $this->actingAs($admin)->get(route('admin.custom_reels.download_cover', $card))->assertOk();

        // Update caption + hashtags
        $this->actingAs($admin)->put(route('admin.custom_reels.update', $card), [
            'title'    => 'Updated Shiv Katha',
            'caption'  => 'New caption',
            'hashtags' => '#Shiv',
        ])->assertRedirect();

        $card->refresh();
        $this->assertSame('Updated Shiv Katha', $card->text);
        $this->assertSame("New caption\n\n#Shiv", $card->ig_caption);

        // Delete cleans up both files and card
        $oldCover = $card->image_path;
        $this->actingAs($admin)->delete(route('admin.custom_reels.destroy', $card))->assertRedirect();
        $this->assertSame(0, PartCard::count());
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertMissing($mp4);
    }

    public function test_youtube_url_generates_vector_pandit_script_in_selected_language(): void
    {
        config()->set('services.gemini.key', 'AIzaSyTestYoutubeKey12345');
        $admin = $this->makeUser('admin');

        $seenFileUri = null;
        $seenPrompt = '';
        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => function ($req) use (&$seenFileUri, &$seenPrompt) {
                $parts = $req->data()['contents'][0]['parts'] ?? [];
                if (! isset($parts[0]['fileData'])) {
                    return \Illuminate\Support\Facades\Http::response([
                        'candidates' => [['content' => ['parts' => [['text' => '{}']]]]],
                    ], 200);
                }
                $seenFileUri = $parts[0]['fileData']['fileUri'] ?? null;
                $seenPrompt = (string) ($parts[1]['text'] ?? '');

                return \Illuminate\Support\Facades\Http::response([
                    'candidates' => [[
                        'content' => [
                            'parts' => [[
                                'text' => json_encode([
                                    'title'        => '૨૦૨૬ ના અંતમાં ૩ રાશિ સાવધાન',
                                    'header_label' => '✦ જ્યોતિષ વિશેષ ✦',
                                    'cover_title'  => 'સાવધાન! ૨૦૨૬ ના અંતમાં ⚠️',
                                    'cover_sub'    => 'આ ૩ રાશિઓએ લેવા પડશે મોટા નિર્ણય',
                                    'cover_cta'    => 'સરળ ઉપાય જુઓ 👇',
                                    'caption'      => 'મિથુન, વૃશ્ચિક અને કુંભ રાશિ માટે ખાસ ચેતવણી.',
                                    'hashtags'     => '#Rashifal #Gujarat #Jyotish',
                                    'beats'        => [
                                        ['badge' => '⚠️ ૩ રાશિ સાવધાન', 'line1' => '૨૦૨૬ ના અંતમાં ચેતવણી', 'line2' => '', 'say' => 'સાવધાન મિત્રો, ૨૦૨૬ ના અંતમાં આ ત્રણ રાશિઓએ ખૂબ સંભાળીને રહેવું પડશે.', 'gesture' => 'warn', 'deity' => 'none', 'prop' => 'diya', 'alert' => 'none'],
                                        ['badge' => '♊ ૧. મિથુન રાશિ', 'line1' => 'ખર્ચ પર કાબૂ રાખવો', 'line2' => '', 'say' => 'પહેલી રાશિ મિથુન છે, બિનજરૂરી ખર્ચ અને પૈસાની ઉતાવળ ટાળવી.', 'gesture' => 'explain', 'deity' => 'none', 'prop' => 'diya', 'alert' => 'none'],
                                        ['badge' => '♏ ૨. વૃશ્ચિક રાશિ', 'line1' => 'વાણી પર સંયમ રાખો', 'line2' => '', 'say' => 'બીજી રાશિ વૃશ્ચિક છે, ગુસ્સો ટાળી પરિવાર સાથે શાંતિ રાખવી.', 'gesture' => 'explain', 'deity' => 'none', 'prop' => 'diya', 'alert' => 'none'],
                                        ['badge' => '🪔 સરળ ઉપાય', 'line1' => 'ઘીનો દીવો + ૧૦૦૮ જાપ', 'line2' => '', 'say' => 'શનિવારે સાંજે ઘીનો દીવો કરી ઓમ નમઃ શિવાય ના જાપ કરવા.', 'gesture' => 'namaste', 'deity' => 'none', 'prop' => 'diya', 'alert' => 'check'],
                                        ['badge' => '🙏 જય શ્રી કૃષ્ણ', 'line1' => 'કોમેન્ટ અને શેર કરો', 'line2' => '', 'say' => 'તમારી રાશિ કોમેન્ટમાં લખો અને આ વિડીયો પરિવાર સાથે શેર કરો.', 'gesture' => 'namaste', 'deity' => 'none', 'prop' => 'diya', 'alert' => 'none'],
                                    ],
                                ], JSON_UNESCAPED_UNICODE),
                            ]],
                        ],
                    ]],
                ], 200);
            },
        ]);

        // Reject invalid non-YouTube URL cleanly
        $this->actingAs($admin)->postJson(route('admin.custom_reels.generate'), [
            'youtube_url' => 'https://example.com/not-youtube',
            'presenter'   => 'pandit',
            'language'    => 'gujarati',
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Convert any YouTube Short to Gujarati Vector Pandit script
        $res = $this->actingAs($admin)->postJson(route('admin.custom_reels.generate'), [
            'youtube_url' => 'https://www.youtube.com/shorts/Symiy2kiQNw',
            'presenter'   => 'pandit',
            'language'    => 'gujarati',
            'beats'       => 5,
        ]);
        $this->assertTrue((bool) $res->json('ok'), 'HTTP ' . $res->status() . ': ' . $res->getContent());
        $res->assertOk()->assertJsonPath('ok', true);

        $this->assertSame('https://www.youtube.com/watch?v=Symiy2kiQNw', $seenFileUri);
        $this->assertStringContainsString('GUJARATI script ONLY', $seenPrompt);
        $this->assertStringContainsString('one beat per point of the source video', $seenPrompt);   // beats video ke hisaab se, fixed nahi

        // Sirf YouTube link se — topic akela nahi chalega
        $this->actingAs($admin)->postJson(route('admin.custom_reels.generate'), [
            'topic'    => 'Ekadashi vrat ke niyam',
            'language' => 'hindi',
        ])->assertStatus(422);
        $this->assertSame('pandit', $res->json('script.presenter'));
        $this->assertSame('gujarati', $res->json('script.language'));
        $this->assertSame('warn', $res->json('script.beats.0.gesture'));
        $this->assertCount(5, $res->json('script.beats'));

        // English ab band hai (content sirf Hindi + Gujarati)
        $this->actingAs($admin)->postJson(route('admin.custom_reels.generate'), [
            'youtube_url' => 'https://youtu.be/Symiy2kiQNw',
            'presenter'   => 'pandit',
            'language'    => 'english',
            'beats'       => 5,
        ])->assertStatus(422);

        // Same YouTube video ko Gujarati me bhi
        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [['content' => ['parts' => [[
                    'text' => json_encode([
                        'title'    => '3 Zodiac Signs Caution End of 2026',
                        'caption'  => 'Watch these three signs carefully.',
                        'hashtags' => '#Astrology #Horoscope',
                        'beats'    => [
                            ['badge' => '⚠️ Warning', 'line1' => 'End of 2026 Alert', 'say' => 'Be very careful at the end of twenty twenty six if you belong to these three zodiac signs.', 'gesture' => 'warn'],
                            ['badge' => '♊ Gemini', 'line1' => 'Control Spending', 'say' => 'First sign is Gemini, avoid unnecessary expenses and blind financial trust right now.', 'gesture' => 'explain'],
                            ['badge' => '♏ Scorpio', 'line1' => 'Watch Your Words', 'say' => 'Second sign is Scorpio, stay calm at work and avoid family arguments.', 'gesture' => 'explain'],
                            ['badge' => '🙏 Remedy', 'line1' => 'Light Ghee Lamp', 'say' => 'Light a ghee lamp on Saturday evening and chant Om Namah Shivaya peacefully.', 'gesture' => 'namaste'],
                        ],
                    ]),
                ]]]]],
            ], 200),
        ]);

        $enRes = $this->actingAs($admin)->postJson(route('admin.custom_reels.generate'), [
            'youtube_url' => 'https://youtu.be/Symiy2kiQNw',
            'presenter'   => 'pandit',
            'language'    => 'gujarati',
            'beats'       => 5,
        ])->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('gujarati', $enRes->json('script.language'));
        $this->assertContains($enRes->json('script.palette'), \App\Services\ExplainerReelAiService::PALETTES);
    }

    public function test_custom_reels_voice_returns_lip_sync_envelope_from_pcm_wav(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin');

        // Build a valid 24kHz 16-bit mono WAV (0.5 sec speech tone + 0.5 sec silence)
        $sr = 24000;
        $pcm = '';
        for ($i = 0; $i < $sr / 2; $i++) {
            $pcm .= pack('s', (int) (8000 * sin(2 * M_PI * 220 * $i / $sr)));
        }
        $pcm .= str_repeat("\x00\x00", $sr / 2);
        $len = strlen($pcm);
        $wavHeader = 'RIFF' . pack('V', 36 + $len) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, $sr, $sr * 2, 2, 16) . 'data' . pack('V', $len);
        $rel = 'tts/' . sha1('env-test') . '.wav';
        Storage::disk('public')->put($rel, $wavHeader . $pcm);

        $this->mock(\App\Services\GeminiTtsService::class, function ($mock) use ($rel) {
            $mock->shouldReceive('speak')->once()->andReturn(['path' => $rel, 'seconds' => 1.0]);
            $mock->shouldReceive('engineOf')->once()->andReturn('edge');
        });

        $res = $this->actingAs($admin)->postJson(route('admin.custom_reels.voice'), [
            'language' => 'gujarati',
            'persona'  => 'sutradhar',
            'segments' => ['Pehla bhag', 'Bijo bhag'],
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('engine', 'edge');

        $env = $res->json('envelope');
        $this->assertIsArray($env);
        $this->assertGreaterThanOrEqual(18, count($env));
        $this->assertGreaterThan(50, $env[2]); // active tone -> mouth open
        $this->assertSame(0, end($env));       // trailing silence -> mouth closed
    }

    public function test_caption_split_keeps_devanagari_and_gujarati_letters_whole(): void
    {
        // "अ" = E0 A4 85, "અ" = E0 AA 85 — bina /u ke \R byte 0x85 par tod deta tha
        $raw = "वर्ष 2026 के अंत तक बड़ा बदलाव 🌟\nનવા વર્ષની અદભુત શરૂઆત\n\n#Rashifal #Jyotish";
        [$caption, $hashtags] = CustomReelController::splitCaptionAndHashtags($raw);

        $this->assertSame("वर्ष 2026 के अंत तक बड़ा बदलाव 🌟\nનવા વર્ષની અદભુત શરૂઆત", $caption);
        $this->assertSame('#Rashifal #Jyotish', $hashtags);
        $this->assertTrue(mb_check_encoding($caption, 'UTF-8'));

        [$title, $notes] = CustomReelController::splitTitleAndNotes("अंत का उपाय\n\nઅંત");
        $this->assertSame(['अंत का उपाय', 'અંત'], [$title, $notes]);
    }

    public function test_pandit_looks_cover_every_ai_scene_and_change_each_time(): void
    {
        config(['cache.default' => 'array']);
        $first = \App\Services\ExplainerReelAiService::nextLook();
        $this->assertSame($first + 1, \App\Services\ExplainerReelAiService::nextLook());

        // AI jo bhi scene de, uske liye background ki soochi ho
        $looks = file_get_contents(resource_path('views/admin/custom_reels/_pandit_looks.blade.php'));
        foreach (\App\Services\ExplainerReelAiService::SCENES as $scene) {
            $this->assertMatchesRegularExpression("/^\s+{$scene}:\s+\['{$scene}',/m", $looks);
        }

        $html = $this->actingAs($this->makeUser('admin'))->get(route('admin.pandit_studio.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="exBgs"', $html);
        $this->assertLessThan(strpos($html, 'window.PanditEngine = '), strpos($html, 'window.PanditLooks = '));   // looks pehle load ho
    }
}
