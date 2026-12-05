<?php

namespace App\Support;

/**
 * 📋 Gujarat Constable Special 2026 — "Jaankari" (details) wali animated video ke vishay aur unke TATHYA.
 *
 * Tathya Gujarat Police Bharti Board ki sarkari jaherat GPRB/202627/1 (Lokrakshak cadre, vistrit soochna,
 * ojas.gujarat.gov.in) se liye gaye hain — 05-12-2026 ko PDF se milaye gaye. Gujarati me hi rakhe hain taaki AI
 * ko anuvaad na karna pade (anuvaad me "અનુસૂચિત જનજાતિ" ka "અનુસૂચિત જાતિ" ban jaata tha).
 * AI in tathyon ke BAHAR koi ank, tareekh ya niyam nahi likhta (ShayariStudioAiService::generateConstableGuide);
 * studio me ye tathya dikhte aur badle ja sakte hain — board koi sudhaar nikale to wahin theek kar lein.
 *
 * `points`: video me kitne mudde (studio ka default).
 * `layout`: 'chart' = har point ke saath marks ki patti (bar);  'list' = point + mukhya ank.
 * `deco`:   'run' = upar daudta hua khiladi (daud wale vishay).
 * `tips`:   true = taiyari ki aam salah bhi (sarkari niyam nahi) — jaise daud ki practice.
 * `until`:  is tareekh ke baad vishay purana (studio me chetavni) — jaise arji ki aakhri tareekh.
 */
class ConstableGuide
{
    /** stories.type — quiz se alag, taaki comment-reply "jawab note ho gaya" jaisa quiz wala jawab na de. */
    public const TYPE = 'constable_guide';

    public const TITLE = 'Gujarat Constable Special 2026 — Jaankari';

    public const SOURCE = 'GPRB/202627/1';

    /** Video ki aakhri line (awaaz) — AI nahi likhta, hamesha yahi: sarkari jaherat dekhne ki yaad + sawaal ka nyota. */
    public const OUTRO = 'પૂરી અને તાજી માહિતી માટે ઓજસ પરની સત્તાવાર જાહેરાત જરૂર જુઓ. તમારો સવાલ કોમેન્ટમાં પૂછો.';

    /** Aakhri drishya ki badi line. */
    public const CTA = 'તમારો સવાલ કોમેન્ટમાં પૂછો';

    /** Video me upar dikhne wali "strot" ki do line: sarkari tathya wale vishay / taiyari ki salah wale vishay. */
    public const SOURCE_LINE = "સ્ત્રોત: સત્તાવાર જાહેરાત\n" . self::SOURCE;

    public const TIPS_LINE = "તૈયારી માટે સામાન્ય સલાહ\nનિયમ: જાહેરાત " . self::SOURCE;

    public const TOPICS = [
        'syllabus' => [
            'points' => 6, 'label' => 'લેખિત પરીક્ષાનો સિલેબસ', 'emoji' => '📚', 'layout' => 'chart', 'deco' => 'none',
            'facts' => "લેખિત પરીક્ષા (Objective MCQ Test): કુલ 200 પ્રશ્ન, 200 ગુણ, સમય 3 કલાક (180 મિનિટ). દરેક પ્રશ્ન 1 ગુણનો.\n"
                . "Part A — 80 ગુણ: રીઝનિંગ અને ડેટા ઇન્ટરપ્રિટેશન 30 ગુણ; ક્વોન્ટિટેટિવ એપ્ટિટ્યૂડ (ગણિત) 30 ગુણ; ગુજરાતી ભાષાનું કોમ્પ્રિહેન્શન 20 ગુણ.\n"
                . "Part B — 120 ગુણ: ભારતનું બંધારણ 30 ગુણ; કરંટ અફેર્સ, સાયન્સ એન્ડ ટેકનોલોજી અને જનરલ નોલેજ 40 ગુણ; ગુજરાત અને ભારતનો ઇતિહાસ, સાંસ્કૃતિક વારસો અને ભૂગોળ 50 ગુણ.\n"
                . "Part A અને Part B બંનેમાં અલગ-અલગ ઓછામાં ઓછા 40% ગુણ જરૂરી (Part A માં 32, Part B માં 48).\n"
                . 'જાહેરાતમાં વિષયોના ફક્ત નામ અને ગુણ આપ્યા છે — ટોપિક પ્રમાણે યાદી નથી.',
        ],
        'focus' => [
            'points' => 6, 'label' => 'કયા વિષય પર વધુ ધ્યાન આપવું', 'emoji' => '🎯', 'layout' => 'chart', 'deco' => 'none',
            'facts' => "લેખિત પરીક્ષા 200 ગુણની. ગુણના ક્રમમાં વિષયો: ગુજરાત અને ભારતનો ઇતિહાસ, સાંસ્કૃતિક વારસો અને ભૂગોળ 50 ગુણ; કરંટ અફેર્સ, સાયન્સ એન્ડ ટેકનોલોજી અને જનરલ નોલેજ 40 ગુણ; ભારતનું બંધારણ 30 ગુણ; રીઝનિંગ અને ડેટા ઇન્ટરપ્રિટેશન 30 ગુણ; ક્વોન્ટિટેટિવ એપ્ટિટ્યૂડ (ગણિત) 30 ગુણ; ગુજરાતી કોમ્પ્રિહેન્શન 20 ગુણ.\n"
                . "Part B (બંધારણ + કરંટ અફેર્સ / સાયન્સ / જનરલ નોલેજ + ઇતિહાસ-વારસો-ભૂગોળ) = 120 ગુણ; Part A (રીઝનિંગ + ગણિત + ગુજરાતી) = 80 ગુણ.\n"
                . "બંને Part માં અલગ-અલગ 40% જરૂરી: Part A માં ઓછામાં ઓછા 32 અને Part B માં ઓછામાં ઓછા 48 ગુણ — એટલે કોઈ પણ Part છોડી શકાય નહીં.\n"
                . 'મેરિટ Part A + Part B ના કુલ ગુણ (200 માંથી) પરથી બને છે. દરેક ખોટા જવાબ માટે 0.25 ગુણ કપાય છે.',
        ],
        'negative' => [
            'points' => 4, 'label' => "નેગેટિવ માર્કિંગ અને 'E' વિકલ્પ", 'emoji' => '⚠️', 'layout' => 'list', 'deco' => 'none',
            'facts' => "દરેક સાચા જવાબનો 1 ગુણ. દરેક ખોટા જવાબ માટે 0.25 ગુણ કપાય છે (એટલે 4 ખોટા જવાબ = 1 ગુણનું નુકસાન).\n"
                . "દરેક પ્રશ્નમાં પાંચમો વિકલ્પ \"E\" — \"Not Attempted\" હોય છે. જવાબ ન આવડે તો E પસંદ કરો: E પસંદ કરવાથી કોઈ ગુણ કપાતો નથી.\n"
                . "કોઈ પણ વિકલ્પ પસંદ ન કરો (ખાલી છોડો) તો 0.25 ગુણ કપાય છે. એક કરતાં વધુ વિકલ્પ પસંદ કરો તો 0.25 ગુણ કપાય છે. OMR શીટમાં સફેદ શાહી (White Ink) વાપરો તો જવાબ ખોટો ગણાય અને 0.25 ગુણ કપાય છે.\n"
                . 'Part A અને Part B બંનેમાં અલગ-અલગ ઓછામાં ઓછા 40% ગુણ જરૂરી છે.',
        ],
        'running' => [
            'points' => 5, 'label' => 'દોડ અને શારીરિક કસોટી', 'emoji' => '🏃', 'layout' => 'list', 'deco' => 'run',
            'facts' => "શારીરિક કસોટી (Physical Test) પહેલો તબક્કો છે અને ફક્ત ક્વોલિફાઇંગ છે — તેના ગુણ મેરિટમાં ગણાતા નથી.\n"
                . "દોડ: પુરુષ — 5000 મીટર, વધુમાં વધુ 25 મિનિટમાં. મહિલા — 1600 મીટર, વધુમાં વધુ 9 મિનિટ 30 સેકન્ડમાં. માજી સૈનિક (એક્સ-સર્વિસમેન) — 2400 મીટર, વધુમાં વધુ 12 મિનિટ 30 સેકન્ડમાં.\n"
                . "દોડમાં પાસ થનારની શારીરિક માપદંડ કસોટી (Physical Standard Test) થાય છે: પુરુષ — ઊંચાઈ 165 સે.મી. (મૂળ ગુજરાતના અનુસૂચિત જનજાતિ (ST) ના ઉમેદવારો માટે 162 સે.મી.), છાતી ફુલાવ્યા વગર 79 સે.મી. અને ફુલાવેલી 84 સે.મી. (ઓછામાં ઓછો 5 સે.મી. ફુલાવો જરૂરી). મહિલા — ઊંચાઈ 155 સે.મી. (મૂળ ગુજરાતના અનુસૂચિત જનજાતિ (ST) ના ઉમેદવારો માટે 150 સે.મી.).\n"
                . 'દોડ અને માપ બંનેમાં પાસ થનાર ઉમેદવારોને જ લેખિત પરીક્ષા (MCQ Test) માં બોલાવાય છે.',
        ],
        'running_tips' => [
            'points' => 5, 'label' => 'દોડની તૈયારી કેવી રીતે કરવી', 'emoji' => '👟', 'layout' => 'list', 'deco' => 'run', 'tips' => true,
            'facts' => "લક્ષ્ય (સરકારી નિયમ): પુરુષ 5000 મીટર 25 મિનિટમાં; મહિલા 1600 મીટર 9 મિનિટ 30 સેકન્ડમાં; માજી સૈનિક 2400 મીટર 12 મિનિટ 30 સેકન્ડમાં. દોડ ફક્ત ક્વોલિફાઇંગ છે.\n"
                . "ગણતરી: 400 મીટરના ટ્રેક પર પુરુષના 5000 મીટર = સાડા બાર (12.5) રાઉન્ડ, દરેક રાઉન્ડ લગભગ 2 મિનિટમાં (1 કિલોમીટર = 5 મિનિટ). મહિલાના 1600 મીટર = 4 રાઉન્ડ, દરેક રાઉન્ડ લગભગ 2 મિનિટ 22 સેકન્ડમાં. માજી સૈનિકના 2400 મીટર = 6 રાઉન્ડ, દરેક રાઉન્ડ લગભગ 2 મિનિટ 5 સેકન્ડમાં.\n"
                . 'તૈયારી માટે સામાન્ય સલાહ (આ સરકારી નિયમ નથી, ફક્ત સૂચન): ધીમે-ધીમે અંતર વધારો; અઠવાડિયામાં 4-5 દિવસ દોડો અને 1-2 દિવસ આરામ; ક્યારેક ધીમી લાંબી દોડ, ક્યારેક ઝડપી-ધીમી (ઇન્ટરવલ) દોડ; અઠવાડિયામાં એક વાર પૂરું અંતર ઘડિયાળ સાથે; દોડ પહેલાં વોર્મ-અપ અને પછી સ્ટ્રેચિંગ; યોગ્ય બૂટ; પૂરતું પાણી અને ઊંઘ; કસોટીના 2-3 દિવસ પહેલાં હળવો અભ્યાસ; કોઈ બીમારી કે ઈજા હોય તો ડોક્ટરની સલાહ લો.',
        ],
        'process' => [
            'points' => 5, 'label' => 'ભરતીની પ્રક્રિયા — સ્ટેપ બાય સ્ટેપ', 'emoji' => '🪜', 'layout' => 'list', 'deco' => 'none',
            'facts' => "તબક્કો 1: ઓનલાઇન અરજી ફક્ત ojas.gujarat.gov.in પર.\n"
                . "તબક્કો 2: શારીરિક કસોટી (ફક્ત ક્વોલિફાઇંગ): પહેલા દોડ (Physical Efficiency Test), પછી માપ (Physical Standard Test — ઊંચાઈ / છાતી).\n"
                . "તબક્કો 3: લેખિત પરીક્ષા — Objective MCQ Test, 200 પ્રશ્ન, 200 ગુણ, 3 કલાક.\n"
                . "તબક્કો 4: મેરિટ = MCQ ના ગુણ + વિશેષ ગુણ: NCC \"C\" સર્ટિફિકેટના 2 ગુણ; રાષ્ટ્રીય રક્ષા યુનિવર્સિટી અથવા નેશનલ ફોરેન્સિક સાયન્સ યુનિવર્સિટીના કોર્સના 3 થી 10 ગુણ (1 વર્ષ 3, 2 વર્ષ 5, 3 વર્ષ 8, 4 વર્ષ કે વધુ 10); માન્ય રમતવીરને MCQ ના ગુણના 5%; વિધવા મહિલાને MCQ ના ગુણના 5%.\n"
                . "તબક્કો 5: મેરિટના આધારે જગ્યાના આશરે 2 ગણા ઉમેદવારોની દસ્તાવેજ ચકાસણી, પછી આખરી પસંદગી યાદી.\n"
                . 'નિમણૂક પર પહેલા 5 વર્ષ ફિક્સ પગાર ₹26,000 માસિક, પછી નિયમિત પગાર ધોરણ.',
        ],
        'eligibility' => [
            'points' => 5, 'label' => 'લાયકાત: ઉંમર, શિક્ષણ, ઊંચાઈ', 'emoji' => '✅', 'layout' => 'list', 'deco' => 'none',
            'facts' => "શૈક્ષણિક લાયકાત: ધોરણ 12 (હાયર સેકન્ડરી / HSC) પાસ અથવા સરકાર માન્ય સમકક્ષ લાયકાત. કોમ્પ્યુટરનું બેઝિક જ્ઞાન જરૂરી. ગુજરાતી અથવા હિન્દી અથવા બંને ભાષાનું જ્ઞાન.\n"
                . "ઉંમર: તા. 16-12-2026 ના રોજ ઓછામાં ઓછી 18 અને વધુમાં વધુ 33 વર્ષ (જન્મ 16-12-1993 થી 16-12-2008 વચ્ચે).\n"
                . "ઉંમરમાં છૂટછાટ: જનરલ કેટેગરીની મહિલા 5 વર્ષ; અનામત કેટેગરીના પુરુષ 5 વર્ષ; અનામત કેટેગરીની મહિલા 10 વર્ષ (મહત્તમ 45 વર્ષ); રમતવીરોને આ ઉપરાંત 5 વર્ષ વધુ (મહત્તમ 45 વર્ષ); માજી સૈનિકને તેમની ફરજનો સમયગાળો + 3 વર્ષ.\n"
                . "શારીરિક માપ: પુરુષ ઊંચાઈ 165 સે.મી. (મૂળ ગુજરાતના અનુસૂચિત જનજાતિ (ST) માટે 162 સે.મી.), છાતી 79 સે.મી. અને ફુલાવેલી 84 સે.મી.; મહિલા ઊંચાઈ 155 સે.મી. (મૂળ ગુજરાતના અનુસૂચિત જનજાતિ (ST) માટે 150 સે.મી.).\n"
                . 'અનામતનો લાભ ફક્ત મૂળ ગુજરાતના SC / ST / SEBC / EWS ઉમેદવારોને.',
        ],
        'apply' => [
            'points' => 4, 'label' => 'અરજી અને મહત્વની તારીખો', 'emoji' => '📝', 'layout' => 'list', 'deco' => 'none', 'until' => '2026-12-16',
            'facts' => "જાહેરાત ક્રમાંક GPRB/202627/1 — ગુજરાત પોલીસ ભરતી બોર્ડ, લોકરક્ષક કેડર. કુલ જગ્યા 12,752: બિન હથિયારી પોલીસ કોન્સ્ટેબલ 8,233; હથિયારી પોલીસ કોન્સ્ટેબલ 1,132; હથિયારી પોલીસ કોન્સ્ટેબલ (SRPF) 3,107; જેલ સિપાઈ (પુરુષ) 251; જેલ સિપાઈ (મહિલા) 29. જગ્યાની સંખ્યામાં ફેરફાર થઈ શકે છે.\n"
                . "અરજી ફક્ત ઓનલાઇન: ojas.gujarat.gov.in પર તા. 26-11-2026 (બપોરે 2 વાગ્યા) થી તા. 16-12-2026 (રાત્રે 11:59 વાગ્યા) સુધી. ટપાલ, રૂબરૂ કે ઇ-મેઇલથી અરજી માન્ય નથી.\n"
                . "ફી: જનરલ કેટેગરીના ઉમેદવાર ₹100 (+ બેંક ચાર્જ); EWS, SC, ST, SEBC અને માજી સૈનિકને ફી નથી.\n"
                . 'ફોટો અને સહીની ઇમેજ 15 KB થી મોટી નહીં. અરજી કન્ફર્મ કરી પ્રિન્ટ પોતાની પાસે રાખો.',
        ],
    ];

    /** Vishay ka data (key ke saath) ya null. */
    public static function get(?string $key): ?array
    {
        return isset(self::TOPICS[$key]) ? ['key' => $key] + self::TOPICS[$key] : null;
    }

    /** Is vishay ki "strot" wali line (video me upar). */
    public static function sourceLine(array $topic): string
    {
        return empty($topic['tips']) ? self::SOURCE_LINE : self::TIPS_LINE;
    }

    /** Kya ye vishay ab purana ho chuka (jaise arji ki aakhri tareekh nikal gayi)? */
    public static function expired(array $topic): bool
    {
        return ! empty($topic['until']) && now()->startOfDay()->gt($topic['until']);
    }
}
