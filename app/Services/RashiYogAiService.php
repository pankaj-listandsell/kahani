<?php

namespace App\Services;

use App\Support\RashiYog;

/**
 * 🪐 Rashi Yog Video ki script (Hindi / Gujarati) — Gemini, fail ho to Pollinations ({@see ShayariStudioAiService::callAi}).
 *
 * Kahani: hook → yog (achhi khabar) → dikkat (kaunsa grah, kya sambhalna) → 1-2 saral upay → Follow.
 * "mix" topic: hook → 3 kshetra (har ek apne theme me) → 1 upay → Follow.
 * Grah ki taarikhein sirf {@see RashiYog::gocharFacts()} se — AI ko apni taraf se taarikh likhna mana.
 */
class RashiYogAiService extends ShayariStudioAiService
{
    /**
     * @return array script — engine ka format (scenes[{role, theme, lines, say, …}])
     * @throws \RuntimeException
     */
    public function forPair(string $rashi, string $topic, string $language): array
    {
        if (! isset(RashiYog::RASHIS[$rashi], RashiYog::TOPICS[$topic])) {
            throw new \RuntimeException('Rashi / topic list me nahi hai.');
        }
        $raw = $this->askYog($this->yogPrompt($rashi, $topic, $language), $topic, $language);

        return $this->buildYog($raw, $rashi, $topic, $language);
    }

    // -----------------------------------------------------------------------------------------------

    protected function yogPrompt(string $rashi, string $topic, string $language): string
    {
        [$latin, $hiName] = RashiYog::RASHIS[$rashi];
        [, , $about, $houses, $grahs] = RashiYog::TOPICS[$topic];
        $lord = RashiYog::GRAHS[RashiYog::RASHIS[$rashi][3]][0];
        $guj = $language === 'gujarati';
        $lang = $guj
            ? 'GUJARATI — saare shabd sirf ગુજરાતી લિપિ me (jaise: મેષ રાશિ, લગ્ન યોગ, જૂન પછી). Hindi / देवनागरी akshar BILKUL nahi — rashi, grah, mahine ke naam bhi Gujarati lipi me (શનિ, ગુરુ, જાન્યુઆરી)'
            : 'HINDI (देवनागरी लिपि) — saral bolchaal ki Hindi';
        $whenEx = $guj ? 'જૂન પછી' : 'जून के बाद';
        $monthEx = $guj ? 'જૂન' : 'जून';
        $facts = '- ' . implode("\n- ", RashiYog::gocharFacts($rashi));
        $hint = $houses ? 'Is topic ke bhaav: ' . implode(', ', $houses) . '. Khaas grah: ' . implode(', ', array_map(fn ($g) => RashiYog::GRAHS[$g][0], $grahs)) . '.' : '';
        $grahKeys = implode('|', array_keys(RashiYog::GRAHS));
        $icons = implode("\n", array_map(fn ($k, $v) => "  {$k} = {$v}", array_keys(RashiYog::UPAY_ICONS), RashiYog::UPAY_ICONS));
        $iconKeys = implode('|', array_keys(RashiYog::UPAY_ICONS));
        $areaKeys = implode('|', RashiYog::AREAS);

        $shape = $topic === 'mix'
            ? <<<TXT
          "areas": [
            {"topic": "{$areaKeys} me se ek", "mood": "good ya care", "line1": "kshetra + baat (max 24 akshar)", "line2": "mukhya baat *aise* (max 24 akshar)", "say": "1-2 chhote vakya"}
          ],   ← BILKUL 3, teeno alag topic; kam se kam ek "good"
          "upay": [ {"icon": "{$iconKeys}", "line1": "upay (max 24 akshar)", "line2": "kab / kaise *aise* (max 24 akshar)", "say": "upay bolne ke 1-2 vakya"} ],   ← 1 upay
        TXT
            : <<<TXT
          "yog": {"line1": "achhi khabar (max 24 akshar)", "line2": "mukhya baat *aise* (max 24 akshar)", "when": "kab — 2-4 shabd, jaise: {$whenEx}", "say": "achhi khabar ke 1-2 vakya, grah ke saath"},
          "dikkat": {"grah": "{$grahKeys} me se jo dikkat de raha hai", "line1": "par dhyan rakhna (max 24 akshar)", "line2": "kya sambhalna hai *aise* (max 24 akshar)", "say": "dikkat ke 1-2 vakya — darana nahi, samjhana"},
          "upay": [ {"icon": "{$iconKeys}", "line1": "upay (max 24 akshar)", "line2": "kab / kaise *aise* (max 24 akshar)", "say": "upay bolne ke 1-2 vakya"} ],   ← 2 upay, alag icon
        TXT;
        $gocharRule = $topic === 'gochar' ? 'Is video me upar ki list ka sabse bada gochar (is rashi par sabse zyada asar wala) hi mukhya ho — "yog" me uska achha asar, "dikkat" me uska sambhalne wala hissa, "grah" wahi grah.' : '';

        return <<<TXT
        Tum ek anubhavi jyotishi ho jo Instagram/Facebook Reels (30-45 second) ki script likhta hai.
        Rashi: {$hiName} ({$latin}), swami grah {$lord}. Saal: 2027.
        Topic: {$about}
        {$hint}
        {$gocharRule}

        2027 ke PAKKE grah gochar (sirf inhi ka zikr karo, koi aur taarikh / grah-sthiti apni taraf se mat likho):
        {$facts}

        Niyam:
        - Bhasha: {$lang}. Saral, apnapan bhari, jaise ghar ka bada samjha raha ho.
        - Darana nahi: "bura hoga" ki jagah "dhyan rakhein / sambhal kar". "ho sakta hai", "yog ban raha hai" jaisi bhasha — koi guarantee nahi.
        - Upay sirf SARAL aur MUFT / sasta: mantra, diya, jal, daan, vrat, seva. Mehenga ratna, paid pooja, totka, kisi ko nuksaan wala kuch nahi.
        - Bhaav ka number (5va bhaav, 11મા ભાવ…) BILKUL mat bolo — sirf grah, rashi aur kab. Sade Sati / Dhaiya sirf tab jab upar list me likha ho.
        - Sehat par dawai ki salah nahi. Rajneeti me kisi party / neta ka naam nahi.
        - Mahine ka naam bolna ho to bhasha ki lipi me (jaise {$monthEx}).
        - Emoji sirf "caption" me.

        Upay ke chitra (icon) — inme se:
        {$icons}

        Sirf JSON lautao:
        {
          "title": "admin ke liye 3-6 shabd",
          "hook": "badi line 3-6 shabd, rashi ka naam + topic, ek mukhya shabd *aise* (peela dikhega)",
          "hook_sub": "chhoti utsukta wali line 3-7 shabd — jaise: par ek baat ka dhyan",
          "say_hook": "hook bolne ke liye 1-2 vakya (rashi ka naam zaroor)",
        {$shape}
          "caption": "post caption ki pehli line, rashi + topic, 1-2 emoji (max 100 akshar)"
        }
        TXT;
    }

    /** AI se JSON; adhoora / galat lipi ho to ek baar aur. */
    protected function askYog(string $prompt, string $topic, string $language): array
    {
        $mix = $topic === 'mix';
        $ok = function (array $r) use ($mix) {
            if (trim((string) ($r['hook'] ?? '')) === '' || trim((string) ($r['say_hook'] ?? '')) === '' || empty($r['upay'])) {
                return false;
            }

            return $mix
                ? count((array) ($r['areas'] ?? [])) >= 3
                : trim((string) ($r['yog']['say'] ?? '')) !== '' && trim((string) ($r['dikkat']['say'] ?? '')) !== '';
        };
        // Poori script sahi lipi me ho — Gujarati maangi ho aur Hindi (Devanagari) aa jaaye to reject
        $rightScript = function (array $r) use ($language) {
            $all = json_encode($r, JSON_UNESCAPED_UNICODE);
            // Sirf akshar ginna — "।" (danda) dono lipiyon me chalta hai, \p{Gujarati} use bhi gin leta hai
            $deva = preg_match_all('/[\x{0900}-\x{0963}\x{0966}-\x{097F}]/u', $all);
            $guj = preg_match_all('/[\x{0A80}-\x{0AFF}]/u', $all);

            return $language === 'gujarati' ? $guj > 40 && $deva <= 3 : $deva > 40 && $guj === 0;
        };

        $raw = [];
        $note = '';
        for ($try = 0; $try < 3; $try++) {
            $raw = $this->decodeObject($this->callAi($prompt . $note));
            if ($ok($raw) && $rightScript($raw)) {
                return $raw;
            }
            $note = "\n\nPICHHLA JAWAB REJECT HUA: " . ($ok($raw) ? 'galat lipi.' : 'JSON adhoora tha.')
                . ($language === 'gujarati' ? ' SAARE shabd sirf GUJARATI LIPI (ગુજરાતી) me — ek bhi Hindi / Devanagari akshar nahi.' : ' Poora JSON, sahi lipi me.');
        }

        throw new \RuntimeException($ok($raw)
            ? 'AI ne galat lipi me likha (' . ($language === 'gujarati' ? 'Gujarati ki jagah Hindi' : 'Hindi nahi') . ') — dobara "Script banao" dabao.'
            : 'AI ki script adhoori aayi — dobara "Script banao" dabao.');
    }

    /** AI ka JSON → engine ke scenes. */
    protected function buildYog(array $raw, string $rashi, string $topic, string $language): array
    {
        $t = fn ($v, $max = 120) => mb_substr(trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))), 0, $max);
        $lines = fn ($x) => [$t($x['line1'] ?? '', 40), $t($x['line2'] ?? '', 40)];
        $icon = fn ($v, $i) => isset(RashiYog::UPAY_ICONS[$v]) ? $v : array_keys(RashiYog::UPAY_ICONS)[$i % count(RashiYog::UPAY_ICONS)];
        $theme = $topic === 'mix' ? 'mix' : $topic;
        $warn = [];

        $scenes = [['role' => 'hook', 'theme' => $theme, 'lines' => [$t($raw['hook'] ?? '', 50), $t($raw['hook_sub'] ?? '', 50)], 'say' => $t($raw['say_hook'] ?? '', 260)]];

        if ($topic === 'mix') {
            $used = [];
            foreach (array_slice(array_values((array) ($raw['areas'] ?? [])), 0, 3) as $i => $a) {
                $a = (array) $a;
                $area = in_array($a['topic'] ?? '', RashiYog::AREAS, true) && ! in_array($a['topic'], $used, true)
                    ? $a['topic'] : current(array_diff(['paisa', 'prem', 'sehat', 'career', 'parivaar'], $used));
                $used[] = $area;
                $scenes[] = ['role' => 'area', 'theme' => $area, 'lines' => $lines($a), 'say' => $t($a['say'] ?? '', 260),
                    'mood' => ($a['mood'] ?? '') === 'care' ? 'care' : 'good', 'n' => $i + 1, 'label' => RashiYog::topicLabel($area, $language)];
            }
            $upayMax = 1;
        } else {
            $yog = (array) ($raw['yog'] ?? []);
            $dik = (array) ($raw['dikkat'] ?? []);
            $grah = isset(RashiYog::GRAHS[$dik['grah'] ?? '']) ? $dik['grah'] : (RashiYog::TOPICS[$topic][4][0] ?? 'shani');
            $scenes[] = ['role' => 'yog', 'theme' => $theme, 'lines' => $lines($yog), 'say' => $t($yog['say'] ?? '', 260), 'when' => $t($yog['when'] ?? '', 24)];
            $scenes[] = ['role' => 'dikkat', 'theme' => $theme, 'lines' => $lines($dik), 'say' => $t($dik['say'] ?? '', 260),
                'grah' => $grah, 'grah_name' => RashiYog::grahName($grah, $language)];
            $upayMax = 2;
        }

        $upays = array_slice(array_values((array) ($raw['upay'] ?? [])), 0, $upayMax);
        $seen = [];
        foreach ($upays as $i => $u) {
            $u = (array) $u;
            $ic = $icon($u['icon'] ?? '', $i);
            if (in_array($ic, $seen, true)) {
                $ic = current(array_diff(array_keys(RashiYog::UPAY_ICONS), $seen));
            }
            $seen[] = $ic;
            $scenes[] = ['role' => 'upay', 'theme' => $theme, 'lines' => $lines($u), 'say' => $t($u['say'] ?? '', 260), 'icon' => $ic, 'n' => $i + 1, 'of' => count($upays)];
        }

        $cta = RashiYog::CTA[$language];
        $scenes[] = ['role' => 'cta', 'theme' => $theme, 'lines' => $cta['lines'], 'share' => $cta['share'], 'say' => $cta['say']];

        foreach ($scenes as $i => $s) {
            if ($s['say'] === '' || $s['lines'][0] === '') {
                $warn[] = 'Scene ' . ($i + 1) . ' ki line khaali hai — ✏️ me bhariye';
            }
        }

        return [
            'key'         => "{$rashi}:{$topic}",
            'rashi'       => $rashi,
            'topic'       => $topic,
            'language'    => $language,
            'rashi_name'  => RashiYog::rashiName($rashi, $language),
            'rashi_index' => array_search($rashi, array_keys(RashiYog::RASHIS), true),
            'topic_label' => RashiYog::topicLabel($topic, $language),
            'title'       => $t($raw['title'] ?? '', 80) ?: $t($raw['hook'] ?? '', 80),
            'scenes'      => $scenes,
            'caption'     => mb_substr(trim((string) ($raw['caption'] ?? '')), 0, 140),
            'warning'     => implode(' · ', $warn),
        ];
    }
}
