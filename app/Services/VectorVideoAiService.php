<?php

namespace App\Services;

use App\Support\VectorVideo;

/**
 * 🎨 Vector Video ki script — Gemini, fail ho to Pollinations ({@see ShayariStudioAiService::callAi}).
 *
 * Shlok AI nahi likhta ({@see VectorVideo::DEITIES} → verses). AI sirf: subtitle, jaikara (intro), outro ki 2 line,
 * outro me bolne wali baat aur post caption.
 */
class VectorVideoAiService extends ShayariStudioAiService
{
    /**
     * @return array render ke liye script (title, subtitle, verse, outro, say[3], caption)
     * @throws \RuntimeException
     */
    public function forVideo(string $deity, string $occasion, string $verseKey, string $language): array
    {
        $d = VectorVideo::deity($deity);
        if (! $d || ! VectorVideo::hasOccasion($deity, $occasion) || ! VectorVideo::hasVerse($deity, $verseKey)) {
            throw new \RuntimeException('Kirdaar / mauka / shlok sahi nahi.');
        }
        $o = $d['occasions'][$occasion];
        [$label, $l1, $l2] = VectorVideo::verse($deity, $verseKey, $language);

        $intro = $language === 'gujarati' ? VectorVideo::toGujarati($d['intro']) : $d['intro'];
        $raw = $this->askVideo($this->videoPrompt($d, $o, $l1 . ' ' . $l2, $intro, $language), $language);
        $t = fn ($v, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))), 0, $max);

        $subtitle = VectorVideo::bare($t($raw['subtitle'] ?? '', 24));

        return [
            'deity'      => $deity,
            'occasion'   => $occasion,
            'verse'      => $verseKey,
            'language'   => $language,
            'title'      => $d['title'][$language],
            'subtitle'   => $subtitle !== '' ? '॥ ' . $subtitle . ' ॥' : '',
            'verse_label'=> '॥ ' . $label . ' ॥',
            'lines'      => [$l1, $l2],
            'outro_top'  => $t($raw['outro_top'] ?? '', 22),
            'outro_main' => $t($raw['outro_main'] ?? '', 34),
            'closing'    => $d['closing'][$language],
            'say_intro'  => $t($raw['say_intro'] ?? '', 90),
            'say_verse'  => $l1 . "\n" . $l2,
            'say_outro'  => $t($raw['say_outro'] ?? '', 200),
            'caption'    => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($raw['caption'] ?? ''))), 0, 150), // emoji rehne do
        ];
    }

    protected function videoPrompt(array $d, array $o, string $verse, string $intro, string $language): string
    {
        $lang = $language === 'gujarati'
            ? 'GUJARATI — saare shabd sirf ગુજરાતી લિપિ me. Hindi / देवनागरी akshar BILKUL nahi (bhagwan, din aur tyohar ke naam bhi ગુજરાતી lipi me, jaise મંગળવાર, ગણપતિ, મહાદેવ)'
            : 'HINDI (देवनागरी लिपि) — saral bolchaal ki Hindi';

        return <<<TXT
        Tum Instagram/Facebook bhakti Reels (20-30 second) ke liye chhoti script likhte ho. Video me {$d['name']} ka animated chitra hai,
        beech me "{$d['source']}" se ye pankti dikhti aur boli jaati hai (ise mat badlo, mat likho):
        "{$verse}"

        Mauka: {$o['label']} — {$o['brief']}

        Niyam:
        - Bhasha: {$lang}. Shraddha bhari, apnapan wali, chhoti lines.
        - Sirf {$d['name']} ki baat — kisi aur bhagwan ya dharm ke baare me tulna / tippani nahi.
        - Koi chamatkar / guarantee / "100% kaam hoga" nahi. Bimari ka ilaaj ya dawai chhodne jaisi baat BILKUL nahi. "mana jaata hai", "shraddha se" jaisi bhasha.
        - Emoji sirf caption me.

        Sirf ye JSON lautao:
        {
          "subtitle": "mauke ka chhota naam, jaise '{$o['label']}' ka bhasha me roop (max 20 akshar, ॥ mat lagao)",
          "say_intro": "shuru ka jaikara — 1 chhota vakya, jaise '{$intro}' (max 60 akshar)",
          "outro_top": "outro ki pehli chhoti line (max 16 akshar)",
          "outro_main": "outro ki mukhya line — prerna (max 28 akshar)",
          "say_outro": "outro me bolne wali 1-2 vakya — prerna + 'video parivaar ko share karein' jaisi baat (max 160 akshar)",
          "caption": "post caption ki pehli line, 1-2 emoji (max 110 akshar)"
        }
        TXT;
    }

    /** AI se JSON; adhoora / galat lipi ho to dobara (3 baar tak). */
    protected function askVideo(string $prompt, string $language): array
    {
        $keys = ['subtitle', 'say_intro', 'outro_top', 'outro_main', 'say_outro'];
        $ok = fn (array $r) => collect($keys)->every(fn ($k) => trim((string) ($r[$k] ?? '')) !== '');
        $rightScript = function (array $r) use ($language, $keys) {
            $all = implode(' ', array_map(fn ($k) => (string) ($r[$k] ?? ''), array_merge($keys, ['caption'])));
            // Sirf akshar ginna — "।" (danda) dono lipiyon me chalta hai
            $deva = preg_match_all('/[\x{0900}-\x{0963}\x{0966}-\x{097F}]/u', $all);
            $guj = preg_match_all('/[\x{0A80}-\x{0AFF}]/u', $all);

            return $language === 'gujarati' ? $guj > 20 && $deva <= 2 : $deva > 20 && $guj === 0;
        };

        $raw = [];
        $note = '';
        for ($try = 0; $try < 3; $try++) {
            $raw = $this->decodeObject($this->callAi($prompt . $note));
            if ($ok($raw) && $rightScript($raw)) {
                return $raw;
            }
            $note = "\n\nPICHHLA JAWAB REJECT HUA: " . ($ok($raw) ? 'galat lipi.' : 'JSON adhoora tha (saari keys zaroori).')
                . ($language === 'gujarati' ? ' SAARE shabd sirf GUJARATI LIPI (ગુજરાતી) me — ek bhi Hindi / Devanagari akshar nahi.' : ' Poora JSON, sahi lipi me.');
        }

        throw new \RuntimeException($ok($raw)
            ? 'AI ne galat lipi me likha — dobara "Script banao" dabao.'
            : 'AI ki script adhoori aayi — dobara "Script banao" dabao.');
    }
}
