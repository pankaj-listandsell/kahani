<?php

namespace App\Support;

use App\Models\PartCard;
use Illuminate\Support\Facades\Storage;

/**
 * 🎬 Pehle se bani hui reel (jaise Varshphal kundli video — browser me animation + AI voice).
 *
 * Card ki image_path "cards/vp-….jpg" (cover) ho aur uske bagal me "cards/vp-….mp4" ho,
 * to IG / FB / YouTube card→reel conversion ki jagah seedha wahi MP4 bhejte hain.
 * cards/ me isliye ki media:prune cards/ ko kabhi nahi chhoota (reels/ aur videos/ saaf hote hain).
 */
class PrebuiltReel
{
    public const PREFIX = 'cards/vp-';

    /** Storage-relative MP4 path, ya null agar ye card prebuilt-video wala nahi. */
    public static function path(?PartCard $card): ?string
    {
        $mp4 = self::siblingMp4($card?->image_path);

        return $mp4 && Storage::disk('public')->exists($mp4) ? $mp4 : null;
    }

    public static function is(?PartCard $card): bool
    {
        return self::path($card) !== null;
    }

    /** cards/vp-xyz.jpg → cards/vp-xyz.mp4 (sirf vp- wale cards ke liye). */
    public static function siblingMp4(?string $imagePath): ?string
    {
        if (! $imagePath || ! str_starts_with($imagePath, self::PREFIX)) {
            return null;
        }

        return preg_replace('/\.[a-z0-9]+$/i', '.mp4', $imagePath);
    }
}
