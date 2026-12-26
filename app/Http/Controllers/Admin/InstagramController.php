<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PostCardJob;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Services\AiCaptionService;
use App\Services\InstagramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class InstagramController extends Controller
{
    public function __construct(private InstagramService $instagram)
    {
    }

    /**
     * Card ki saved caption laao (modal me dikhane ke liye).
     */
    public function getCaption(PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        return response()->json(['caption' => $card->ig_caption]);
    }

    /** Instagram ki content-publishing limit (X / 50 aaj) — AJAX se load hoti hai. */
    public function limit()
    {
        return response()->json($this->instagram->publishingLimit());
    }

    /**
     * AI se caption + hashtags generate karke card par save karo.
     */
    public function generateCaption(PartCard $card, AiCaptionService $ai)
    {
        $this->authorize('update', $card->part->story);

        try {
            $caption = $ai->forCard($card);
            $card->update(['ig_caption' => $caption]);

            return response()->json(['ok' => true, 'caption' => $caption]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Haath se edit ki hui caption save karo (khaali = default caption use hogi).
     */
    public function saveCaption(Request $request, PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:2200'], // IG caption limit
        ]);

        $card->update(['ig_caption' => $data['caption'] !== '' ? $data['caption'] : null]);

        return response()->json(['ok' => true]);
    }

    public function index()
    {
        $settings = [
            'ig_user_id'        => Setting::get('ig_user_id'),
            // Poora token page par kabhi nahi — sirf pehchaan ke liye masked
            'ig_access_token'   => Setting::mask(Setting::get('ig_access_token')),
            'ig_token_refreshed_at' => Setting::get('ig_token_refreshed_at'),
            'scheduler_last_run'    => \Illuminate\Support\Facades\Cache::get('scheduler:last_run'),
            'ig_caption_suffix' => Setting::get('ig_caption_suffix'),
            'ig_collaborators'  => Setting::get('ig_collaborators'),
            'public_base_url'   => Setting::get('public_base_url'),
            'ig_auto_enabled'   => Setting::get('ig_auto_enabled', '0'),
            'ig_post_type'      => Setting::get('ig_post_type', 'image'),
            'ig_also_story'          => Setting::get('ig_also_story', '0'),
            'ig_auto_windows'        => json_decode((string) Setting::get('ig_auto_windows', '[]'), true) ?: [],
            'ig_reel_music'          => Setting::get('ig_reel_music'),
            'ig_auto_reply_enabled'  => Setting::get('ig_auto_reply_enabled', '0'),
            'ig_auto_reply_option_template' => Setting::get('ig_auto_reply_option_template', InstagramWebhookController::DEFAULT_OPTION_REPLIES),
            'ig_auto_reply_template'        => Setting::get('ig_auto_reply_template', InstagramWebhookController::DEFAULT_REPLIES),
            'ig_judge_enabled'              => Setting::get('ig_judge_enabled', '0'),
            'ig_correct_reply_template'     => Setting::get('ig_correct_reply_template', InstagramWebhookController::DEFAULT_CORRECT_REPLIES),
            'ig_wrong_reply_template'       => Setting::get('ig_wrong_reply_template', InstagramWebhookController::DEFAULT_WRONG_REPLIES),
            'ig_auto_dm_enabled'            => Setting::get('ig_auto_dm_enabled', '0'),
            'ig_auto_dm_template'           => Setting::get('ig_auto_dm_template', InstagramWebhookController::DEFAULT_DMS),
            'ig_keyword_dm_enabled'         => Setting::get('ig_keyword_dm_enabled', '0'),
            'ig_keyword_dm_rules'           => Setting::get('ig_keyword_dm_rules'),
            'ig_all_dm_enabled'             => Setting::get('ig_all_dm_enabled', '0'),
            'ig_all_dm_template'            => Setting::get('ig_all_dm_template'),
            'ig_rashi_reply_enabled'        => Setting::get('ig_rashi_reply_enabled', '0'),
            'ig_rashi_dm_enabled'           => Setting::get('ig_rashi_dm_enabled', '1'),
            'ig_rashi_reply_link'           => Setting::get('ig_rashi_reply_link', '1'),
            'ig_rashi_last'                 => \Illuminate\Support\Facades\Cache::get('ig_rashi_last_reply.' . auth()->id()),
            'ig_rashi_url'                  => Setting::get('ig_rashi_url', InstagramWebhookController::DEFAULT_RASHI_URL),
            'ig_rashi_reply_template'       => Setting::get('ig_rashi_reply_template', InstagramWebhookController::DEFAULT_RASHI_REPLIES),
            'ig_rashi_dm_template'          => Setting::get('ig_rashi_dm_template', InstagramWebhookController::DEFAULT_RASHI_DMS),
            'tts_audio_mode'         => Setting::get('tts_audio_mode', 'music'),
            'tts_voice'              => Setting::get('tts_voice', 'Kore'),
            'tts_configured'         => \App\Support\GeminiClient::hasKeys(),
        ];

        // Link OFF hai aur saved reply ki saari lines me link hai → wo skip hongi; box me
        // wahi dikhao jo asal me jaayega (bina link wale default)
        if ($settings['ig_rashi_reply_link'] !== '1') {
            $noLink = array_filter(preg_split('/\R/u', (string) $settings['ig_rashi_reply_template']),
                fn ($l) => trim($l) !== '' && ! str_contains($l, '{url}') && ! preg_match('#https?://#i', $l));
            if (! $noLink) {
                $settings['ig_rashi_reply_template'] = InstagramWebhookController::DEFAULT_RASHI_REPLIES_NO_LINK;
            }
        }

        $storiesQuery = Story::with(['parts.cards'])->latest();

        // Regular user sirf apni stories post kar sake
        if (! auth()->user()->isAdmin()) {
            $storiesQuery->where('user_id', auth()->id());
        }

        // Sirf Instagram wali stories (YouTube Shorts / Saptahik video ke frames nahi)
        $stories = $storiesQuery->get()->filter(fn (Story $s) => $s->targetsPlatform('instagram'))->values();

        return view('admin.instagram.index', [
            'settings'   => $settings,
            'stories'    => $stories,
            'configured' => $this->instagram->isConfigured(),
        ]);
    }

    /**
     * Saved access token pura dikhao (copy karne ke liye) — sirf login password sahi hone par.
     * Token page ke HTML me kabhi nahi aata; yahin se JSON me aata hai.
     */
    public function revealToken(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->input('password'), (string) $request->user()->password)) {
            return response()->json(['ok' => false, 'error' => 'Password galat hai.'], 422);
        }

        $token = Setting::get('ig_access_token');
        if (! filled($token)) {
            return response()->json(['ok' => false, 'error' => 'Koi token saved nahi hai.'], 404);
        }

        return response()->json(['ok' => true, 'token' => $token])
            ->header('Cache-Control', 'no-store');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'ig_user_id'             => ['nullable', 'string', 'max:255'],
            'ig_access_token'        => ['nullable', 'string', 'max:1000'],
            'ig_caption_suffix'      => ['nullable', 'string', 'max:1000'],
            'ig_collaborators'       => ['nullable', 'string', 'max:255'],
            'public_base_url'        => ['nullable', 'url:https', 'max:255'],
            'ig_auto_reply_enabled'  => ['nullable', 'boolean'],
            'ig_auto_reply_option_template' => ['nullable', 'string', 'max:2000'],
            'ig_auto_reply_template'        => ['nullable', 'string', 'max:2000'],
            'ig_judge_enabled'              => ['nullable', 'boolean'],
            'ig_correct_reply_template'     => ['nullable', 'string', 'max:2000'],
            'ig_wrong_reply_template'       => ['nullable', 'string', 'max:2000'],
            'ig_auto_dm_enabled'            => ['nullable', 'boolean'],
            'ig_auto_dm_template'           => ['nullable', 'string', 'max:3000'],
            'ig_keyword_dm_enabled'         => ['nullable', 'boolean'],
            'ig_keyword_dm_rules'           => ['nullable', 'string', 'max:5000'],
            'ig_all_dm_enabled'             => ['nullable', 'boolean'],
            'ig_all_dm_template'            => ['nullable', 'string', 'max:3000'],
            'ig_rashi_reply_enabled'        => ['nullable', 'boolean'],
            'ig_rashi_dm_enabled'           => ['nullable', 'boolean'],
            'ig_rashi_reply_link'           => ['nullable', 'boolean'],
            'ig_rashi_url'                  => ['nullable', 'url', 'max:500'],
            'ig_rashi_reply_template'       => ['nullable', 'string', 'max:2000'],
            'ig_rashi_dm_template'          => ['nullable', 'string', 'max:3000'],
        ]);

        // Copy-paste me aksar aage/peeche space ya newline aa jaate hain — hata do
        $clean = fn ($v) => $v !== null ? trim($v) : null;

        Setting::put('ig_user_id', $clean($data['ig_user_id'] ?? null));
        // Khaali chhoda = purana token rakho (page par token dikhta nahi); "hatao" tick = disconnect
        if ($request->boolean('ig_access_token_remove')) {
            Setting::put('ig_access_token', null);
            \App\Support\IgTokenAlert::clear(auth()->id());
        } elseif (filled($token = $clean($data['ig_access_token'] ?? null))) {
            Setting::put('ig_access_token', $token);
            \App\Support\IgTokenAlert::clear(auth()->id());   // naya token = purani chetavni hatao (agli jaanch phir dekhegi)
            // Naya token = abhi-abhi bana (60 din); refresh 48 ghante baad se shuru (IG 24h se purana token hi refresh karta hai)
            Setting::put('ig_token_refreshed_at', now()->toIso8601String());
        }
        Setting::put('ig_caption_suffix', $data['ig_caption_suffix'] ?? null);
        Setting::put('ig_collaborators', $clean($data['ig_collaborators'] ?? null));
        // Tunnel / apna domain (https) — media yahin se jaaye, third-party temp hosts par nahi (FB bhi yahi use karta hai)
        Setting::put('public_base_url', ($u = $clean($data['public_base_url'] ?? null)) ? rtrim($u, '/') : null);
        Setting::put('ig_auto_reply_enabled', $request->boolean('ig_auto_reply_enabled') ? '1' : '0');
        // Khaali chhoda to default messages hi jaate hain (webhook khud fallback karta hai)
        Setting::put('ig_auto_reply_option_template', $clean($data['ig_auto_reply_option_template'] ?? null));
        Setting::put('ig_auto_reply_template', $clean($data['ig_auto_reply_template'] ?? null));

        // Quiz reel par A/B/C/D comment → sahi ya galat wala reply
        Setting::put('ig_judge_enabled', $request->boolean('ig_judge_enabled') ? '1' : '0');
        Setting::put('ig_correct_reply_template', $clean($data['ig_correct_reply_template'] ?? null));
        Setting::put('ig_wrong_reply_template', $clean($data['ig_wrong_reply_template'] ?? null));

        // Comment karne wale ko DM — sahi jawab, aur/ya keyword (LINK, STORY…) par message
        Setting::put('ig_auto_dm_enabled', $request->boolean('ig_auto_dm_enabled') ? '1' : '0');
        Setting::put('ig_auto_dm_template', $clean($data['ig_auto_dm_template'] ?? null));
        Setting::put('ig_keyword_dm_enabled', $request->boolean('ig_keyword_dm_enabled') ? '1' : '0');
        Setting::put('ig_keyword_dm_rules', $clean($data['ig_keyword_dm_rules'] ?? null));
        Setting::put('ig_all_dm_enabled', $request->boolean('ig_all_dm_enabled') ? '1' : '0');
        Setting::put('ig_all_dm_template', $clean($data['ig_all_dm_template'] ?? null));

        // 🔮 Rashi comment → reply + DM me rashifal link
        Setting::put('ig_rashi_reply_enabled', $request->boolean('ig_rashi_reply_enabled') ? '1' : '0');
        Setting::put('ig_rashi_dm_enabled', $request->boolean('ig_rashi_dm_enabled') ? '1' : '0');
        Setting::put('ig_rashi_reply_link', $request->boolean('ig_rashi_reply_link') ? '1' : '0');
        Setting::put('ig_rashi_url', $clean($data['ig_rashi_url'] ?? null));
        Setting::put('ig_rashi_reply_template', $clean($data['ig_rashi_reply_template'] ?? null));
        Setting::put('ig_rashi_dm_template', $clean($data['ig_rashi_dm_template'] ?? null));

        // 📂 Post type wise reply (Facebook ke saath shared)
        InstagramWebhookController::saveTypeReplies($request);

        return back()->with('success', 'Instagram settings saved.');
    }

    /**
     * Auto-post settings (enable, post type, time windows) save karo.
     */
    public function saveAutoPost(Request $request)
    {
        $data = $request->validate([
            'ig_post_type'          => ['nullable', 'in:image,reel,mix70,mix50'],
            'tts_audio_mode'        => ['nullable', 'in:music,voice,voice_music'],
            'tts_voice'             => ['nullable', 'string', 'max:50'],
            'windows'               => ['nullable', 'array'],
            'windows.*.start'       => ['required', 'date_format:H:i'],
            'windows.*.end'         => ['required', 'date_format:H:i'],
            'windows.*.interval'    => ['required', 'integer', 'min:5', 'max:1440'],
        ]);

        $windows = collect($data['windows'] ?? [])
            ->map(fn ($w) => [
                'start'    => $w['start'],
                'end'      => $w['end'],
                'interval' => (int) $w['interval'],
            ])
            ->values()
            ->all();

        Setting::put('ig_auto_enabled', $request->boolean('ig_auto_enabled') ? '1' : '0');
        Setting::put('ig_post_type', $data['ig_post_type'] ?? 'image');
        Setting::put('ig_also_story', $request->boolean('ig_also_story') ? '1' : '0');
        Setting::put('ig_auto_windows', json_encode($windows));
        \App\Support\BestTime::saveFromRequest($request, auth()->id(), 'ig'); // 🎯 best time par post

        // Voice-over (shared IG + YouTube ke beech)
        $prevVoice = Setting::get('tts_voice');
        Setting::put('tts_audio_mode', $data['tts_audio_mode'] ?? 'music');
        Setting::put('tts_voice', $data['tts_voice'] ?? null);
        if (($data['tts_voice'] ?? null) !== $prevVoice) {
            (new \App\Services\GeminiTtsService())->clearCache();
            $this->instagram->clearReelCache();
        }

        return back()->with('success', 'Auto-post settings saved.');
    }

    public function test(Request $request)
    {
        $result = $this->instagram->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Reel ke liye default music (mp3) upload karo — sabhi reels par bajega.
     */
    public function saveReelMusic(Request $request)
    {
        $request->validate([
            'reel_music' => ['required', 'file', 'mimes:mp3,m4a,aac,wav,ogg', 'max:20480'],
        ]);

        // Purana music hata do
        if ($old = Setting::get('ig_reel_music')) {
            Storage::disk('public')->delete($old);
        }

        $path = $request->file('reel_music')->store('audio', 'public');
        Setting::put('ig_reel_music', $path);

        // Purani cached reel videos delete — taaki naya music lag jaye
        $this->instagram->clearReelCache();

        return back()->with('success', 'Reel music save ho gaya. 🎵');
    }

    /**
     * Reel music hata do.
     */
    public function removeReelMusic(Request $request)
    {
        if ($old = Setting::get('ig_reel_music')) {
            Storage::disk('public')->delete($old);
        }
        Setting::put('ig_reel_music', null);
        $this->instagram->clearReelCache();

        return back()->with('success', 'Reel music hata diya.');
    }

    /**
     * Ek card ko Instagram par post karo (turant, seedhe).
     */
    public function postCard(PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        try {
            $this->instagram->postCard($card);
        } catch (\Throwable $e) {
            return back()->with('error', 'Card post nahi hua: ' . $e->getMessage());
        }

        return back()->with('success', 'Card Instagram par post ho gaya. ✅');
    }

    /**
     * Ek card ko REEL (video) ki tarah post karo (turant, seedhe).
     */
    public function postReel(PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        try {
            $this->instagram->postReel($card);
        } catch (\Throwable $e) {
            return back()->with('error', 'Reel post nahi hua: ' . $e->getMessage());
        }

        return back()->with('success', 'Reel Instagram par post ho gaya. ✅');
    }

    /**
     * Ek part ke saare cards ko IMAGE posts (alag-alag) ki tarah bhejo.
     */
    public function postPart(Part $part)
    {
        $this->authorize('update', $part->story);

        return $this->bulk($part, 'image', 'card');
    }

    /**
     * Ek part ke saare cards ko REELS (alag-alag) ki tarah bhejo.
     */
    public function postPartReels(Part $part)
    {
        $this->authorize('update', $part->story);

        return $this->bulk($part, 'reel', 'reel');
    }

    /**
     * Ek part ke saare cards (jinke paas abhi caption nahi) me AI caption add karo.
     * Ek hi caption poore part ke liye banti hai — fast aur consistent.
     */
    public function generatePartCaptions(Part $part, AiCaptionService $ai)
    {
        $this->authorize('update', $part->story);
        $part->load('cards');

        // Jo post ho chuke ya jinke paas pehle se caption hai, unhe chhod do
        $targets = $part->cards->filter(
            fn (PartCard $c) => blank($c->ig_caption) && ! $c->isPosted()
        );

        if ($targets->isEmpty()) {
            return back()->with('success', 'Sabhi cards ke paas pehle se caption hai. 👍');
        }

        try {
            $caption = $ai->forCard($targets->first(), true);
        } catch (\Throwable $e) {
            return back()->with('error', 'Caption nahi bani: ' . $e->getMessage());
        }

        foreach ($targets as $card) {
            $card->update(['ig_caption' => $caption]);
        }

        return back()->with('success', $targets->count() . ' card(s) me AI caption add ho gaya. ✨ (chahein to har card me alag edit kar sakte hain.)');
    }

    /**
     * Saare (abhi tak post na hue) cards background queue me — request turant khatam,
     * worker ek-ek karke reel banata + post karta hai.
     */
    private function bulk(Part $part, string $type, string $noun)
    {
        $part->load('cards');

        $pending = $part->cards->reject(fn (PartCard $c) => $c->isPosted())->values();
        foreach ($pending as $card) {
            PostCardJob::dispatch($card->id, 'ig', $type);
        }

        if ($pending->isEmpty()) {
            return back()->with('success', "Is part ke saare {$noun}s pehle hi Instagram par post ho chuke hain. ✅");
        }

        return back()->with('success', "⏳ {$pending->count()} {$noun}(s) queue me daal diye — background me ek-ek karke Instagram par post honge. Thodi der baad page refresh karke status dekho.");
    }
}
