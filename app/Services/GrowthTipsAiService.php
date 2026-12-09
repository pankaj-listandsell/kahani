<?php

namespace App\Services;

use App\Support\GrowthTips;

/**
 * 📈 Growth Tips Video ki script (Hindi / Gujarati) — Gemini, fail ho to Pollinations ({@see ShayariStudioAiService::callAi}).
 *
 *  - Taiyar tip ({@see GrowthTips::TIPS}): raasta (screens) pehle se tay — AI sirf hook, har step ki 2 line,
 *    bolne ki line, result aur post caption likhta hai.
 *  - Apna topic: AI screens bhi banata hai (sirf jaane-pehchaane prakaar), isliye hamesha chetavni — post se pehle jaanch lo.
 */
class GrowthTipsAiService extends ShayariStudioAiService
{
    /** Screen ke prakaar jo AI "apne topic" me chun sakta hai. */
    private const KINDS = ['profile', 'search', 'toggle', 'choice', 'status', 'list'];

    /**
     * @return array script — engine ka format (hook, steps[{caption, say, screen}], result, …)
     * @throws \RuntimeException
     */
    public function forTip(string $key, string $language): array
    {
        $tip = GrowthTips::TIPS[$key] ?? throw new \RuntimeException('Ye tip list me nahi hai.');
        $steps = array_map(fn ($s, $i) => ($i + 1) . '. ' . $s['what'], $tip['steps'], array_keys($tip['steps']));

        $raw = $this->askTip($this->tipPrompt($language, $tip['label'], $tip['facts'], implode("\n", $steps), count($tip['steps'])), $language, count($tip['steps']));

        return $this->buildTip($raw, $language, $key, $tip['platform'], $tip['hook'], $tip['badge'], array_column($tip['steps'], 'screen'), '');
    }

    /**
     * Apna topic — AI screens bhi khud banata hai.
     *
     * @throws \RuntimeException
     */
    public function forIdea(string $idea, string $language): array
    {
        $prompt = $this->tipPrompt($language, $idea, 'Ye topic user ne diya hai. Sirf wahi setting batao jo Facebook/Instagram me sach me hai; pakka na ho to "Settings me search karo" wala raasta lo.', '', 0)
            . <<<TXT


        Is topic ke liye 2 se 4 STEPS khud tay karo aur har step me "screen" bhi do. Screen sirf in prakaar me se:
          {"kind":"profile","target":"menu"}            — Instagram profile, upar 3 line (menu) par tap ("more" = Facebook ke ••• par tap)
          {"kind":"search","title":"Settings and activity","query":"jo search karna hai","result":"result ka naam","sub":"chhoti line"}
          {"kind":"toggle","title":"page ka naam","section":"chhota heading","rows":[{"label":"Setting naam","desc":"chhoti angrezi line"},…],"target":0}   — target wali line ON hogi
          {"kind":"choice","title":"page ka naam","note":"chhoti angrezi line","options":["Option 1","Option 2"],"target":0,"button":"Save"}
          {"kind":"status","title":"page ka naam","rows":["line 1","line 2","line 3"],"target":0}
          {"kind":"list","title":"page ka naam","section":"heading","rows":["line 1","line 2","line 3"],"target":0}
        Screen ke andar ke shabd (title, rows, options) ANGREZI me — jaise app me dikhte hain.
        Sabse upar "platform": "ig" ya "fb", aur "badge": result par dikhne wala 1-2 shabd ka angrezi badge (jaise "HD ✓", "Public ✓").
        Har step me "screen" zaroor.
        TXT;

        $raw = $this->askTip($prompt, $language, 0);
        $screens = [];
        foreach (array_slice((array) ($raw['steps'] ?? []), 0, 4) as $st) {
            $screens[] = $this->cleanScreen((array) ($st['screen'] ?? []));
        }
        if (count($screens) < 2) {
            throw new \RuntimeException('AI ne poore steps nahi diye — dobara "Script banao" dabao.');
        }
        $platform = ($raw['platform'] ?? '') === 'fb' ? 'fb' : 'ig';
        $badge = mb_substr(trim((string) ($raw['badge'] ?? '')), 0, 14) ?: 'ON ✓';

        return $this->buildTip($raw, $language, 'custom', $platform, 'graph', $badge, $screens,
            'Ye raasta AI ne khud banaya hai — Facebook/Instagram me ek baar khud check kar lo ki setting sach me isi naam se hai.');
    }

    // -----------------------------------------------------------------------------------------------

    protected function tipPrompt(string $language, string $label, string $facts, string $steps, int $n): string
    {
        $lang = $language === 'gujarati'
            ? 'GUJARATI (ગુજરાતી લિપિ) — saral bolchaal ki Gujarati'
            : 'HINDI (देवनागरी लिपि) — saral bolchaal ki Hindi';
        $stepRule = $n
            ? "Steps BILKUL yahi hain, isi kram me ({$n} step) — koi step na jodo, na hatao, na badlo:\n{$steps}"
            : '';

        return <<<TXT
        Tum Instagram/Facebook growth tips ke chhote Reels video (30-40 second) ke script writer ho.
        Topic: {$label}
        Jaankari (sach): {$facts}
        {$stepRule}

        Bhasha: {$lang}. App ke button / setting / menu ke naam ANGREZI me hi likho, bilkul waise jaise app me dikhte hain
        (Profile, Settings, Search, ON, Upload at highest quality, Creator…) — unka anuvaad mat karo.
        Kisi ank, guarantee ya jhoothe vaade ("10 guna views pakka") se bacho. Emoji sirf "caption" me.

        Sirf JSON lautao:
        {
          "title": "admin ke liye 3-6 shabd ka naam",
          "hook": "badi sawaal wali line, 3-6 shabd, ek mukhya shabd *aise* (peela dikhega) — dekhne wale ki dikkat",
          "hook_sub": "chhoti line 3-7 shabd — jaise: ye 1 setting abhi ON karo",
          "say_hook": "hook bolne ke liye 1-2 vakya",
          "steps": [ {"line1": "screen par pehli line (max 26 akshar)", "line2": "doosri line, mukhya shabd *aise* (max 26 akshar)", "say": "is step ko bolne ke liye 1 vakya"} ],
          "result1": "result ki pehli line (max 20 akshar)",
          "result2": "result ki badi line, *mukhya shabd* (max 22 akshar)",
          "result_sub": "faayda, 4-8 shabd",
          "say_result": "result + faayda bolne ke liye 1-2 vakya",
          "caption": "post caption ki pehli line, 1-2 emoji ke saath (max 90 akshar)"
        }
        TXT;
    }

    /** AI se JSON; adhoora ho to ek baar aur. */
    protected function askTip(string $prompt, string $language, int $n): array
    {
        $ok = fn (array $r) => trim((string) ($r['hook'] ?? '')) !== '' && trim((string) ($r['say_hook'] ?? '')) !== ''
            && count((array) ($r['steps'] ?? [])) >= max(2, $n) && trim((string) ($r['result2'] ?? '')) !== '';
        // Akshar ki range (\p{Gujarati} Hindi ke "।" ko bhi Gujarati gin leta tha — Hindi script Gujarati me pass ho jaati)
        $script = $language === 'gujarati' ? '/[\x{0A80}-\x{0AFF}]/u' : '/[\x{0900}-\x{0963}\x{0966}-\x{097F}]/u';
        $good = fn (array $r) => $ok($r) && preg_match($script, (string) ($r['say_hook'] ?? '')) === 1;

        $raw = $this->decodeObject($this->callAi($prompt));
        if (! $good($raw)) {
            $again = $this->decodeObject($this->callAi($prompt . "\n\nPICHHLA JAWAB REJECT HUA: JSON adhoora tha ya galat lipi me tha. Poora JSON, sahi lipi me."));
            if ($good($again) || ! $ok($raw)) {
                $raw = $again;
            }
        }
        if (! $ok($raw)) {
            throw new \RuntimeException('AI ki script adhoori aayi — dobara "Script banao" dabao.');
        }

        return $raw;
    }

    /** AI ka JSON + screens → engine ka format. */
    protected function buildTip(array $raw, string $language, string $key, string $platform, string $hook, string $badge, array $screens, string $warning): array
    {
        $t = fn ($v, $max = 120) => mb_substr(trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))), 0, $max);
        $rawSteps = array_values((array) ($raw['steps'] ?? []));
        $steps = [];
        foreach ($screens as $i => $screen) {
            $s = (array) ($rawSteps[$i] ?? []);
            $steps[] = ['caption' => [$t($s['line1'] ?? '', 40), $t($s['line2'] ?? '', 40)], 'say' => $t($s['say'] ?? '', 260), 'screen' => $screen];
        }
        $cta = GrowthTips::CTA[$language];
        $warn = array_filter([$warning]);
        foreach ($steps as $i => $s) {
            if ($s['say'] === '' || $s['caption'][0] === '') {
                $warn[] = 'Step ' . ($i + 1) . ' ki line khaali hai — ✏️ me bhariye';
            }
        }

        return [
            'key'        => $key,
            'language'   => $language,
            'platform'   => $platform,
            'hook_visual'=> $hook,
            'badge'      => $badge,
            'title'      => $t($raw['title'] ?? '', 80) ?: $t($raw['hook'] ?? '', 80),
            'hook'       => $t($raw['hook'] ?? '', 50),
            'hook_sub'   => $t($raw['hook_sub'] ?? '', 50),
            'say_hook'   => $t($raw['say_hook'] ?? '', 260),
            'steps'      => $steps,
            'result'     => [$t($raw['result1'] ?? '', 34), $t($raw['result2'] ?? '', 34)],
            'result_sub' => $t($raw['result_sub'] ?? '', 60),
            'say_result' => $t($raw['say_result'] ?? '', 300),
            'cta'        => $cta['lines'],
            'share'      => $cta['share'],
            'say_cta'    => $cta['say'],
            'caption'    => mb_substr(trim((string) ($raw['caption'] ?? '')), 0, 120),
            'warning'    => implode(' · ', $warn),
        ];
    }

    /** AI ki banayi screen ko engine ke layak banao (galat prakaar → search). */
    protected function cleanScreen(array $s): array
    {
        $str = fn ($v, $max = 40) => mb_substr(trim((string) $v), 0, $max);
        $kind = in_array($s['kind'] ?? '', self::KINDS, true) ? $s['kind'] : 'search';
        $list = fn ($v, $max = 5) => array_values(array_filter(array_map(fn ($x) => is_array($x) ? $x : $str($x), array_slice((array) $v, 0, $max))));
        $target = fn ($n) => max(0, min((int) ($s['target'] ?? 0), max(0, $n - 1)));

        return match ($kind) {
            'profile' => ['kind' => 'profile', 'target' => in_array($s['target'] ?? '', ['menu', 'more', 'plus', 'dashboard'], true) ? $s['target'] : 'menu'],
            'toggle'  => (function () use ($s, $str, $target) {
                $rows = array_values(array_filter(array_map(fn ($r) => is_array($r)
                    ? ['label' => $str($r['label'] ?? ''), 'desc' => $str($r['desc'] ?? '', 70), 'on' => ! empty($r['on'])]
                    : ['label' => $str($r), 'desc' => ''], array_slice((array) ($s['rows'] ?? []), 0, 4)), fn ($r) => $r['label'] !== ''));
                $rows = $rows ?: [['label' => 'Setting', 'desc' => '']];

                return ['kind' => 'toggle', 'title' => $str($s['title'] ?? 'Settings'), 'section' => $str($s['section'] ?? ''), 'rows' => $rows, 'target' => $target(count($rows))];
            })(),
            'choice'  => (function () use ($s, $str, $list, $target) {
                $opts = array_map(fn ($o) => is_array($o) ? $str($o['label'] ?? '') : $o, $list($s['options'] ?? [], 4)) ?: ['On', 'Off'];

                return ['kind' => 'choice', 'title' => $str($s['title'] ?? 'Settings'), 'note' => $str($s['note'] ?? '', 70), 'options' => $opts, 'target' => $target(count($opts)), 'button' => $str($s['button'] ?? 'Save', 16)];
            })(),
            'status', 'list' => (function () use ($s, $str, $list, $target, $kind) {
                $rows = array_map(fn ($r) => is_array($r) ? $str($r['label'] ?? '') : $r, $list($s['rows'] ?? [], 5)) ?: ['Settings'];

                return ['kind' => $kind, 'title' => $str($s['title'] ?? 'Settings'), 'section' => $str($s['section'] ?? ''), 'rows' => $rows, 'target' => $target(count($rows))];
            })(),
            default   => ['kind' => 'search', 'title' => $str($s['title'] ?? 'Settings and activity'), 'query' => $str($s['query'] ?? '', 24) ?: 'settings',
                'result' => $str($s['result'] ?? '') ?: 'Settings', 'sub' => $str($s['sub'] ?? '')],
        };
    }
}
