<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PostCardJob;
use App\Models\Part;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Services\FacebookService;
use Illuminate\Http\Request;

class FacebookController extends Controller
{
    public function __construct(private FacebookService $facebook)
    {
    }

    public function index()
    {
        $settings = [
            'fb_page_id'         => Setting::get('fb_page_id'),
            // Poora token page par kabhi nahi — sirf pehchaan ke liye masked
            'fb_page_token'      => Setting::mask(Setting::get('fb_page_token')),
            'fb_caption_suffix'  => Setting::get('fb_caption_suffix'),
            'fb_auto_enabled'    => Setting::get('fb_auto_enabled', '0'),
            'fb_post_type'       => Setting::get('fb_post_type', 'image'),
            'fb_auto_windows'    => json_decode((string) Setting::get('fb_auto_windows', '[]'), true) ?: [],
            'fb_auto_reply_enabled' => Setting::get('fb_auto_reply_enabled', '0'),
            'fb_also_story'      => Setting::get('fb_also_story', '0'),
            'fb_auto_reply_status'  => \Illuminate\Support\Facades\Cache::get('fb_auto_reply_status.' . auth()->id()),
        ];

        $storiesQuery = Story::with(['parts.cards'])->latest();
        if (! auth()->user()->isAdmin()) {
            $storiesQuery->where('user_id', auth()->id());
        }

        return view('admin.facebook.index', [
            'settings'   => $settings,
            'stories'    => $storiesQuery->get()->filter(fn (Story $s) => $s->targetsPlatform('facebook') && $s->type !== 'rashifal_daily_video')->values(), // sirf Facebook wale (video ke frames nahi — wo Rashifal page se post hota hai)
            'configured' => $this->facebook->isConfigured(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'fb_page_id'        => ['nullable', 'string', 'max:255'],
            'fb_page_token'     => ['nullable', 'string', 'max:1000'],
            'fb_caption_suffix' => ['nullable', 'string', 'max:1000'],
        ]);

        $clean = fn ($v) => $v !== null ? trim($v) : null;

        Setting::put('fb_page_id', $clean($data['fb_page_id'] ?? null));
        // Khaali chhoda = purana token rakho (page par token dikhta nahi); "hatao" tick = disconnect
        if ($request->boolean('fb_page_token_remove')) {
            Setting::put('fb_page_token', null);
        } elseif (filled($token = $clean($data['fb_page_token'] ?? null))) {
            Setting::put('fb_page_token', $token);
        }
        Setting::put('fb_caption_suffix', $data['fb_caption_suffix'] ?? null);
        Setting::put('fb_also_story', $request->boolean('fb_also_story') ? '1' : '0');

        // Comment auto-reply: OFF→ON par "since" = abhi (purane comments par dher saare reply na jaayein)
        $replyOn = $request->boolean('fb_auto_reply_enabled');
        if ($replyOn && Setting::get('fb_auto_reply_enabled', '0') !== '1') {
            Setting::put('fb_auto_reply_since', now()->toIso8601String());
        }
        Setting::put('fb_auto_reply_enabled', $replyOn ? '1' : '0');
        // 📂 Post type wise reply (Instagram ke saath shared)
        InstagramWebhookController::saveTypeReplies($request);

        return back()->with('success', 'Facebook settings saved.');
    }

    public function saveAutoPost(Request $request)
    {
        $data = $request->validate([
            'fb_post_type'          => ['nullable', 'in:image,reel,mix70,mix50'],
            'windows'               => ['nullable', 'array'],
            'windows.*.start'       => ['required', 'date_format:H:i'],
            'windows.*.end'         => ['required', 'date_format:H:i'],
            'windows.*.interval'    => ['required', 'integer', 'min:15', 'max:1440'],
        ]);

        $windows = collect($data['windows'] ?? [])
            ->map(fn ($w) => [
                'start'    => $w['start'],
                'end'      => $w['end'],
                'interval' => (int) $w['interval'],
            ])
            ->values()
            ->all();

        Setting::put('fb_auto_enabled', $request->boolean('fb_auto_enabled') ? '1' : '0');
        Setting::put('fb_post_type', $data['fb_post_type'] ?? 'image');
        Setting::put('fb_auto_windows', json_encode($windows));
        \App\Support\BestTime::saveFromRequest($request, auth()->id(), 'fb'); // 🎯 best time par post

        return back()->with('success', 'Facebook auto-post settings saved.');
    }

    public function test()
    {
        $result = $this->facebook->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function postCard(PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        try {
            $this->facebook->postPhoto($card);
        } catch (\Throwable $e) {
            return back()->with('error', 'Photo post nahi hua: ' . $e->getMessage());
        }

        return back()->with('success', 'Photo Facebook par post ho gayi. ✅');
    }

    public function postReel(PartCard $card)
    {
        $this->authorize('update', $card->part->story);

        try {
            $this->facebook->postReel($card);
        } catch (\Throwable $e) {
            return back()->with('error', 'Reel post nahi hua: ' . $e->getMessage());
        }

        return back()->with('success', 'Reel Facebook par post ho gaya. ✅');
    }

    public function postPart(Part $part)
    {
        $this->authorize('update', $part->story);

        return $this->bulk($part, 'image', 'photo');
    }

    public function postPartReels(Part $part)
    {
        $this->authorize('update', $part->story);

        return $this->bulk($part, 'reel', 'reel');
    }

    /**
     * Saare (abhi tak post na hue) cards background queue me. FB rapid-fire posting ko
     * spam maanta hai, isliye har agla card 15 sec baad; rate-limit aaye to job baaki
     * cards 2 ghante skip karta hai (card pending rehte hain — auto-post baad me utha lega).
     */
    private function bulk(Part $part, string $type, string $noun)
    {
        $part->load('cards');

        $pending = $part->cards->reject(fn (PartCard $c) => $c->isFbPosted())->values();
        foreach ($pending as $i => $card) {
            PostCardJob::dispatch($card->id, 'fb', $type)->delay(now()->addSeconds($i * 15));
        }

        if ($pending->isEmpty()) {
            return back()->with('success', "Is part ke saare {$noun}s pehle hi Facebook par post ho chuke hain. ✅");
        }

        return back()->with('success', "⏳ {$pending->count()} {$noun}(s) queue me daal diye — background me ek-ek karke Facebook par post honge. Thodi der baad page refresh karke status dekho.");
    }
}
