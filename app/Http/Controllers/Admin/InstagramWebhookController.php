<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartCard;
use App\Models\Setting;
use App\Services\InstagramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Meta webhook (public route — koi logged-in user nahi hota). Isliye har setting
 * Setting::getFor(user) se padhi jaati hai; user webhook entry ke IG account id se milta hai.
 *
 * .env:
 *   IG_WEBHOOK_VERIFY_TOKEN = Meta App dashboard me daala gaya verify token
 *   IG_APP_SECRET           = App secret — har POST ka X-Hub-Signature-256 isi se check hota hai
 */
class InstagramWebhookController extends Controller
{
    /** A/B/C/D comment ke default replies — {option} ki jagah user ka option aata hai. Har line = ek message. */
    public const DEFAULT_OPTION_REPLIES = "🎯 Option {option} lock ho gaya! Dekhte hain kitne log sahi hain 🤔\n"
        . "✅ {option} note kar liya! Dekhte hain sahi hai ya nahi 🤔\n"
        . '🔥 Aapne {option} chuna! Confident ho ya guess kiya? 😄';

    /**
     * Sahi / galat option ke default replies ({option} = user ka, {correct} = sahi option).
     * Galat wale me jaan-boojhkar sahi jawab NAHI — public comment me answer khul jaata.
     */
    public const DEFAULT_CORRECT_REPLIES = "🎉 Sahi jawab! {option} bilkul sahi hai 👏\n"
        . "✅ Wah! {option} sahi hai 🔥 Aap to genius ho 🧠\n"
        . '💯 Ekdum sahi — {option}! Dosto ko tag karke challenge karo 😎';

    public const DEFAULT_WRONG_REPLIES = "😅 Oops, {option} sahi nahi hai! Ek baar aur socho 🤔\n"
        . "🙈 Close tha, par {option} nahi! Reel dobara dekho 👀\n"
        . '🤔 {option}? Hmm… sahi jawab kuch aur hai! Phir try karo 💪';

    /** Baaki comments ke default replies. Har line = ek message. */
    public const DEFAULT_REPLIES = '✅ Aapka jawab note ho gaya hai! Sahi jawab janne ke liye reel ko end tak dekhein 🎯';

    /**
     * 📂 Post ke type ke hisaab se general reply (Instagram + Facebook dono, har account ka alag).
     * group => [label, story types, default replies]. Setting key: "reply_tpl_{group}".
     * Jis type ka group na ho (quiz, shayari…) → upar wala general reply.
     */
    public const TYPE_REPLIES = [
        'salah' => ['💡 Salah', ['salah'],
            "🙏 Aapke vichar ke liye dhanyavaad! Aisi hi kaam ki salah roz milegi ❤️\n"
            . "💯 Bilkul sahi kaha aapne! Apna khayal rakhiye 🙏\n"
            . '❤️ Aapki baat dil ko chhoo gayi! Aise hi judein rahiye 🙏'],
        'kahani' => ['📖 Kahani / Prem Patra', ['romance', 'prem_patra', 'story'],
            "❤️ Kahani pasand aane ke liye shukriya! Aisi aur kahaniyan jald aayengi ✨\n"
            . "🥰 Aapka pyaar hi hamari taakat hai! Agli kahani bhi zaroor padhiyega 📖\n"
            . '✨ Dhanyavaad! Aapko kahani ka kaunsa hissa sabse achha laga? ❤️'],
        'nuskha' => ['🌿 Nuskha', ['nuskha'],
            "🌿 Dhanyavaad! Koi bhi nuskha apnane se pehle apne doctor se salah zaroor lein 🙏\n"
            . "💚 Aapka swasthya hi sabse bada dhan hai! Aise aur gharelu nuskhe jald aayenge 🌿\n"
            . '🙏 Shukriya! Swasth rahiye, khush rahiye 💚'],
        'dharmik' => ['🛕 Dharmik / Panchang', ['dharmik', 'panchang'],
            "🙏 Jai Shri Krishna! Bhagwan aapki har manokamna poori karein 🌸\n"
            . "🌸 Har Har Mahadev! Aapka din mangalmay ho 🙏\n"
            . '🙏 Jai Mata Di! Aapke parivar par sada kripa bani rahe ✨'],
        'janm_mahina' => ['🎂 Janm Mahina', ['janm_mahina'],
            "🎂 Dhanyavaad! Aapke mahine ke log sach me khaas hote hain ✨\n"
            . "😊 Kitna sahi laga aapko? Aapka swabhav aisa hi hai na? 💫\n"
            . '✨ Shukriya! Aapka aane wala samay shubh ho 🙏'],
        'varshphal' => ['🔮 Varshphal (saal ka rashifal)', ['varshphal'],
            "🔮 Dhanyavaad! Aapka naya saal shubh aur safal ho 🙏\n"
            . "✨ Apni rashi ka poora varshphal hamare page par dekhein — aapka saal mangalmay ho 🙏\n"
            . '🙏 Shukriya! Aapki har manokamna is saal poori ho ✨'],
        'toon' => ['🎬 Animated Katha', ['toon_katha'],
            "🙏 Dhanyavaad! Aapka jawab padhkar achha laga ✨\n"
            . "💫 Bahut sundar! Aise hi judein rahiye 🙏\n"
            . '✨ Shukriya! Aapki pasand jaankar khushi hui 🙏'],
        // Gujarat Constable Special 2026 — dekhne wale Gujarati hain. Jaankari video par log sawaal poochhte hain…
        'constable_guide' => ['👮 Constable Jaankari video (Gujarati)', ['constable_guide'],
            "🙏 આભાર! પૂરી અને તાજી માહિતી માટે OJAS ની સત્તાવાર જાહેરાત જરૂર જુઓ ✅\n"
            . "👮 તમારી કોમેન્ટ નોંધી લીધી! આવી જ ઉપયોગી માહિતી અને રોજનો ક્વિઝ અહીં મળશે 🙏\n"
            . '💪 તૈયારી માટે શુભેચ્છા! આ વીડિયો સેવ કરી લો અને મિત્રોને મોકલો 📌'],
        // …aur motivation video par "હું કરીશ" likhte hain — hausla badhane wala jawab (koi guarantee nahi)
        'constable_motivation' => ['💪 Constable Motivation video (Gujarati)', ['constable_motivation'],
            "💪 શાબાશ! આ જ જુસ્સો રાખો — મહેનત ક્યારેય નકામી જતી નથી 🔥\n"
            . "🔥 બસ આ જ હિંમત જોઈએ! રોજ થોડું આગળ વધો, અમે તમારી સાથે છીએ 👮\n"
            . '🙌 તમારો જુસ્સો જોઈને આનંદ થયો! તૈયારી ચાલુ રાખો — રોજ નવો ક્વિઝ અહીં મળશે 📚'],
        // Growth Tips video — log poochhte hain "setting nahi mili / kaam karega?"
        'growth_tips' => ['📈 Growth Tips video', ['growth_tips'],
            "🙌 Dhanyavaad! Setting ON karke 2-3 din reel daaliye, fark khud dikhega 📈\n"
            . "👍 Setting na mile to Settings me search karke dekhiye 🔍 App update bhi kar lijiye\n"
            . '🙏 Shukriya! Aisi aur kaam ki settings ke liye follow kijiye ✨'],
        // Rashi Yog video — log apni rashi / "jai mata di" likhte hain
        'rashi_yog' => ['🪐 Rashi Yog video', ['rashi_yog'],
            "🙏 Dhanyavaad! Upay shraddha se kijiye, 2027 aapke liye mangalmay ho ✨\n"
            . "🪐 Apni rashi comment me likhiye — aapki rashi ki video bhi jald aayegi 🙏\n"
            . '✨ Shukriya! Video parivaar ke saath share kijiye, sabka saal shubh ho 🙏'],
        // Khaas Din video — log "jai shani dev", "har har mahadev" jaisa likhte hain
        'khaas_din' => ['📅 Khaas Din video', ['khaas_din'],
            "🙏 Dhanyavaad! Upay shraddha se kijiye, aapka din mangalmay ho ✨
"
            . "📌 Video save kar lijiye taaki din yaad rahe 🙏
"
            . '✨ Shukriya! Parivaar ke saath share kijiye, sabka kalyan ho 🙏'],
        // Vector Video (bhakti reel — Hanuman / Ganesh / Shiv / Krishna / Mata Rani / Sai) — log jaikara likhte hain.
        // Kirdaar alag-alag, isliye jawab kisi ek bhagwan ka naam nahi leta.
        'vector_video' => ['🎨 Vector Video (bhakti)', ['vector_video', 'custom_reel', 'dharma_carousel'],
            "🙏 Dhanyavaad! Prabhu aapki har manokamna poori karein ✨\n"
            . "🌸 Jai ho! Video parivaar ke saath share kijiye 🙏\n"
            . '✨ Dhanyavaad! Aisi aur bhakti videos ke liye follow kijiye 🙏'],
        'rashifal' => ['🔮 Rashifal (rashi naam na ho to)', ['rashifal', 'rashifal_short', 'rashifal_week', 'rashifal_daily_video'],
            "🔮 Dhanyavaad! Aapka din shubh ho 🙏\n"
            . "✨ Roz ka rashifal yahin milega — aapka aaj ka din mangalmay ho 🙏\n"
            . '🙏 Shukriya! Apni rashi comment me likhein, aapke liye khaas jawab aayega 🔮'],
    ];

    /** Settings page ke liye: group => current text (khaali = default dikhao). Logged-in user ka. */
    public static function typeReplySettings(): array
    {
        $out = [];
        foreach (self::TYPE_REPLIES as $group => [$label, , $default]) {
            $out[$group] = ['label' => $label, 'value' => Setting::get("reply_tpl_{$group}") ?: $default];
        }

        return $out;
    }

    /** Instagram / Facebook dono settings form se save (same keys — dono jagah ek hi reply). */
    public static function saveTypeReplies(Request $request): void
    {
        foreach (array_keys(self::TYPE_REPLIES) as $group) {
            if (! $request->has("reply_tpl_{$group}")) {
                continue;
            }
            $v = trim((string) $request->input("reply_tpl_{$group}"));
            // Default jaisa hi hai to save mat karo — baad me default sudhre to sabko mile
            $same = $v === '' || preg_replace('/\R/u', "\n", $v) === self::TYPE_REPLIES[$group][2];
            Setting::put("reply_tpl_{$group}", $same ? null : mb_substr($v, 0, 2000));
        }
    }

    /** Story type → TYPE_REPLIES ka group (na mile to null = general reply). */
    public static function replyGroupFor(?string $storyType): ?string
    {
        foreach (self::TYPE_REPLIES as $group => [, $types]) {
            if (in_array($storyType, $types, true)) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Comment karne wale ko DM me sahi jawab — {answer} ki jagah card ka answer
     * (alag paragraph me) aata hai. Har line = ek message.
     */
    public const DEFAULT_DMS = "📩 Comment karne ke liye shukriya! Ye raha sahi jawab 👇 {answer} Kitna sahi tha aapka? 😄\n"
        . "🎯 Aapke liye special 🤫 {answer} Agle quiz ke liye ready raho! 🔥\n"
        . '🧠 Ye raha is reel ka jawab 👇 {answer} Dosto ko bhi challenge karo 😎';

    /** 🔮 Rashi comment — default link (Settings me badal sakte hain). */
    public const DEFAULT_RASHI_URL = 'https://viralpulse.in/hindi/aaj-ka-rashifal';

    /** Rashi comment ka public reply. {rashi} = comment wali rashi (na mile to "Aapki"), {url} = link. Har line = ek message. */
    public const DEFAULT_RASHI_REPLIES = "🔮 {rashi} rashi ka aaj ka pura rashifal yahan padhein 👉 {url}\n"
        . "✨ {rashi} rashi ka aaj ka detail bhavishya 👉 {url} 📩 DM bhi check karein\n"
        . '🙏 {rashi} rashi ka aaj ka rashifal DM me bhej diya hai 📩 Yahan bhi padh sakte ho 👉 {url}';

    /** Bina link wale comment replies (default) — link DM me jaata hai. Har line = ek message. */
    public const DEFAULT_RASHI_REPLIES_NO_LINK = "🔮 {rashi} rashi ka aaj ka pura rashifal aapke DM me bhej diya hai 📩 Check karein 🙏\n"
        . "✨ {rashi} rashi walo, aaj ka detail rashifal DM me gaya hai 📩 Inbox dekhiye 🙏\n"
        . '🙏 {rashi} rashi ka aaj ka bhavishya DM me bheja hai 📩 Shubh din ho ✨';

    /** Link wala reply fail ho to ye (bina link) — Instagram link wale comment rok deta hai. */
    public const RASHI_REPLY_NO_LINK = '🔮 {rashi} rashi ka aaj ka pura rashifal aapke DM me bhej diya hai 📩 Check karein 🙏';

    /** Rashi comment karne wale ko DM. Har line = ek message. */
    public const DEFAULT_RASHI_DMS = "🙏 Namaste! {rashi} rashi ka aaj ka pura rashifal yahan padhein 👇 {url} Roz ke rashifal ke liye follow karein 🔔\n"
        . "🔮 Aapke liye 👇 {rashi} rashi ka aaj ka bhavishya {url} Shubh din ho 🙏\n"
        . '✨ {rashi} rashi ka aaj ka detail rashifal 👇 {url} Dosto ko bhi bhejein 💫';

    /**
     * Rashi ke naam — Gujarati, Hindi, Roman/English. Key = dikhane wala naam.
     * Lambe naam pehle (jaise "vrushchik" se pehle "vrushabh" galti se match na ho).
     */
    public const RASHI_NAMES = [
        'Mesh'      => ['મેષ', 'मेष', 'mesha', 'mesh', 'aries'],
        'Vrushabh'  => ['વૃષભ', 'वृषभ', 'vrishabha', 'vrishabh', 'vrushabh', 'vrushab', 'taurus'],
        'Mithun'    => ['મિથુન', 'मिथुन', 'mithuna', 'mithun', 'gemini'],
        'Kark'      => ['કર્ક', 'कर्क', 'karka', 'kark', 'cancer'],
        'Sinh'      => ['સિંહ', 'सिंह', 'simha', 'sinh', 'leo'],
        'Kanya'     => ['કન્યા', 'कन्या', 'kanya', 'virgo'],
        'Tula'      => ['તુલા', 'तुला', 'tula', 'libra'],
        'Vrushchik' => ['વૃશ્ચિક', 'वृश्चिक', 'vrishchik', 'vrushchik', 'vruschik', 'scorpio'],
        'Dhan'      => ['ધન', 'धनु', 'धन', 'dhanu', 'dhanus', 'sagittarius'],
        'Makar'     => ['મકર', 'मकर', 'makar', 'makara', 'capricorn'],
        'Kumbh'     => ['કુંભ', 'कुंभ', 'कुम्भ', 'kumbha', 'kumbh', 'aquarius'],
        'Meen'      => ['મીન', 'मीन', 'meena', 'meen', 'pisces'],
    ];

    /**
     * Webhook verification for Meta App (GET request).
     */
    public function verify(Request $request)
    {
        $expected = (string) config('services.instagram_webhook.verify_token');
        $token    = (string) $request->query('hub_verify_token', '');

        if ($request->query('hub_mode') === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * Receive and auto-reply to Instagram comments (POST request).
     */
    public function handle(Request $request, InstagramService $instagram)
    {
        if (! $this->validSignature($request)) {
            Log::warning('Instagram webhook: invalid/missing signature');

            return response('Forbidden', 403);
        }

        $entries = $request->input('entry', []);
        Log::info('Instagram webhook event', ['entries' => is_array($entries) ? count($entries) : 0]);

        foreach ((array) $entries as $entry) {
            $accountId = (string) ($entry['id'] ?? '');
            $userId = $this->userForAccount($accountId);

            if (! $userId) {
                continue;
            }

            $replyOn = Setting::getFor($userId, 'ig_auto_reply_enabled', '0') === '1';
            $dmOn    = Setting::getFor($userId, 'ig_auto_dm_enabled', '0') === '1'
                || Setting::getFor($userId, 'ig_keyword_dm_enabled', '0') === '1'
                || Setting::getFor($userId, 'ig_all_dm_enabled', '0') === '1';
            $rashiOn = Setting::getFor($userId, 'ig_rashi_reply_enabled', '0') === '1';
            if (! $replyOn && ! $dmOn && ! $rashiOn) {
                continue;
            }

            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? '') !== 'comments') {
                    continue;
                }

                $value     = $change['value'] ?? [];
                $commentId = (string) ($value['id'] ?? '');
                $text      = trim((string) ($value['text'] ?? ''));
                $fromId    = (string) ($value['from']['id'] ?? '');

                // Apne hi comment/reply ko reply mat karo
                if ($fromId !== '' && $fromId === $accountId) {
                    continue;
                }

                // Comment id sirf digits — Graph URL path me kuch aur na ghuse
                if (! ctype_digit($commentId) || $text === '') {
                    continue;
                }

                // Meta same event dobara bhej sakta hai — ek comment ko ek hi reply/DM
                if (! Cache::add("ig_webhook_reply.{$commentId}", true, now()->addDay())) {
                    continue;
                }

                $instagram->forUser($userId);

                $mediaId = (string) ($value['media']['id'] ?? '');

                // 🔮 Rashi comment → reply + DM me rashifal ka link (quiz wale reply ki jagah)
                if ($rashiOn && ($rashi = $this->rashiFor($userId, $mediaId, $text)) !== null) {
                    $this->rashiRespond($instagram, $userId, $commentId, $fromId, $mediaId, $rashi);
                    continue;
                }

                // Is reel ka saved answer (quiz/puzzle) — reply (sahi/galat) aur DM dono me kaam aata hai
                $answer  = $this->answerForMedia($userId, $mediaId);

                if ($replyOn) {
                    $this->replyToComment($instagram, $userId, $commentId, $text, $answer, $this->storyTypeForMedia($userId, $mediaId));
                }

                if ($dmOn) {
                    $this->sendDm($instagram, $userId, $commentId, $fromId, $mediaId, $text, $answer);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    /** X-Hub-Signature-256 = "sha256=" . HMAC-SHA256(raw body, app secret). */
    protected function validSignature(Request $request): bool
    {
        $secret = (string) config('services.instagram_webhook.app_secret');
        if ($secret === '') {
            Log::error('Instagram webhook: IG_APP_SECRET .env me set nahi — events reject ho rahe hain.');

            return false;
        }

        $header = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

        return $header !== '' && hash_equals($expected, $header);
    }

    /**
     * Webhook entry ka IG account id → hamara user. Pehle saved ig_user_id se match;
     * na mile (Instagram Login wale users aksar id khaali chhodte hain) aur sirf ek
     * user ne auto-reply ON kiya ho to wahi.
     */
    protected function userForAccount(string $accountId): ?int
    {
        if ($accountId !== '') {
            $match = Setting::where('key', 'ig_user_id')->where('value', $accountId)->value('user_id');
            if ($match) {
                return (int) $match;
            }
        }

        $enabled = Setting::whereIn('key', ['ig_auto_reply_enabled', 'ig_rashi_reply_enabled'])
            ->where('value', '1')->distinct()->pluck('user_id');

        return $enabled->count() === 1 ? (int) $enabled->first() : null;
    }

    /**
     * Comment ke hisaab se reply chuno. A/B/C/D (ya "Option B", "b)", "B.") → option wale
     * messages, warna general messages. Har textbox me kai lines ho sakti hain — har baar
     * random ek line, taaki har comment par bilkul same reply na jaaye (Instagram spam maanta hai).
     */
    protected function pickReply(int $userId, string $userText, ?string $answer = null, ?string $storyType = null): string
    {
        // Salah / Kahani / Nuskha… post → us type ka reply (quiz wala "jawab note ho gaya" nahi)
        if ($group = self::replyGroupFor($storyType)) {
            $lines = $this->lines(Setting::getFor($userId, "reply_tpl_{$group}"), self::TYPE_REPLIES[$group][2]);

            return $lines[array_rand($lines)];
        }

        if (preg_match('/^\s*(?:option\s*)?([a-d])\s*[.)!:]*\s*$/i', $userText, $m)) {
            $option = strtoupper($m[1]);

            // "Sahi/galat batao" ON aur reel ka sahi option pata hai → sahi ya galat wala reply
            $correct = $this->correctOption($answer);
            if ($correct !== null && Setting::getFor($userId, 'ig_judge_enabled', '0') === '1') {
                $right = $option === $correct;
                $lines = $this->lines(
                    Setting::getFor($userId, $right ? 'ig_correct_reply_template' : 'ig_wrong_reply_template'),
                    $right ? self::DEFAULT_CORRECT_REPLIES : self::DEFAULT_WRONG_REPLIES,
                );

                return str_replace(['{option}', '{correct}'], [$option, $correct], $lines[array_rand($lines)]);
            }

            $lines = $this->lines(Setting::getFor($userId, 'ig_auto_reply_option_template'), self::DEFAULT_OPTION_REPLIES);

            return str_replace('{option}', $option, $lines[array_rand($lines)]);
        }

        $lines = $this->lines(Setting::getFor($userId, 'ig_auto_reply_template'), self::DEFAULT_REPLIES);

        return $lines[array_rand($lines)];
    }

    /**
     * Commenter ko DM (Instagram "private reply" — ek comment par sirf ek, 7 din ke andar).
     *  1) Keyword DM ON aur comment me koi keyword (jaise LINK) → us keyword ka message
     *  2) warna Answer DM ON aur reel ka card answer wala hai → sahi jawab
     *  3) "Har DM ke upar link" ON → ye text sabse upar (aur 1/2 kuch na ho to sirf yahi)
     * Ek user ko ek reel par ek hi DM (kai comment kare to bhi) — spam na lage.
     */
    protected function sendDm(InstagramService $instagram, int $userId, string $commentId, string $fromId, string $mediaId, string $text, ?string $answer): void
    {
        $message = null;
        if (Setting::getFor($userId, 'ig_keyword_dm_enabled', '0') === '1') {
            $message = $this->keywordMessage((string) Setting::getFor($userId, 'ig_keyword_dm_rules'), $text, $answer);
        }
        if ($message === null && $answer !== null && Setting::getFor($userId, 'ig_auto_dm_enabled', '0') === '1') {
            $lines = $this->lines(Setting::getFor($userId, 'ig_auto_dm_template'), self::DEFAULT_DMS);
            $line = $lines[array_rand($lines)];
            // {answer} likhna bhool gaye to bhi jawab jaye — message ke neeche jod do
            if (! str_contains($line, '{answer}')) {
                $line .= ' {answer}';
            }
            $message = $this->fillAnswer($line, $answer);
        }
        // 3) "Har DM ke upar link" — ON ho to har comment karne wale ko DM jaata hai (sab reels):
        //    upar ye link/text, neeche keyword ya answer wala message (ho to).
        if (Setting::getFor($userId, 'ig_all_dm_enabled', '0') === '1') {
            $lines = $this->lines(Setting::getFor($userId, 'ig_all_dm_template'), '');
            if ($lines) {
                $top = $lines[array_rand($lines)];
                $message = $message === null ? $top : $top . "\n\n" . $message;
            }
        }
        if ($message === null) {
            Log::info('Instagram DM skipped', [
                'comment_id' => $commentId,
                'media_id'   => $mediaId,
                'reason'     => $answer === null
                    ? 'is reel ka answer save nahi (ya admin panel se post nahi hui) aur koi keyword match nahi'
                    : 'answer DM switch OFF aur koi keyword match nahi',
            ]);

            return;
        }

        $key = 'ig_dm.' . ($mediaId !== '' ? $mediaId : 'x') . '.' . ($fromId !== '' ? $fromId : $commentId);
        if (! Cache::add($key, true, now()->addDays(7))) {
            Log::info('Instagram DM skipped', [
                'comment_id' => $commentId,
                'media_id'   => $mediaId,
                'reason'     => 'is user ko is reel par pehle hi DM ja chuka (7 din me ek)',
            ]);

            return;
        }

        try {
            $res = Http::withToken((string) $instagram->token())->timeout(20)
                ->post($instagram->apiBase() . '/' . $instagram->nodeId() . '/messages', [
                    'recipient' => ['comment_id' => $commentId],
                    'message'   => ['text' => Str::limit($message, 950)],
                ]);

            Log::info('Instagram DM sent', [
                'comment_id'   => $commentId,
                'to_user'      => $fromId,
                'ok'           => $res->successful(),
                'message_id'   => $res->json('message_id'),
                'recipient_id' => $res->json('recipient_id'),
                'error'        => $res->json('error.message'),
            ]);

            if (! $res->successful()) {
                Cache::forget($key); // fail hua — user agla comment kare to dobara try
            }
        } catch (\Throwable $e) {
            Cache::forget($key);
            Log::error('Instagram DM failed', ['comment_id' => $commentId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Answer text se sahi option (A-D). Quiz answer "✅ Sahi jawab: C) Delhi" jaisa hota hai.
     * Ek se zyada alag option mile (kai sawaal wala card) ya koi na mile (puzzle) → null.
     */
    protected function correctOption(?string $answer): ?string
    {
        if ($answer === null || ! preg_match_all('/(?<![A-Za-z])([A-D])\)/', $answer, $m)) {
            return null;
        }

        $letters = array_unique($m[1]);

        return count($letters) === 1 ? reset($letters) : null;
    }

    /** Is reel (IG media id) wale card ka answer — sirf isi user ka card, answer ho tab. */
    protected function answerForMedia(int $userId, string $mediaId): ?string
    {
        if (! ctype_digit($mediaId)) {
            return null;
        }

        $card = PartCard::with('part.story')->where('ig_media_id', $mediaId)->first();
        $answer = trim((string) $card?->answer_text);

        return $answer !== '' && (int) $card->part?->story?->user_id === $userId ? $answer : null;
    }

    /**
     * Keyword rules — har line "KEYWORD = message", ek line me kai keyword comma se
     * ("LINK, LINKS = …"). Same keyword ki kai lines = random me se ek. Comment me
     * keyword poora shabd hona chahiye (case ignore). {answer} wala rule sirf answer
     * wali reel par chalta hai.
     */
    protected function keywordMessage(string $rules, string $comment, ?string $answer): ?string
    {
        $matches = [];

        foreach (preg_split('/\R/u', $rules) as $line) {
            if (! str_contains($line, '=')) {
                continue;
            }
            [$keys, $msg] = array_map('trim', explode('=', $line, 2));
            if ($msg === '' || (str_contains($msg, '{answer}') && $answer === null)) {
                continue;
            }

            foreach (array_filter(array_map('trim', explode(',', $keys)), 'strlen') as $kw) {
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kw, '/') . '(?![\p{L}\p{N}])/iu', $comment)) {
                    $matches[] = $msg;
                    break;
                }
            }
        }

        return $matches ? $this->fillAnswer($matches[array_rand($matches)], (string) $answer) : null;
    }

    /** {answer} ko alag paragraph me daalo, taaki DM me saaf dikhe. */
    protected function fillAnswer(string $message, string $answer, string $placeholder = '{answer}'): string
    {
        $text = str_replace($placeholder, "\n\n{$answer}\n\n", $message);
        $text = preg_replace('/[ \t]*\n[ \t]*/', "\n", $text); // line ke aage/peeche ke space

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * YouTube jaise platform ke liye jahan DM hota hi nahi: true ho to "DM / inbox / 📩" wali lines
     * chhod di jaati hain (jab tak koi aur line bachi ho). youtube:auto-reply ise ON karta hai.
     */
    public bool $skipDmLines = false;

    public const DM_PATTERN = '/\bDM\b|inbox|📩/iu';

    /** Textbox ki non-empty lines; khaali ho to default ki lines. */
    protected function lines(?string $text, string $default): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text)), 'strlen'))
            ?: array_values(array_filter(array_map('trim', preg_split('/\R/u', $default)), 'strlen'));

        if ($this->skipDmLines) {
            $lines = array_values(array_filter($lines, fn (string $line) => ! preg_match(self::DM_PATTERN, $line))) ?: $lines;
        }

        return $lines;
    }

    /**
     * Comment me rashi ka naam → us rashi ka naam; Rashifal post par bina naam ke
     * comment → '' ("Aapki"); warna null (rashi wala rule nahi lagta).
     *
     * Dusri posts par sirf tab jab comment lagbhag sirf rashi ho (max 3 shabd) —
     * warna "dhan", "singh", "leo" jaise shabd har jagah match ho jaate.
     */
    protected function rashiFor(int $userId, string $mediaId, string $text): ?string
    {
        $found = $this->rashiInText($text);
        $isRashifalPost = $this->isRashifalMedia($userId, $mediaId);

        if ($isRashifalPost) {
            return $found ?? '';
        }

        $words = preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\p{M}\p{N}\s]/u', ' ', $text)), -1, PREG_SPLIT_NO_EMPTY);

        return $found !== null && count($words) <= 3 ? $found : null;
    }

    /** Text me pehli rashi (comment me jis naam se likhi, wahi). */
    public function rashiInText(string $text): ?string
    {
        foreach (self::RASHI_NAMES as $names) {
            foreach ($names as $name) {
                // \p{M} — Gujarati/Hindi matra bhi shabd ka hissa (ધન ≠ ધનવાન)
                if (preg_match('/(?<![\p{L}\p{M}])' . preg_quote($name, '/') . '(?![\p{L}\p{M}])/iu', $text, $m)) {
                    return preg_match('/^[a-z]+$/i', $m[0]) ? ucfirst(strtolower($m[0])) : $m[0];
                }
            }
        }

        return null;
    }

    /** Is media (IG) wale card ki story ka type — sirf isi user ka card. */
    protected function storyTypeForMedia(int $userId, string $mediaId): ?string
    {
        if (! ctype_digit($mediaId)) {
            return null;
        }

        $story = PartCard::with('part.story')->where('ig_media_id', $mediaId)->first()?->part?->story;

        return $story && (int) $story->user_id === $userId ? $story->type : null;
    }

    /** Ye media id admin panel se post hua Rashifal card hai? */
    protected function isRashifalMedia(int $userId, string $mediaId): bool
    {
        if (! ctype_digit($mediaId)) {
            return false;
        }

        $card = PartCard::with('part.story')->where('ig_media_id', $mediaId)->first();

        return $card !== null
            && in_array($card->part?->story?->type, ['rashifal', 'rashifal_short'], true)
            && (int) $card->part->story->user_id === $userId;
    }

    /** Rashi comment → public reply (link ke saath) + DM (link). */
    protected function rashiRespond(InstagramService $instagram, int $userId, string $commentId, string $fromId, string $mediaId, string $rashi): void
    {
        $url  = trim((string) Setting::getFor($userId, 'ig_rashi_url')) ?: self::DEFAULT_RASHI_URL;
        $name = $rashi !== '' ? $rashi : 'Aapki';
        $fill = fn (string $line) => str_replace(['{rashi}', '{url}'], [$name, $url], $line);

        // 1) Comment reply
        $token = $instagram->token();
        if ($token) {
            $lines = $this->lines(Setting::getFor($userId, 'ig_rashi_reply_template'), self::DEFAULT_RASHI_REPLIES);
            // Link wala comment Instagram chhupa deta hai (API "ok" bolti hai, par reply dikhta nahi).
            // Isliye default: reply me link NAHI — sirf "DM check karo"; link DM me jaata hai.
            if (Setting::getFor($userId, 'ig_rashi_reply_link', '1') !== '1') {
                $lines = array_values(array_filter($lines, fn ($l) => ! str_contains($l, '{url}') && ! preg_match('#https?://#i', $l)))
                    ?: $this->lines(null, self::DEFAULT_RASHI_REPLIES_NO_LINK);
            }
            $status = ['at' => now()->toIso8601String(), 'comment' => $rashi ?: '—', 'ok' => false, 'error' => null, 'fallback' => null];
            try {
                $res = $this->postReply($instagram, $token, $commentId, $fill($lines[array_rand($lines)]));
                $status['ok']    = $res->successful();
                $status['error'] = $res->successful() ? null : ($res->json('error.message') ?: 'HTTP ' . $res->status());
                Log::info('Instagram rashi reply sent', ['comment_id' => $commentId, 'rashi' => $rashi, 'ok' => $res->successful(), 'error' => $res->json('error.message')]);

                // Instagram aksar link wala comment reply rok deta hai (spam) — bina link ke dobara
                if (! $res->successful()) {
                    $retry = $this->postReply($instagram, $token, $commentId, str_replace('{rashi}', $name, self::RASHI_REPLY_NO_LINK));
                    $status['fallback'] = $retry->successful() ? 'ok' : ($retry->json('error.message') ?: 'HTTP ' . $retry->status());
                    Log::info('Instagram rashi reply (bina link) sent', ['comment_id' => $commentId, 'ok' => $retry->successful(), 'error' => $retry->json('error.message')]);
                }
            } catch (\Throwable $e) {
                $status['error'] = $e->getMessage();
                Log::error('Instagram rashi reply failed', ['comment_id' => $commentId, 'error' => $e->getMessage()]);
            }
            // Settings box me dikhane ke liye — log khole bina pata chale
            Cache::forever("ig_rashi_last_reply.{$userId}", $status);
        }

        // 2) DM — ek user ko ek post par ek hi (7 din)
        if (Setting::getFor($userId, 'ig_rashi_dm_enabled', '1') !== '1') {
            return;
        }
        $key = 'ig_dm.' . ($mediaId !== '' ? $mediaId : 'x') . '.' . ($fromId !== '' ? $fromId : $commentId);
        if (! Cache::add($key, true, now()->addDays(7))) {
            Log::info('Instagram rashi DM skipped', ['comment_id' => $commentId, 'reason' => 'is user ko is post par pehle hi DM ja chuka']);

            return;
        }

        $lines = $this->lines(Setting::getFor($userId, 'ig_rashi_dm_template'), self::DEFAULT_RASHI_DMS);
        $line  = $lines[array_rand($lines)];
        if (! str_contains($line, '{url}')) {
            $line .= ' {url}';
        }
        // Link alag paragraph me — DM me saaf dikhe aur click ho
        $message = $this->fillAnswer(str_replace('{rashi}', $name, $line), $url, '{url}');

        try {
            $res = Http::withToken((string) $token)->timeout(20)
                ->post($instagram->apiBase() . '/' . $instagram->nodeId() . '/messages', [
                    'recipient' => ['comment_id' => $commentId],
                    'message'   => ['text' => Str::limit($message, 950)],
                ]);
            Log::info('Instagram rashi DM sent', ['comment_id' => $commentId, 'ok' => $res->successful(), 'error' => $res->json('error.message')]);
            if (! $res->successful()) {
                Cache::forget($key);
            }
        } catch (\Throwable $e) {
            Cache::forget($key);
            Log::error('Instagram rashi DM failed', ['comment_id' => $commentId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Doosre platform (Facebook) ke comment ke liye reply text — Instagram wale hi templates/settings:
     * rashi comment → rashi reply (link ke saath, FB link wale comment nahi chhupata),
     * warna quiz A/B/C/D (sahi/galat) ya general reply. null = is comment par reply nahi banta.
     */
    public function replyTextFor(int $userId, string $text, ?string $answer, bool $isRashifalPost, ?string $storyType = null): ?string
    {
        if (Setting::getFor($userId, 'ig_rashi_reply_enabled', '0') === '1') {
            $found = $this->rashiInText($text);
            $words = preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\p{M}\p{N}\s]/u', ' ', $text)), -1, PREG_SPLIT_NO_EMPTY);
            $rashi = $isRashifalPost ? ($found ?? '') : ($found !== null && count($words) <= 3 ? $found : null);

            if ($rashi !== null) {
                $url   = trim((string) Setting::getFor($userId, 'ig_rashi_url')) ?: self::DEFAULT_RASHI_URL;
                $lines = $this->lines(Setting::getFor($userId, 'ig_rashi_reply_template'), self::DEFAULT_RASHI_REPLIES);

                return str_replace(['{rashi}', '{url}'], [$rashi !== '' ? $rashi : 'Aapki', $url], $lines[array_rand($lines)]);
            }
        }

        return $this->pickReply($userId, $text, $answer, $storyType);
    }

    /** Comment ka public reply (Graph API). */
    protected function postReply(InstagramService $instagram, string $token, string $commentId, string $message): \Illuminate\Http\Client\Response
    {
        return Http::asForm()->timeout(20)->post($instagram->apiBase() . "/{$commentId}/replies", [
            'message'      => $message,
            'access_token' => $token,
        ]);
    }

    /**
     * Post reply to user comment.
     */
    protected function replyToComment(InstagramService $instagram, int $userId, string $commentId, string $userText, ?string $answer, ?string $storyType = null): void
    {
        $token = $instagram->token();
        if (! $token) {
            return;
        }

        $replyText = $this->pickReply($userId, $userText, $answer, $storyType);

        try {
            $res = Http::asForm()->timeout(20)->post($instagram->apiBase() . "/{$commentId}/replies", [
                'message'      => $replyText,
                'access_token' => $token,
            ]);

            Log::info('Instagram auto-reply sent', ['comment_id' => $commentId, 'ok' => $res->successful(), 'error' => $res->json('error.message')]);
        } catch (\Throwable $e) {
            Log::error('Instagram auto-reply failed', ['comment_id' => $commentId, 'error' => $e->getMessage()]);
        }
    }
}
