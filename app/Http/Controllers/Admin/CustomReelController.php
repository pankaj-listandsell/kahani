<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartCard;
use App\Models\Story;
use App\Support\PrebuiltReel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🎞️ Admin Video Vault — sirf Admin ke liye private reel gallery.
 * Koi bhi custom/AI video yahan store hoti hai: 1-click MP4/Cover download,
 * Caption aur Hashtags copy, ya nayi custom reel upload. Regular users ko nahi dikhta.
 */
class CustomReelController extends Controller
{
    public const TYPE = 'custom_reel';

    public function index()
    {
        $cards = PartCard::query()
            ->whereHas('part.story', fn ($q) => $q->where('type', self::TYPE))
            ->latest('id')
            ->get()
            ->map(function (PartCard $card) {
                $mp4 = PrebuiltReel::path($card);
                [$title, $notes] = self::splitTitleAndNotes((string) $card->text);
                [$caption, $hashtags] = self::splitCaptionAndHashtags((string) $card->ig_caption);

                return [
                    'card'       => $card,
                    'title'      => $title,
                    'notes'      => $notes,
                    'caption'    => $caption,
                    'hashtags'   => $hashtags,
                    'full_post'  => trim((string) $card->ig_caption),
                    'video_url'  => $mp4 ? asset('storage/' . $mp4) . '?v=' . $card->updated_at?->timestamp : null,
                    'cover_url'  => $card->image_path && Storage::disk('public')->exists($card->image_path)
                        ? asset('storage/' . $card->image_path) . '?v=' . $card->updated_at?->timestamp
                        : null,
                    'size_mb'    => $mp4 ? round(Storage::disk('public')->size($mp4) / 1048576, 2) : null,
                ];
            });

        return view('admin.custom_reels.index', ['reels' => $cards]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => ['required', 'string', 'max:180'],
            'video'    => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm', 'max:204800'],
            'cover'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'caption'  => ['nullable', 'string', 'max:2000'],
            'hashtags' => ['nullable', 'string', 'max:1000'],
            'notes'    => ['nullable', 'string', 'max:1000'],
        ]);

        $disk = Storage::disk('public');
        $disk->makeDirectory('cards');

        $base = PrebuiltReel::PREFIX . 'custom-' . Str::uuid();
        $mp4 = $base . '.mp4';
        $jpg = $base . '.jpg';

        $disk->putFileAs(dirname($mp4), $request->file('video'), basename($mp4));

        if ($request->hasFile('cover')) {
            $disk->putFileAs(dirname($jpg), $request->file('cover'), basename($jpg));
        } else {
            // Auto-extract frame from uploaded video as cover JPG
            $ffmpeg = config('services.ffmpeg.path', 'ffmpeg');
            Process::timeout(60)->run([
                $ffmpeg, '-y', '-ss', '1.0', '-i', $disk->path($mp4), '-vframes', '1', '-q:v', '2', $disk->path($jpg),
            ]);
            if (! $disk->exists($jpg)) {
                $jpg = null;
            }
        }

        $card = $this->createVaultCard(
            userId: auth()->id(),
            title: $data['title'],
            coverPath: $jpg ?: $mp4,
            caption: $data['caption'] ?? '',
            hashtags: $data['hashtags'] ?? '',
            notes: $data['notes'] ?? '',
        );

        return redirect()->route('admin.custom_reels.index')->with('success', "Video \"{$data['title']}\" Vault me save ho gayi (#{$card->id}).");
    }

    public function update(Request $request, PartCard $card)
    {
        $this->ensureVaultCard($card);

        $data = $request->validate([
            'title'    => ['required', 'string', 'max:180'],
            'caption'  => ['nullable', 'string', 'max:2000'],
            'hashtags' => ['nullable', 'string', 'max:1000'],
        ]);

        [, $notes] = self::splitTitleAndNotes((string) $card->text);
        $card->update([
            'text'       => self::buildCardText($data['title'], $notes),
            'ig_caption' => self::buildFullCaption($data['caption'] ?? '', $data['hashtags'] ?? ''),
        ]);

        return back()->with('success', 'Caption aur hashtags update ho gaye.');
    }

    public function downloadVideo(PartCard $card)
    {
        $this->ensureVaultCard($card);
        $mp4 = PrebuiltReel::path($card);
        abort_unless($mp4, 404, 'Video file nahi mili.');

        [$title] = self::splitTitleAndNotes((string) $card->text);
        $slug = Str::slug($title) ?: 'reel-' . $card->id;

        return Storage::disk('public')->download($mp4, $slug . '.mp4');
    }

    public function downloadCover(PartCard $card)
    {
        $this->ensureVaultCard($card);
        abort_unless($card->image_path && Storage::disk('public')->exists($card->image_path), 404, 'Cover image nahi mili.');

        [$title] = self::splitTitleAndNotes((string) $card->text);
        $slug = Str::slug($title) ?: 'cover-' . $card->id;

        return Storage::disk('public')->download($card->image_path, $slug . '-cover.jpg');
    }

    public function destroy(PartCard $card)
    {
        $this->ensureVaultCard($card);
        $disk = Storage::disk('public');

        if ($card->image_path) {
            $disk->delete($card->image_path);
        }
        if ($mp4 = PrebuiltReel::siblingMp4($card->image_path)) {
            $disk->delete($mp4);
        }
        $card->delete();

        return back()->with('success', 'Video Vault se delete ho gayi.');
    }

    /** Programmatically register a finished reel in the Admin Video Vault. */
    public static function registerVaultReel(
        int $userId,
        string $title,
        string $mp4Path,
        string $coverPath,
        string $caption = '',
        string $hashtags = '',
        string $notes = '',
    ): PartCard {
        return app(self::class)->createVaultCard($userId, $title, $coverPath, $caption, $hashtags, $notes);
    }

    private function createVaultCard(
        int $userId,
        string $title,
        string $coverPath,
        string $caption,
        string $hashtags,
        string $notes,
    ): PartCard {
        $story = Story::firstOrCreate(
            ['user_id' => $userId, 'type' => self::TYPE, 'language' => 'hindi', 'category' => 'Admin Vault'],
            ['title' => 'Admin Video Vault', 'status' => 'draft', 'tts_mode' => 'voice']
        );
        $part = $story->parts()->orderBy('sort_order')->first()
            ?? $story->parts()->create(['sort_order' => 1, 'body' => 'Admin Video Vault']);

        return $part->cards()->create([
            'sort_order' => (int) $part->cards()->max('sort_order') + 1,
            'image_path' => $coverPath,
            'text'       => self::buildCardText($title, $notes),
            'ig_caption' => self::buildFullCaption($caption, $hashtags),
        ]);
    }

    private function ensureVaultCard(PartCard $card): void
    {
        $card->loadMissing('part.story');
        abort_unless($card->part?->story?->type === self::TYPE, 404);
    }

    private static function buildCardText(string $title, string $notes): string
    {
        $t = trim($title);
        $n = trim($notes);

        return $n !== '' ? $t . "\n\n" . $n : $t;
    }

    private static function buildFullCaption(string $caption, string $hashtags): ?string
    {
        $c = trim($caption);
        $h = trim($hashtags);
        $joined = trim($c . ($c !== '' && $h !== '' ? "\n\n" : '') . $h);

        return $joined !== '' ? mb_substr($joined, 0, 2200) : null;
    }

    /** @return array{0:string, 1:string} */
    public static function splitTitleAndNotes(string $raw): array
    {
        $parts = preg_split('/\R{2,}/', trim($raw), 2);

        return [trim((string) ($parts[0] ?? 'Custom Reel')), trim((string) ($parts[1] ?? ''))];
    }

    /** @return array{0:string, 1:string} */
    public static function splitCaptionAndHashtags(string $raw): array
    {
        $lines = preg_split('/\R/', trim($raw)) ?: [];
        $hashLines = [];
        $bodyLines = [];
        foreach ($lines as $ln) {
            $trim = trim($ln);
            if ($trim !== '' && preg_match('/^(#\S+\s*)+$/u', $trim)) {
                $hashLines[] = $trim;
            } else {
                $bodyLines[] = $ln;
            }
        }

        return [trim(implode("\n", $bodyLines)), trim(implode(' ', $hashLines))];
    }
}
