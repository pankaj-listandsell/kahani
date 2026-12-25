<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CardBusyException;
use App\Http\Controllers\Admin\Concerns\BuildsVoiceReels;
use App\Http\Controllers\Controller;
use App\Models\PartCard;
use App\Models\Setting;
use App\Models\Story;
use App\Services\RashifalLongAiService;
use App\Services\ReelMusic;
use App\Services\VarshphalService;
use App\Services\YoutubeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🎬 Long Rashifal — roz 2 video, har ek me sirf 1 rashi ka us din ka poora rashifal (6–7 min, 16:9).
 *
 * Ek story = ek video: type 'rashifal_long', category = rashifal ki tarikh, 1 part (body = JSON meta),
 * 1 card (thumbnail + caption + yt_status). MP4 = yt/week-{part}.mp4 (postWeekVideo wahi uthata hai).
 * Story draft + platforms [] — normal auto-post ise kabhi nahi chhuta; sirf `youtube:long-rashifal`
 * (ek din pehle 18:00 / 20:00, page par Auto ON ho to) ya page ka button bhejta hai.
 */
class RashifalLongController extends Controller
{
    use BuildsVoiceReels; // decodeDataUrl

    public const TYPE = 'rashifal_long';

    public const AUTO_KEY = 'rashi_long_auto';

    /** YouTube ki roz ki limit poori ho to auto is samay tak rukta hai. */
    public const RETRY_KEY = 'rashi_long_retry_at';

    /** slot => pichhle din kis samay upload ho */
    public const TIMES = [1 => '18:00', 2 => '20:00'];

    /** Is tarikh se Mesh+Vrishabh; roz agli 2 rashi, 6 din me poora chakkar. */
    private const CYCLE_START = '2026-12-25';

    /** @return array{1:int, 2:int} slot => rashi index */
    public static function rashisFor(string $date): array
    {
        $days = (int) round(Carbon::parse(self::CYCLE_START)->startOfDay()->diffInDays(Carbon::parse($date)->startOfDay(), false));
        $first = ((($days % 6) + 6) % 6) * 2;

        return [1 => $first, 2 => $first + 1];
    }

    /** Video ka kram-ank: roz 2 badhta hai. Rang / background / hook / layout / kram isi se ghoomte hain — lagatar video kabhi ek jaise nahi. */
    public static function serial(string $date, int $slot): int
    {
        $days = (int) round(Carbon::parse(self::CYCLE_START)->startOfDay()->diffInDays(Carbon::parse($date)->startOfDay(), false));

        return max(0, $days) * 2 + $slot - 1;
    }

    public static function meta(Story $story): array
    {
        return json_decode((string) $story->parts->first()?->body, true) ?: [];
    }

    public static function postAt(Story $story): Carbon
    {
        return Carbon::parse($story->category)->subDay()
            ->setTimeFromTimeString(self::TIMES[self::meta($story)['slot'] ?? 1] ?? self::TIMES[1]);
    }

    public static function mp4(Story $story): string
    {
        return 'yt/week-' . $story->parts->first()?->id . '.mp4';
    }

    public function index(YoutubeService $youtube)
    {
        $uid = auth()->id();
        $stories = Story::where('type', self::TYPE)->where('user_id', $uid)
            ->where('category', '>=', now()->subDays(7)->toDateString())
            ->with('parts.cards')->orderByDesc('category')->orderBy('id')->get();

        // Kaunse din ke kaunse slot ban chuke — page seedha pehle adhoore din par khulta hai
        $done = [];
        foreach ($stories as $s) {
            if ($s->parts->first()?->cards->first()?->yt_status === 'posted' || Storage::disk('public')->exists(self::mp4($s))) {
                $done[$s->category][] = (int) (self::meta($s)['slot'] ?? 1);
            }
        }
        for ($next = 1; count(array_unique($done[now()->addDays($next)->toDateString()] ?? [])) >= 2;) {
            $next++;
        }

        $toBytes = fn (string $v) => (int) $v * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][strtolower(substr(trim($v), -1))] ?? 1);
        $limits = array_filter([$toBytes(ini_get('upload_max_filesize')), $toBytes(ini_get('post_max_size'))]);

        return view('admin.rashifal.long', [
            'videos'  => $stories->map(function (Story $s) {
                $card = $s->parts->first()?->cards->first();
                $card?->failIfStuck('yt_status', 60);

                return [
                    'story' => $s, 'card' => $card, 'meta' => self::meta($s), 'at' => self::postAt($s),
                    'url'   => Storage::disk('public')->exists(self::mp4($s)) ? asset('storage/' . self::mp4($s)) . '?v=' . $s->updated_at?->timestamp : null,
                ];
            }),
            'auto'    => Setting::getFor($uid, self::AUTO_KEY, '0') === '1',
            'ytReady' => $youtube->forUser($uid)->isConfigured(),
            'names'   => VarshphalService::NAMES,
            'maxUpload' => $limits ? min($limits) : 0,
            'done'    => $done,
            'next'    => now()->addDays($next)->toDateString(),
            // Agle 8 din ka kram — page tarikh badalte hi rashi khud bharta hai
            'plan'    => collect(range(0, max(8, $next + 1)))->mapWithKeys(fn ($d) => [now()->addDays($d)->toDateString() => array_values(self::rashisFor(now()->addDays($d)->toDateString()))]),
        ]);
    }

    public function script(Request $request, RashifalLongAiService $ai)
    {
        $data = $request->validate([
            'date'     => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'rashi'    => ['required', 'integer', 'between:0,11'],
            'language' => ['required', 'in:gujarati,hindi'],
            'slot'     => ['required', 'integer', 'in:1,2'],
            'step'     => ['required', 'integer', 'between:1,3'],
            'draft'    => ['required_unless:step,1', 'array'],   // pichhle kadam ka jawab
            'draft.sections' => ['required_unless:step,1', 'array'],
        ]);
        @set_time_limit(600);

        try {
            $n = self::serial($data['date'], (int) $data['slot']);
            $recent = Story::where('type', self::TYPE)->where('user_id', auth()->id())->where('category', '!=', $data['date'])
                ->with('parts')->latest('id')->take(12)->get()->map(fn ($s) => self::meta($s)['hook'] ?? '')->filter()->values()->all();
            $facts = $ai->facts($data['date'], (int) $data['rashi'], $data['language'], auth()->id());
            $script = $ai->step((int) $data['step'], $facts, $data['language'], $n, $recent, $data['draft'] ?? []);
            unset($facts['daily']);

            return response()->json(['ok' => true, 'script' => $script, 'facts' => $facts, 'serial' => $n]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /** Ek section ki awaaz + har beat ka samay. */
    public function voice(Request $request, YoutubeService $youtube)
    {
        $data = $request->validate([
            'language' => ['required', 'in:gujarati,hindi'],
            'beats'    => ['required', 'array', 'min:1', 'max:8'],
            'beats.*'  => ['required', 'string', 'max:1200'],
            'edge'     => ['nullable', 'boolean'],   // is video me Edge ki awaaz lag chuki — baaki bhi usi me
        ]);
        @set_time_limit(300);

        try {
            return response()->json(['ok' => true] + $youtube->forUser(auth()->id())
                ->longSectionVoice(array_values($data['beats']), $data['language'], auth()->id(), (bool) ($data['edge'] ?? false)));
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Video chhote tukdon me aata hai (100+ MB ek request me kai server / Cloudflare nahi lete).
     * Tukda apni jagah (offset) par likha jaata hai — net atke to wahi tukda dobara bhejna surakshit.
     */
    public function chunk(Request $request)
    {
        $data = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'offset'    => ['required', 'integer', 'min:0', 'max:524288000'],
            'chunk'     => ['required', 'file', 'max:20480'],
        ]);
        $path = $this->chunkPath($data['upload_id']);
        @mkdir(dirname($path), 0775, true);
        if ((int) $data['offset'] === 0) {
            foreach (glob(dirname($path) . '/*.part') ?: [] as $old) {
                filemtime($old) < time() - 86400 && @unlink($old);
            }
        }

        $fh = fopen($path, 'c+b');
        fseek($fh, (int) $data['offset']);
        $ok = fwrite($fh, (string) file_get_contents($request->file('chunk')->getRealPath()));
        fclose($fh);

        return $ok === $request->file('chunk')->getSize()
            ? response()->json(['ok' => true])
            : response()->json(['ok' => false, 'error' => 'Server par video ka tukda nahi likha gaya — disk bhar gayi hogi.'], 500);
    }

    /** Naam me user id — koi doosre ka tukda nahi chhu sakta. */
    private function chunkPath(string $id): string
    {
        return storage_path('app/long-upload/' . auth()->id() . '-' . $id . '.part');
    }

    /** Browser ka bana video + awaaz → final MP4. Usi din + usi rashi / slot ka purana (jo gaya nahi) badal jaata hai. */
    public function save(Request $request, YoutubeService $youtube)
    {
        $data = $request->validate([
            'date'      => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'rashi'     => ['required', 'integer', 'between:0,11'],
            'slot'      => ['required', 'integer', 'in:1,2'],
            'language'  => ['required', 'in:gujarati,hindi'],
            'caption'   => ['required', 'string', 'max:4500'],
            'text'      => ['required', 'string', 'max:20000'],
            'thumbnail' => ['required', 'string'],
            'sections'  => ['required', 'json'], // [{label, duration, path}]
            'head'      => ['nullable', 'string', 'max:120'],
            'hook'      => ['nullable', 'string', 'max:300'],
            'upload_id' => ['required', 'uuid'],
            'size'      => ['required', 'integer', 'min:1'],
        ]);
        $raw = $this->chunkPath($data['upload_id']);
        if (! is_file($raw) || filesize($raw) !== (int) $data['size']) {
            return response()->json(['ok' => false, 'error' => 'Video poora nahi pahuncha — dobara save karo.'], 422);
        }
        @set_time_limit(900);

        $uid = auth()->id();
        $disk = Storage::disk('public');
        $old = fn (?int $except = null) => Story::where('type', self::TYPE)->where('user_id', $uid)->where('category', $data['date'])
            ->when($except, fn ($q) => $q->whereKeyNot($except))->with('parts.cards')->get()
            ->filter(fn (Story $s) => (self::meta($s)['slot'] ?? 0) === (int) $data['slot'] || (self::meta($s)['rashi'] ?? -1) === (int) $data['rashi']);
        $locked = fn ($list) => $list->first(fn ($s) => in_array($s->parts->first()?->cards->first()?->yt_status, ['posted', 'posting'], true));

        if ($locked($old())) {
            return response()->json(['ok' => false, 'error' => 'Is din ke is slot / rashi ka video YouTube par ja chuka hai (ya ja raha hai) — badla nahi.'], 422);
        }

        $sections = json_decode($data['sections'], true);
        $starts = $voices = $durs = [];
        $total = 0.0;
        foreach ((array) $sections as $i => $s) {
            $starts[$i] = round($total, 3);
            $durs[$i] = max(3.0, (float) ($s['duration'] ?? 0));
            $total += $durs[$i];
            $voices[] = ['path' => (string) ($s['path'] ?? ''), 'first' => $i];
        }
        $thumb = $this->decodeDataUrl($data['thumbnail']);
        if (count($durs) < 3 || ! $thumb) {
            return response()->json(['ok' => false, 'error' => 'Video ka timing ya thumbnail sahi nahi aaya.'], 422);
        }

        $story = null;
        $thumbPath = 'cards/' . Str::uuid() . '.' . $thumb['ext'];
        try {
            $disk->put($thumbPath, $thumb['binary']);
            $story = Story::create([
                'user_id' => $uid, 'type' => self::TYPE, 'category' => $data['date'], 'language' => $data['language'],
                'title'   => 'Long Rashifal ' . VarshphalService::RASHIS[$data['rashi']] . ' — ' . Carbon::parse($data['date'])->format('d M Y'),
                'status'  => 'draft', 'platforms' => [], 'tts_mode' => 'voice_music',
            ]);
            $part = $story->parts()->create([
                'sort_order' => 1, 'image_path' => $thumbPath,
                'body' => json_encode([
                    'kind' => 'long', 'rashi' => (int) $data['rashi'], 'slot' => (int) $data['slot'], 'seconds' => (int) round($total),
                    'head' => $data['head'] ?? '', 'hook' => $data['hook'] ?? '', 'chapters' => array_column($sections, 'label'),
                ], JSON_UNESCAPED_UNICODE),
            ]);
            $part->cards()->create([
                'sort_order' => 1, 'image_path' => $thumbPath, 'text' => $data['text'], 'yt_caption' => $data['caption'],
                'ig_status' => PartCard::SKIPPED, 'fb_status' => PartCard::SKIPPED,
            ]);

            $disk->makeDirectory('yt');
            $mp4 = "yt/week-{$part->id}.mp4";
            $youtube->forUser($uid)->muxWeekAudio(
                $raw, $disk->path($mp4), $total, $voices, $starts,
                ReelMusic::path($uid, 'yt_music'), true, array_slice($starts, 1),
                (string) Setting::getFor($uid, 'quiz_sfx_enabled', '1') !== '0'
            );
            $disk->put("yt/week-{$part->id}.json", json_encode(['durations' => $durs, 'voice' => true, 'prebuilt' => true, 'source' => 'browser']));

            $previous = $old($story->id);
            if ($locked($previous)) {
                throw new \RuntimeException('Isi beech purana video upload hone laga — naya save nahi kiya.');
            }
            $previous->each(fn (Story $s) => $this->wipe($s));
            @unlink($raw);

            return response()->json(['ok' => true, 'video_url' => asset('storage/' . $mp4), 'seconds' => round($total)]);
        } catch (\Throwable $e) {
            Log::error('Long Rashifal save fail', ['error' => $e->getMessage()]);
            $story ? $this->wipe($story->load('parts.cards')) : $disk->delete($thumbPath);

            return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** ⏰ Auto upload ON / OFF. */
    public function auto(Request $request)
    {
        $on = $request->validate(['on' => ['required', 'boolean']])['on'];
        Setting::putFor(auth()->id(), self::AUTO_KEY, $on ? '1' : '0');

        return response()->json(['ok' => true, 'on' => (bool) $on]);
    }

    /** ⬆ Abhi YouTube par bhejo (test, ya fail hone par dobara). */
    public function upload(Story $story, YoutubeService $youtube)
    {
        $this->ensureLong($story);
        $this->authorize('update', $story);

        try {
            $id = self::send($story, $youtube);

            return back()->with('success', "▶️ YouTube par upload ho gaya: https://youtu.be/{$id}");
        } catch (\Throwable $e) {
            return back()->with('error', 'YouTube par nahi gaya: ' . $e->getMessage());
        }
    }

    /** Button aur auto command dono yahin se bhejte hain. */
    public static function send(Story $story, YoutubeService $youtube): string
    {
        $story->loadMissing('parts.cards');
        $part = $story->parts->first();
        if ($part?->cards->first()?->yt_status === 'posted') {
            throw new CardBusyException('Ye video pehle hi YouTube par hai.');
        }
        if (! $part || ! Storage::disk('public')->exists(self::mp4($story))) {
            $msg = 'Video ki MP4 file nahi mili — Long Rashifal page se dobara banao.';
            $part?->cards->first()?->update(['yt_status' => 'failed', 'yt_error' => $msg]);
            throw new \RuntimeException($msg);
        }

        try {
            return $youtube->postWeekVideo($part->setRelation('story', $story));
        } catch (\Throwable $e) {
            if (! YoutubeService::isDailyLimit($e->getMessage())) {
                throw $e;
            }
            // Video ki galti nahi: 'failed' nahi, line me rakho — auto har ghante dobara try karega
            $msg = 'YouTube channel ki roz ki upload limit poori ho gayi (Shorts bhi isi me ginte hain).';
            $part->cards->first()->update(['yt_status' => null, 'yt_error' => $msg]);
            Setting::putFor($story->user_id, self::RETRY_KEY, now()->addHour()->toIso8601String());

            throw new \RuntimeException($msg . (Setting::getFor($story->user_id, self::AUTO_KEY, '0') === '1'
                ? ' Video line me hai — apne samay ke baad har ghante apne aap try hoga.'
                : ' Auto OFF hai — kuch ghante baad dobara bhejo, ya Auto ON karo.'), 0, $e);
        }
    }

    public function destroy(Story $story)
    {
        $this->ensureLong($story);
        $this->authorize('delete', $story);
        $this->wipe($story->load('parts.cards'));

        return back()->with('success', 'Long Rashifal video delete ho gaya.');
    }

    private function ensureLong(Story $story): void
    {
        abort_unless($story->type === self::TYPE, 404);
    }

    private function wipe(Story $story): void
    {
        foreach ($story->parts as $part) {
            Storage::disk('public')->delete(array_filter([$part->image_path, "yt/week-{$part->id}.mp4", "yt/week-{$part->id}.json"]));
        }
        $story->delete();
    }
}
