<?php

namespace Tests\Feature;

use App\Models\PartCard;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ToonKathaUpgradeTest extends TestCase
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

    private function adminUser(): User
    {
        return User::create([
            'name'     => 'Admin',
            'email'    => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role'     => 'admin',
        ]);
    }

    private function validPngBytes(int $w = 1200, int $h = 800): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 210, 120, 40));
        ob_start();
        imagepng($im);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    public function test_toon_index_shows_ai_cinematic_and_audio_controls(): void
    {
        $res = $this->actingAs($this->adminUser())->get(route('admin.toon.index'));

        $res->assertOk();
        $res->assertSee('value="ai_scene"', false);
        $res->assertSee('id="bgm"', false);
        $res->assertSee('id="sfx"', false);
    }

    public function test_toon_generate_ai_scene_and_two_step_translation_preserve_visuals(): void
    {
        config()->set('word_filter.ai', false);
        config()->set('services.gemini.key', '');
        config()->set('services.gemini.keys', 'test-gemini-key');
        config()->set('services.gemini.text_models', ['gemini-2.5-flash']);

        $hindiJson = json_encode([
            'title'         => 'हनुमान सिंदूर रहस्य',
            'subtitle'      => 'अटूट भक्ति कथा',
            'tag'           => 'दिव्य कथा',
            'theme'         => 'saffron',
            'persona'       => 'devotional',
            'image_query'   => 'glowing orange idol of Lord Hanuman in ancient Indian stone temple with golden oil lamps',
            'question_hook' => 'हनुमान जी को सिंदूर क्यों चढ़ाते हैं?',
            'hook'          => 'इसके पीछे छुपा गहरा रहस्य',
            'intro'         => 'क्या आपने सोचा है कि हनुमान जी को सिंदूर क्यों अर्पित किया जाता है?',
            'source'        => 'रामायण प्रसंग',
            'overview'      => 'इसके पीछे माता सीता और हनुमान जी की पवित्र कथा जुड़ी है।',
            'items'         => [
                [
                    'type'        => 'story',
                    'name'        => 'माता सीता का श्रृंगार',
                    'line'        => 'एक दिन माता सीता अपनी मांग में सिंदूर सजा रही थीं और हनुमान जी ने पूछा।',
                    'highlight'   => ['सिंदूर'],
                    'image_query' => 'Goddess Sita applying vermilion in palace courtyard warm morning sunbeams',
                    'camera'      => 'pan_left',
                    'effect'      => 'sparkles',
                ],
                [
                    'type'        => 'story',
                    'name'        => 'प्रभु राम की आयु',
                    'line'        => 'सीता जी ने कहा इससे प्रभु श्रीराम की आयु और मंगल बढ़ता है।',
                    'highlight'   => ['श्रीराम'],
                    'image_query' => 'Sita speaking serenely to devoted monkey warrior in golden royal chamber',
                    'camera'      => 'zoom_in',
                    'effect'      => 'rays',
                ],
                [
                    'type'        => 'story',
                    'name'        => 'संपूर्ण सिंदूर दर्शन',
                    'line'        => 'भक्ति भाव से हनुमान जी ने पूरे शरीर पर सिंदूर धारण कर लिया।',
                    'highlight'   => ['भक्ति'],
                    'image_query' => 'Lord Hanuman covered in glowing vermilion standing humbly with folded hands',
                    'camera'      => 'zoom_out',
                    'effect'      => 'embers',
                ],
            ],
            'moral'     => 'निस्वार्थ भक्ति हर मन को पावन बनाती है',
            'outro'     => 'कमेंट में जय श्रीराम लिखना न भूलें और बताएं यह कथा कैसी लगी।',
            'question'  => 'आपकी सबसे प्रिय राम कथा कौन सी है?',
            'caption'   => 'हनुमान जी के सिंदूर का दिव्य प्रसंग। 🙏',
            'hashtags'  => '#Hanuman #Ramayan #BhaktiKatha #Sanatan #Dharma',
        ], JSON_UNESCAPED_UNICODE);

        $gujJson = json_encode([
            'title'         => 'હનુમાન સિંદૂર રહસ્ય',
            'subtitle'      => 'અતૂટ ભક્તિ કથા',
            'tag'           => 'દિવ્ય કથા',
            'theme'         => 'night', // deliberately different to confirm source override
            'persona'       => 'sweet',
            'image_query'   => 'ignored',
            'question_hook' => 'હનુમાનજીને સિંદૂર કેમ ચઢાવવામાં આવે છે?',
            'hook'          => 'આ પાછળ છુપાયેલું ઊંડું રહસ્ય',
            'intro'         => 'શું તમે વિચાર્યું છે કે હનુમાનજીને સિંદૂર કેમ અર્પણ કરવામાં આવે છે?',
            'source'        => 'રામાયણ પ્રસંગ',
            'overview'      => 'આ પાછળ માતા સીતા અને હનુમાનજીની પવિત્ર કથા જોડાયેલી છે.',
            'items'         => [
                [
                    'type'      => 'story',
                    'name'      => 'માતા સીતાનો શણગાર',
                    'line'      => 'એક દિવસ માતા સીતા સિંદૂર લગાવી રહ્યા હતા અને હનુમાનજીએ કારણ પૂછ્યું.',
                    'highlight' => ['સિંદૂર'],
                    'camera'    => 'zoom_out',
                ],
                [
                    'type'      => 'story',
                    'name'      => 'પ્રભુ રામનું આયુષ્ય',
                    'line'      => 'સીતાજીએ કહ્યું કે આનાથી પ્રભુ શ્રીરામનું આયુષ્ય અને મંગળ વધે છે.',
                    'highlight' => ['શ્રીરામનું'],
                ],
                [
                    'type'      => 'story',
                    'name'      => 'સંપૂર્ણ સિંદૂર દર્શન',
                    'line'      => 'ભક્તિ ભાવથી હનુમાનજીએ સમગ્ર શરીર પર સિંદૂર ધારણ કરી લીધું.',
                    'highlight' => ['ભક્તિ'],
                ],
            ],
            'moral'     => 'નિઃસ્વાર્થ ભક્તિ દરેક મનને પાવન બનાવે છે',
            'outro'     => 'કમેન્ટમાં જય શ્રીરામ લખો અને જણાવો કે આ કથા કેવી લાગી.',
            'question'  => 'તમારી પ્રિય રામ કથા કઈ છે?',
            'caption'   => 'હનુમાનજીના સિંદૂરનો દિવ્ય પ્રસંગ. 🙏',
            'hashtags'  => '#Hanuman #Ramayan #GujaratiBhakti',
        ], JSON_UNESCAPED_UNICODE);

        $call = 0;
        Http::fake([
            'generativelanguage.googleapis.com/*' => function () use (&$call, $hindiJson, $gujJson) {
                $call++;

                return Http::response([
                    'candidates' => [['content' => ['parts' => [['text' => $call === 1 ? $hindiJson : $gujJson]]]]],
                ], 200);
            },
        ]);

        $user = $this->adminUser();

        $r1 = $this->actingAs($user)->postJson(route('admin.toon.generate'), [
            'topic'     => 'हनुमान जी को सिंदूर क्यों चढ़ाते हैं',
            'languages' => ['hindi'],
            'mode'      => 'ai_scene',
        ]);
        $this->assertTrue($r1->isOk(), 'generate failed: ' . $r1->getContent());

        $r1->assertJsonPath('ok', true);
        $r1->assertJsonPath('items.0.style', 'ai_scene');
        $r1->assertJsonPath('items.0.items.0.camera', 'pan_left');
        $this->assertGreaterThan(60, mb_strlen($r1->json('items.0.image_query')));

        $r2 = $this->actingAs($user)->postJson(route('admin.toon.generate'), [
            'topic'     => '',
            'languages' => ['gujarati'],
            'mode'      => 'ai_scene',
            'source'    => $r1->json('items.0'),
        ])->assertOk();

        $r2->assertJsonPath('ok', true);
        $r2->assertJsonPath('items.0.lang', 'gujarati');
        $r2->assertJsonPath('items.0.theme', 'saffron');
        $r2->assertJsonPath('items.0.items.0.camera', 'pan_left');
        $r2->assertJsonPath('items.0.items.0.image_query', $r1->json('items.0.items.0.image_query'));
    }

    public function test_toon_image_ai_uses_cloudflare_and_crops_to_requested_ratio(): void
    {
        Storage::fake('public');
        config()->set('services.cloudflare.account_id', 'cf-acc-1');
        config()->set('services.cloudflare.token', 'cf-tok-1');
        config()->set('services.cloudflare.image_model', '@cf/black-forest-labs/flux-1-schnell');

        $png = $this->validPngBytes(1024, 1024);
        Http::fake([
            'api.cloudflare.com/*' => fn (Request $req) => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);

        $user = $this->adminUser();

        $res916 = $this->actingAs($user)->postJson(route('admin.toon.image.ai'), [
            'subject' => 'ancient golden Indian Shiva temple at twilight mist',
            'ratio'   => '9:16',
        ])->assertOk();

        $res916->assertJsonPath('ok', true)->assertJsonPath('provider', 'cloudflare');
        $info916 = getimagesizefromstring(Storage::disk('public')->get($res916->json('path')));
        $this->assertSame([720, 1280], [$info916[0], $info916[1]]);

        $res11 = $this->actingAs($user)->postJson(route('admin.toon.image.ai'), [
            'subject' => 'glowing brass diya lamp and lotus flowers',
            'ratio'   => '1:1',
        ])->assertOk();

        $info11 = getimagesizefromstring(Storage::disk('public')->get($res11->json('path')));
        $this->assertSame([768, 768], [$info11[0], $info11[1]]);
    }

    public function test_toon_save_uses_mux_timeline_with_bgm_and_whoosh_sfx(): void
    {
        Storage::fake('public');
        config()->set('services.cloudflare.account_id', '');
        config()->set('services.cloudflare.token', '');
        config()->set('services.gemini.key', '');
        config()->set('services.gemini.keys', '');

        $audioPath = 'tts/' . sha1('toon-voice') . '.wav';
        Storage::disk('public')->put($audioPath, 'RIFFfakewav');

        $videoFile = UploadedFile::fake()->create('toon.mp4', 25, 'video/mp4');
        $coverDataUrl = 'data:image/png;base64,' . base64_encode($this->validPngBytes(720, 1280));

        // Ensure ImageService fallback skips external network if any and uses canvas cover
        Http::fake(['*' => Http::response('', 500)]);

        $capturedCmd = null;
        Process::fake(function ($process) use (&$capturedCmd) {
            $capturedCmd = $process->command;
            $outAbs = end($capturedCmd);
            @mkdir(dirname($outAbs), 0777, true);
            file_put_contents($outAbs, str_repeat('M', 15000));

            return Process::result('ok');
        });

        $res = $this->actingAs($this->adminUser())->post(route('admin.toon.save'), [
            'video'    => $videoFile,
            'cover'    => $coverDataUrl,
            'audio'    => $audioPath,
            'lead'     => 1.0,
            'duration' => 18.5,
            'starts'   => json_encode([0.0, 3.2, 7.8, 12.4]),
            'bgm'      => 'inspiration',
            'sfx'      => '1',
            'language' => 'hindi',
            'title'    => 'हनुमान सिंदूर रहस्य',
            'text'     => 'कथा का पाठ',
            'caption'  => 'जय श्रीराम',
            'hashtags' => '#Bhakti',
        ]);

        $this->assertTrue($res->isOk(), 'save failed: ' . $res->getContent());
        $this->assertNotNull($capturedCmd);
        $joined = implode(' ', array_map('strval', $capturedCmd));
        $this->assertStringContainsString('inspiration.mp3', $joined);
        $this->assertStringContainsString('sidechaincompress', $joined);
        $this->assertStringContainsString('anoisesrc', $joined);
        $this->assertSame(1, PartCard::count());
    }
}
