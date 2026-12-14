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
        $res->assertSee('value="storybook_2d"', false);
        $res->assertSee('value="storybook"', false);
        $res->assertSee('value="ai_scene"', false);
        $res->assertSee('id="bgm"', false);
        $res->assertSee('id="sfx"', false);
        $res->assertSee('id="cta"', false);   // 💬 Ant me Comment / Share button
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

        $capturedPrompts = [];
        $png = $this->validPngBytes(1024, 1024);
        Http::fake([
            'api.cloudflare.com/*' => function (Request $req) use (&$capturedPrompts, $png) {
                $capturedPrompts[] = (string) ($req->data()['prompt'] ?? '');

                return Http::response($png, 200, ['Content-Type' => 'image/png']);
            },
        ]);

        $user = $this->adminUser();

        $res916 = $this->actingAs($user)->postJson(route('admin.toon.image.ai'), [
            'subject' => 'ancient golden Indian Shiva temple at twilight mist',
            'ratio'   => '9:16',
            'style'   => 'storybook',
        ])->assertOk();

        $res916->assertJsonPath('ok', true)->assertJsonPath('provider', 'cloudflare');
        $this->assertStringContainsString('2D Indian folk storybook vector illustration', $capturedPrompts[0] ?? '');
        $info916 = getimagesizefromstring(Storage::disk('public')->get($res916->json('path')));
        $this->assertSame([720, 1280], [$info916[0], $info916[1]]);

        $res11 = $this->actingAs($user)->postJson(route('admin.toon.image.ai'), [
            'subject' => 'glowing brass diya lamp and lotus flowers',
            'ratio'   => '1:1',
        ])->assertOk();

        $info11 = getimagesizefromstring(Storage::disk('public')->get($res11->json('path')));
        $this->assertSame([768, 768], [$info11[0], $info11[1]]);
    }

    public function test_toon_generate_storybook_preserves_ambient_and_art_style(): void
    {
        config()->set('word_filter.ai', false);
        config()->set('services.gemini.key', '');
        config()->set('services.gemini.keys', 'test-gemini-key');
        config()->set('services.gemini.text_models', ['gemini-2.5-flash']);

        $hindiJson = json_encode([
            'title'         => 'पीपल और शनि देव',
            'subtitle'      => 'पिप्पलाद की कथा',
            'tag'           => 'शिव पुराण',
            'theme'         => 'night',
            'persona'       => 'dadi',
            'image_query'   => 'young Indian girl holding glowing brass lantern near ancient sacred Peepal tree at night',
            'question_hook' => 'रात को पीपल के पास भूत?',
            'hook'          => 'इसके पीछे छुपा पावन रहस्य',
            'intro'         => 'दादी, रात में उस पीपल के पेड़ के अंदर से रोशनी क्यों आती है?',
            'source'        => 'शिव पुराण',
            'overview'      => 'बेटा, वह भूत नहीं बल्कि मुनि पिप्पलाद की भक्ति की कथा है।',
            'items'         => [
                [
                    'type'        => 'story',
                    'name'        => 'पिप्पलाद',
                    'line'        => 'बालक पिप्पलाद ने उसी पीपल वृक्ष के नीचे कठोर तपस्या की।',
                    'highlight'   => ['पिप्पलाद'],
                    'image_query' => 'young Indian sage boy meditating under glowing Peepal tree in deep blue starry night',
                    'camera'      => 'zoom_in',
                    'ambient'     => 'leaves',
                ],
                [
                    'type'        => 'story',
                    'name'        => 'शनि देव',
                    'line'        => 'शनि देव ने प्रसन्न होकर सोलह वर्ष तक रक्षा का वरदान दिया।',
                    'highlight'   => ['वरदान'],
                    'image_query' => 'blue-skinned Lord Shani Dev in golden crown standing with folded hands before young sage',
                    'camera'      => 'zoom_out',
                    'ambient'     => 'fireflies',
                ],
                [
                    'type'        => 'upay',
                    'name'        => 'स्मरण',
                    'line'        => 'शनिवार को पीपल के नीचे दीपक जलाना शुभ माना जाता है।',
                    'highlight'   => ['दीपक'],
                    'points'      => ['शनिवार को दीप जलाएं', 'वृक्ष को प्रणाम करें'],
                    'image_query' => 'warm glowing clay diya lamp placed at the base of giant Peepal tree roots',
                    'camera'      => 'pan_left',
                    'ambient'     => 'embers',
                ],
            ],
            'moral'     => 'पीपल को डर से नहीं श्रद्धा से देखें',
            'outro'     => 'कमेंट में हर हर महादेव लिखें और बताएं यह कथा कैसी लगी।',
            'question'  => 'क्या आप पीपल की पूजा करते हैं?',
            'caption'   => 'पीपल वृक्ष की पावन कथा। 🙏',
            'hashtags'  => '#Peepal #ShaniDev #Bhakti',
        ], JSON_UNESCAPED_UNICODE);

        $gujJson = json_encode([
            'title'         => 'પીપળો અને શનિ દેવ',
            'subtitle'      => 'પિપ્પલાદની કથા',
            'tag'           => 'શિવ પુરાણ',
            'theme'         => 'saffron',
            'persona'       => 'veer',
            'image_query'   => 'ignored',
            'question_hook' => 'રાત્રે પીપળા પાસે ભૂત?',
            'hook'          => 'આ પાછળનું પવિત્ર રહસ્ય',
            'intro'         => 'દાદી, રાત્રે પેલા પીપળાના વૃક્ષ પાસે પ્રકાશ કેમ દેખાય છે?',
            'source'        => 'શિવ પુરાણ',
            'overview'      => 'બેટા, એ ભૂત નથી પરંતુ મુનિ પિપ્પલાદની ભક્તિની કથા છે.',
            'items'         => [
                [
                    'type'      => 'story',
                    'name'      => 'પિપ્પલાદ',
                    'line'      => 'બાળક પિપ્પલાદે તે જ પીપળાના વૃક્ષ નીચે કઠોર તપસ્યા કરી.',
                    'highlight' => ['પિપ્પલાદે'],
                    'ambient'   => 'embers',
                ],
                [
                    'type'      => 'story',
                    'name'      => 'શનિ દેવ',
                    'line'      => 'શનિ દેવે પ્રસન્ન થઈને સોળ વર્ષ સુધી રક્ષાનું વરદાન આપ્યું.',
                    'highlight' => ['વરદાન'],
                ],
                [
                    'type'      => 'upay',
                    'name'      => 'સ્મરણ',
                    'line'      => 'શનિવારે પીપળા નીચે દીવો પ્રગટાવવો શુભ માનવામાં આવે છે.',
                    'highlight' => ['દીવો'],
                    'points'    => ['શનિવારે દીવો કરો', 'વૃક્ષને પ્રણામ કરો'],
                ],
            ],
            'moral'     => 'પીપળાને ડરથી નહીં શ્રદ્ધાથી જુઓ',
            'outro'     => 'કમેન્ટમાં હર હર મહાદેવ લખો અને જણાવો કે આ કથા કેવી લાગી.',
            'question'  => 'શું તમે પીપળાની પૂજા કરો છો?',
            'caption'   => 'પીપળાના વૃક્ષની પાવન કથા. 🙏',
            'hashtags'  => '#Peepal #ShaniDev #GujaratiBhakti',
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
            'topic'     => 'रात को पीपल के पास भूत?',
            'languages' => ['hindi'],
            'mode'      => 'storybook',
        ])->assertOk();

        $r1->assertJsonPath('items.0.style', 'storybook');
        $r1->assertJsonPath('items.0.items.0.ambient', 'leaves');
        $r1->assertJsonPath('items.0.items.1.ambient', 'fireflies');

        $r2 = $this->actingAs($user)->postJson(route('admin.toon.generate'), [
            'topic'     => '',
            'languages' => ['gujarati'],
            'mode'      => 'storybook',
            'source'    => $r1->json('items.0'),
        ])->assertOk();

        $r2->assertJsonPath('items.0.style', 'storybook');
        $r2->assertJsonPath('items.0.theme', 'night');
        $r2->assertJsonPath('items.0.items.0.ambient', 'leaves');
        $r2->assertJsonPath('items.0.items.1.ambient', 'fireflies');
    }

    public function test_toon_generate_cutout_storybook_preserves_choreography(): void
    {
        config()->set('word_filter.ai', false);
        config()->set('services.gemini.key', '');
        config()->set('services.gemini.keys', 'test-gemini-key');
        config()->set('services.gemini.text_models', ['gemini-2.5-flash']);

        $hindiJson = json_encode([
            'title'         => 'पीपल और शनि देव',
            'subtitle'      => 'पिप्पलाद की कथा',
            'tag'           => 'शिव पुराण',
            'theme'         => 'night',
            'stage'         => 'peepal_night',
            'persona'       => 'dadi',
            'question_hook' => 'रात को पीपल के पास भूत?',
            'hook'          => 'इसके पीछे छुपा पावन रहस्य',
            'intro'         => 'दादी, रात में उस पीपल के पेड़ के अंदर कौन देख रहा है?',
            'source'        => 'शिव पुराण',
            'overview'      => 'बेटा, वह भूत नहीं बल्कि मुनि पिप्पलाद की पवित्र कथा है।',
            'items'         => [
                [
                    'type'      => 'story',
                    'stage'     => 'peepal_night',
                    'cast'      => ['owl'],
                    'pose'      => 'curious',
                    'focus'     => 'top_hollow',
                    'prop'      => 'none',
                    'ambient'   => 'fireflies',
                    'name'      => '',
                    'line'      => 'पेड़ के खोखले में चमकीली आंखें एक नन्हे उल्लू की थीं।',
                    'highlight' => ['उल्लू'],
                    'badges'    => [],
                ],
                [
                    'type'      => 'story',
                    'stage'     => 'peepal_night',
                    'cast'      => ['pippalad', 'shani_dev'],
                    'actions'   => ['pippalad' => 'meditate', 'Shani Dev' => 'pray'],   // AI ke kachche naam — key par aane chahiye
                    'pose'      => 'meditate',
                    'speaker'   => 'shani_dev',
                    'say'       => 'वरदान मांगो मुनि',
                    'object'    => 'shivling',
                    'focus'     => 'center',
                    'prop'      => 'diya',
                    'ambient'   => 'leaves',
                    'name'      => 'पिप्पलाद',
                    'line'      => 'मुनि पिप्पलाद के तप से शनि देव ने रक्षा का वचन दिया।',
                    'highlight' => ['पिप्पलाद'],
                    'badges'    => ['गाधि', 'कौशिक', 'पिप्पलाद'],
                ],
                [
                    'type'      => 'upay',
                    'stage'     => 'peepal_night',
                    'cast'      => ['dadi', 'girl'],
                    'pose'      => 'explain',
                    'focus'     => 'top_hollow',   // khokhle me koi nahi → center
                    'prop'      => 'diya',
                    'ambient'   => 'embers',
                    'name'      => 'स्मरण',
                    'line'      => 'शनिवार को पीपल के नीचे दीपक जलाना शुभ माना जाता है।',
                    'highlight' => ['दीपक'],
                    'points'    => ['शनिवार को दीप जलाएं', 'वृक्ष को प्रणाम करें'],
                    'badges'    => [],
                ],
            ],
            'moral'     => 'पीपल को डर से नहीं श्रद्धा से देखें',
            'outro'     => 'कमेंट में हर हर महादेव लिखें और यह कथा कैसी लगी बताएं।',
            'question'  => 'क्या आप पीपल की पूजा करते हैं?',
            'caption'   => 'पीपल वृक्ष की पावन कथा। 🙏',
            'hashtags'  => '#Peepal #ShaniDev #Bhakti',
        ], JSON_UNESCAPED_UNICODE);

        $gujJson = json_encode([
            'title'         => 'પીપળો અને શનિ દેવ',
            'subtitle'      => 'પિપ્પલાદની કથા',
            'tag'           => 'શિવ પુરાણ',
            'theme'         => 'saffron',
            'stage'         => 'forest',
            'persona'       => 'veer',
            'question_hook' => 'રાત્રે પીપળા પાસે ભૂત?',
            'hook'          => 'આ પાછળનું પવિત્ર રહસ્ય',
            'intro'         => 'દાદી, રાત્રે પેલા પીપળાના વૃક્ષની અંદર કોણ જોઈ રહ્યું છે?',
            'source'        => 'શિવ પુરાણ',
            'overview'      => 'બેટા, એ ભૂત નથી પરંતુ મુનિ પિપ્પલાદની પવિત્ર કથા છે.',
            'items'         => [
                [
                    'type'      => 'story',
                    'stage'     => 'forest',
                    'cast'      => ['girl'],
                    'focus'     => 'wide',
                    'name'      => '',
                    'line'      => 'વૃક્ષની બખોલમાં ચમકતી આંખો એક નાનકડા ઘુવડની હતી.',
                    'highlight' => ['ઘુવડની'],
                ],
                [
                    'type'      => 'story',
                    'name'      => 'પિપ્પલાદ',
                    'say'       => 'વરદાન માંગો મુનિ',
                    'line'      => 'મુનિ પિપ્પલાદની તપસ્યાથી શનિ દેવે રક્ષાનું વચન આપ્યું.',
                    'highlight' => ['પિપ્પલાદની'],
                    'badges'    => ['ગાધિ', 'કૌશિક', 'પિપ્પલાદ'],
                ],
                [
                    'type'      => 'upay',
                    'name'      => 'સ્મરણ',
                    'line'      => 'શનિવારે પીપળા નીચે દીવો પ્રગટાવવો શુભ માનવામાં આવે છે.',
                    'highlight' => ['દીવો'],
                    'points'    => ['શનિવારે દીવો કરો', 'વૃક્ષને પ્રણામ કરો'],
                ],
            ],
            'moral'     => 'પીપળાને ડરથી નહીં શ્રદ્ધાથી જુઓ',
            'outro'     => 'કમેન્ટમાં હર હર મહાદેવ લખો અને આ કથા કેવી લાગી તે જણાવો.',
            'question'  => 'શું તમે પીપળાની પૂજા કરો છો?',
            'caption'   => 'પીપળાના વૃક્ષની પાવન કથા. 🙏',
            'hashtags'  => '#Peepal #ShaniDev #GujaratiBhakti',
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
            'topic'     => 'रात को पीपल के पास भूत?',
            'languages' => ['hindi'],
            'mode'      => 'storybook_2d',
        ])->assertOk();

        $r1->assertJsonPath('items.0.style', 'storybook_2d');
        $r1->assertJsonPath('items.0.stage', 'peepal_night');
        $r1->assertJsonPath('items.0.items.0.focus', 'top_hollow');
        $r1->assertJsonPath('items.0.items.1.cast.0', 'rishi');
        $r1->assertJsonPath('items.0.items.1.cast.1', 'shani');
        $r1->assertJsonPath('items.0.items.1.actions.rishi', 'meditate');
        $r1->assertJsonPath('items.0.items.1.actions.shani', 'pray');
        $r1->assertJsonPath('items.0.items.1.speaker', 'shani');
        $r1->assertJsonPath('items.0.items.1.object', 'shivling');
        $r1->assertJsonPath('items.0.items.1.badges.0', 'गाधि');
        // Naam AI ne nahi diya → line ke pehle shabd, par screen par nahi (hide_badge)
        $r1->assertJsonPath('items.0.items.0.hide_badge', true);
        $this->assertNotSame('', $r1->json('items.0.items.0.name'));
        $this->assertArrayNotHasKey('hide_badge', $r1->json('items.0.items.1'));
        // Khokhle ka close-up sirf ullu / aankhon ke saath
        $r1->assertJsonPath('items.0.items.2.focus', 'center');
        $r1->assertJsonPath('items.0.items.2.actions.dadi', 'explain');

        $r2 = $this->actingAs($user)->postJson(route('admin.toon.generate'), [
            'topic'     => '',
            'languages' => ['gujarati'],
            'mode'      => 'storybook_2d',
            'source'    => $r1->json('items.0'),
        ])->assertOk();

        $r2->assertJsonPath('items.0.style', 'storybook_2d');
        $r2->assertJsonPath('items.0.stage', 'peepal_night');
        $r2->assertJsonPath('items.0.items.0.focus', 'top_hollow');
        $r2->assertJsonPath('items.0.items.0.cast.0', 'owl');
        $r2->assertJsonPath('items.0.items.1.actions.shani', 'pray');
        $r2->assertJsonPath('items.0.items.1.object', 'shivling');
        $r2->assertJsonPath('items.0.items.1.say', 'વરદાન માંગો મુનિ');
    }

    public function test_cutout_actor_names_resolve_by_whole_word(): void
    {
        $ai = app(\App\Services\ViralStudioAiService::class);
        $resolve = new \ReflectionMethod($ai, 'resolveCutoutActorKey');
        $resolve->setAccessible(true);

        $cases = [
            'hanuman'            => 'hanuman',
            'Hanuman Ji'         => 'hanuman',
            'lord_shiva'         => 'shiv',
            'narad_muni'         => 'narad',      // "muni" (rishi) se pehle khud ki key
            'maa'                => 'mother',     // pehle "maa" durga ban jaati thi
            'parvati_mata'       => 'parvati',
            'lakshmi-devi'       => 'lakshmi',
            'raja harishchandra' => 'king',       // "hari" (vishnu) ka tukda nahi
            'woman'              => 'lady',       // "man" ka tukda nahi
            'bhakt_prahlad'      => 'boy',
            'demon_king_ravan'   => 'asura',
            'grand mother'       => 'dadi',
            'pippalad'           => 'rishi',
            'person'             => null,         // "son" ka tukda nahi → koi galat kirdaar nahi
            ''                   => null,
        ];
        foreach ($cases as $raw => $want) {
            $this->assertSame($want, $resolve->invoke($ai, (string) $raw), "cast naam: [{$raw}]");
        }
    }

    public function test_every_cutout_cast_key_has_a_vector_character(): void
    {
        // 🎭 engine kirdaar public/images/deities/<key>.svg se banata hai (ullu / aankhen / shishu canvas par)
        $index = \App\Services\ViralStudioAiService::storyCast();
        foreach (array_diff(\App\Services\ViralStudioAiService::CUTOUT_CAST, ['owl', 'hollow_eyes', 'baby_glow']) as $key) {
            $this->assertArrayHasKey($key, $index, "index.json me kirdaar nahi: {$key} (node resources/deities/build-deities.cjs)");
            $this->assertFileExists(public_path("images/deities/{$key}.svg"));
            foreach (['sit', 'carry'] as $variant) {
                if (! empty($index[$key][$variant])) {
                    $this->assertFileExists(public_path("images/deities/{$key}_{$variant}.svg"));
                }
            }
        }
        // Dhyan (meditate) aur haath ki vastu (laalten / lota) inhi roopon par tiki hai
        $this->assertNotEmpty($index['rishi']['sit'] ?? null);
        $this->assertNotEmpty($index['girl']['carry'] ?? null);
        // Asura "log" nahi — 📜 Katha ke AI prompt (deity | human) me nahi jaata
        $this->assertSame('other', $index['asura']['type']);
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
            $c = $process->command;
            $outAbs = end($c);
            @mkdir(dirname($outAbs), 0777, true);
            file_put_contents($outAbs, str_repeat('M', 15000));
            if (str_contains(implode(' ', array_map('strval', $c)), 'amix=')) {
                $capturedCmd = $c;
            }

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
