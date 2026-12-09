<?php

namespace App\Services;

use App\Support\KhaasDin;
use App\Support\RashiYog;
use Illuminate\Support\Carbon;

/**
 * 📅 Khaas Din Video ki script (Hindi / Gujarati) — Gemini, fail ho to Pollinations ({@see ShayariStudioAiService::callAi}).
 *
 * Kahani: hook (taarikh + ghatna) → kya ho raha hai → 3 asar (jeevan par) → 1-2 saral upay → save / follow.
 * Taarikh, grah, rashi sirf {@see KhaasDin} ke pakke data se — AI ko apni taraf se koi taarikh / "X saal baad" likhna mana.
 */
class KhaasDinAiService extends ShayariStudioAiService
{
    /**
     * @return array script — engine ka format (din ki jaankari + scenes[{role, lines, say, icon…}])
     * @throws \RuntimeException
     */
    public function forEvent(string $id, string $language): array
    {
        $e = KhaasDin::find($id);
        if (! $e) {
            throw new \RuntimeException('Ye din list me nahi hai.');
        }
        $raw = $this->askDin($this->dinPrompt($e, $language), $language);

        return $this->buildDin($raw, $e, $language);
    }

    // -----------------------------------------------------------------------------------------------

    protected function dinPrompt(array $e, string $language): string
    {
        $guj = $language === 'gujarati';
        $d = KhaasDin::display($e, $language);
        $lang = $guj
            ? 'GUJARATI — saare shabd sirf ગુજરાતી લિપિ me. Hindi / देवनागरी akshar BILKUL nahi — grah, rashi, mahine, vaar ke naam bhi Gujarati lipi me (શનિ, મીન, ડિસેમ્બર, શનિવાર)'
            : 'HINDI (देवनागरी लिपि) — saral bolchaal ki Hindi';
        $grah = $e['grah'] && isset(RashiYog::GRAHS[$e['grah']]) ? RashiYog::GRAHS[$e['grah']][0] : null;
        $kindText = [
            'gochar' => 'grah ka rashi badalna (gochar)', 'vakri' => 'grah ka vakri hona (ulti chaal shuru)', 'margi' => 'grah ka margi hona (ulti chaal khatam, ab seedhi chaal)',
            'sankranti' => 'Surya ka rashi badalna (sankranti)', 'grahan' => 'grahan', 'tyohar' => 'tyohar', 'vrat' => 'vrat / parv',
        ][$e['kind']] ?? $e['kind'];

        $facts = ["Din: {$e['name_en']} ({$d['event_label']})", "Taarikh: {$d['date_label']} " . Carbon::parse($e['date'])->year . ", {$d['weekday_label']}", "Prakar: {$kindText}"];
        if ($grah) {
            $facts[] = "Grah: {$grah}";
        }
        if ($d['from_label'] && $d['to_label']) {
            $facts[] = in_array($e['kind'], ['vakri', 'margi'], true)
                ? "Ulti chaal ka samay: {$d['from_label']} se {$d['to_label']} tak"
                : "Rashi: {$d['from_label']} se {$d['to_label']} me";
        }
        if ($e['end'] && $e['kind'] !== 'vakri') {
            $facts[] = 'Ye samay ' . KhaasDin::dateLabel($e['end'], $language) . ' tak chalega';
        }
        if ($e['note']) {
            $facts[] = 'Panchang note (sirf jaankari ke liye, isme se sirf pakki baat lo): ' . $e['note'];
        }
        $facts = '- ' . implode("\n- ", $facts);
        $grahanRule = $e['kind'] === 'grahan'
            ? '- Grahan: Bharat me dikhega ya nahi aur sutak lagega ya nahi — sirf wahi bolo jo note me pakka likha ho. Note me matbhed ho to "apne pandit / panchang se samay pakka karein" bolo.'
            : '';
        $asar = implode("\n", array_map(fn ($k, $v) => "  {$k} = {$v}", array_keys(KhaasDin::ASAR_ICONS), KhaasDin::ASAR_ICONS));
        $asarKeys = implode('|', array_keys(KhaasDin::ASAR_ICONS));
        $upay = implode("\n", array_map(fn ($k, $v) => "  {$k} = {$v}", array_keys(KhaasDin::UPAY_ICONS), KhaasDin::UPAY_ICONS));
        $upayKeys = implode('|', array_keys(KhaasDin::UPAY_ICONS));

        return <<<TXT
        Tum ek anubhavi jyotishi ho jo Instagram/Facebook Reels (30-45 second) ki script likhta hai — ek khaas din ke baare me.

        PAKKI jaankari (sirf yahi taarikh / grah / rashi bolo, apni taraf se koi aur taarikh, samay ya ginti mat jodo):
        {$facts}

        Niyam:
        - Bhasha: {$lang}. Saral, apnapan bhari, jaise ghar ka bada samjha raha ho.
        - "X saal baad", "pehli baar", "sadi ka sabse bada" jaisi baatein BILKUL nahi (jab tak upar likha na ho).
        - Darana nahi: "bura hoga" ki jagah "dhyan rakhein". "ho sakta hai", "mana jaata hai" jaisi bhasha — koi guarantee nahi.
        - Upay sirf SARAL aur MUFT / sasta: diya, jal, daan, mantra, seva. Mehenga ratna, paid pooja, totka nahi.
        - Tyohar ho to uski parampara / pooja ki saral baat; grah ki ghatna ho to jeevan par asar.
        - Dawai ki salah nahi. Kisi party / neta ka naam nahi.
        {$grahanRule}
        - Emoji sirf "caption" me.

        Asar ke chitra (icon) — inme se, teeno alag:
        {$asar}
        Upay ke chitra — inme se:
        {$upay}

        Sirf JSON lautao:
        {
          "title": "admin ke liye 3-6 shabd",
          "hook1": "badi line 3-6 shabd, ek mukhya shabd *aise* (sunehra dikhega)",
          "hook2": "chhoti utsukta wali line 3-7 shabd — jaise: ye 3 kaam zaroor karein",
          "say_hook": "hook bolne ke 1-2 vakya — taarikh aur din ka naam zaroor",
          "kya": {"line1": "kya ho raha hai (max 26 akshar)", "line2": "mukhya baat *aise* (max 26 akshar)", "say": "2-3 chhote vakya, saral"},
          "asar": [ {"icon": "{$asarKeys}", "line1": "max 26 akshar", "line2": "mukhya baat *aise* (max 26 akshar)", "say": "1-2 vakya"} ],   ← BILKUL 3
          "upay": [ {"icon": "{$upayKeys}", "line1": "upay (max 26 akshar)", "line2": "kab / kaise *aise* (max 26 akshar)", "say": "1-2 vakya"} ],   ← 1 ya 2, alag icon
          "caption": "post caption ki pehli line — taarikh + din, 1-2 emoji (max 110 akshar)"
        }
        TXT;
    }

    /** AI se JSON; adhoora / galat lipi ho to dobara (3 baar tak). */
    protected function askDin(string $prompt, string $language): array
    {
        $ok = fn (array $r) => trim((string) ($r['hook1'] ?? '')) !== '' && trim((string) ($r['say_hook'] ?? '')) !== ''
            && trim((string) ($r['kya']['say'] ?? '')) !== '' && count((array) ($r['asar'] ?? [])) >= 3 && ! empty($r['upay']);
        $rightScript = function (array $r) use ($language) {
            $all = json_encode($r, JSON_UNESCAPED_UNICODE);
            // Sirf akshar ginna — "।" (danda) dono lipiyon me chalta hai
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
            $note = "\n\nPICHHLA JAWAB REJECT HUA: " . ($ok($raw) ? 'galat lipi.' : 'JSON adhoora tha (3 asar zaroori).')
                . ($language === 'gujarati' ? ' SAARE shabd sirf GUJARATI LIPI (ગુજરાતી) me — ek bhi Hindi / Devanagari akshar nahi.' : ' Poora JSON, sahi lipi me.');
        }

        throw new \RuntimeException($ok($raw)
            ? 'AI ne galat lipi me likha — dobara "Script banao" dabao.'
            : 'AI ki script adhoori aayi — dobara "Script banao" dabao.');
    }

    /** AI ka JSON → engine ka item. */
    protected function buildDin(array $raw, array $e, string $language): array
    {
        $t = fn ($v, $max = 120) => mb_substr(trim(preg_replace('/\s+/u', ' ', $this->stripPictographs((string) $v))), 0, $max);
        $lines = fn ($x) => [$t($x['line1'] ?? '', 42), $t($x['line2'] ?? '', 42)];
        $pick = function (string $v, array $set, array &$seen, int $i) {
            $keys = array_keys($set);
            $v = isset($set[$v]) && ! in_array($v, $seen, true) ? $v : (current(array_diff($keys, $seen)) ?: $keys[$i % count($keys)]);
            $seen[] = $v;

            return $v;
        };

        $kya = (array) ($raw['kya'] ?? []);
        $scenes = [
            ['role' => 'hook', 'lines' => [$t($raw['hook1'] ?? '', 50), $t($raw['hook2'] ?? '', 50)], 'say' => $t($raw['say_hook'] ?? '', 280)],
            ['role' => 'kya', 'lines' => $lines($kya), 'say' => $t($kya['say'] ?? '', 320)],
        ];
        $seen = [];
        foreach (array_slice(array_values((array) $raw['asar']), 0, 3) as $i => $a) {
            $a = (array) $a;
            $scenes[] = ['role' => 'asar', 'n' => $i + 1, 'icon' => $pick((string) ($a['icon'] ?? ''), KhaasDin::ASAR_ICONS, $seen, $i), 'lines' => $lines($a), 'say' => $t($a['say'] ?? '', 260)];
        }
        $upays = array_slice(array_values((array) $raw['upay']), 0, 2);
        $seen = [];
        foreach ($upays as $i => $u) {
            $u = (array) $u;
            $scenes[] = ['role' => 'upay', 'n' => $i + 1, 'of' => count($upays), 'icon' => $pick((string) ($u['icon'] ?? ''), KhaasDin::UPAY_ICONS, $seen, $i), 'lines' => $lines($u), 'say' => $t($u['say'] ?? '', 260)];
        }
        $cta = KhaasDin::CTA[$language];
        $scenes[] = ['role' => 'cta', 'lines' => $cta['lines'], 'say' => $cta['say']];

        $warn = [];
        if ($e['confidence'] !== 'verified') {
            $warn[] = 'Panchang srot me matbhed hai: ' . mb_substr($e['note'], 0, 220) . ' — bolne se pehle pakka kar lijiye';
        }
        foreach ($scenes as $i => $s) {
            if ($s['say'] === '' || $s['lines'][0] === '') {
                $warn[] = 'Scene ' . ($i + 1) . ' ki line khaali hai — ✏️ me bhariye';
            }
        }

        return array_merge(KhaasDin::display($e, $language), [
            'key'      => $e['id'],
            'language' => $language,
            'title'    => $t($raw['title'] ?? '', 80) ?: KhaasDin::name($e, $language),
            'scenes'   => $scenes,
            'caption'  => mb_substr(trim((string) ($raw['caption'] ?? '')), 0, 150),
            'warning'  => implode(' · ', $warn),
        ]);
    }
}
