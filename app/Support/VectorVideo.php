<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 🎨 Vector Video Studio — Remotion (video-studio/) se poori vector animation wali bhakti reels.
 *
 * Shlok kabhi AI nahi likhta: har kirdaar ke pakke shlok / mantra yahin hain (sarvajanik, sadiyon purane paath).
 * AI sirf subtitle, outro aur bolne wali lines likhta hai ({@see \App\Services\VectorVideoAiService}).
 * Gujarati video me shlok Devanagari se Gujarati lipi me badal jaata hai ({@see toGujarati()}) — shabd wahi.
 *
 * Har render ki apni "job" — storage/app/vector-video/{id}/ (script.json, status.json). Koi DB table nahi.
 */
class VectorVideo
{
    public const TYPE = 'vector_video';

    public const LANGUAGES = ['hindi' => 'हिंदी', 'gujarati' => 'ગુજરાતી'];

    /**
     * Kirdaar → naam, title, aakhri jaikara, hashtags, mauke aur PAKKE shlok (sarvajanik paath — AI kabhi nahi likhta).
     * Har shlok: [label, line1, line2]. Mauka: label, brief (AI ke liye), verse (default shlok).
     * Naya kirdaar: yahan entry + video-studio/src/deities/<Naam>.tsx + deities/index.ts.
     */
    public const DEITIES = [
        'hanuman' => [
            'label'    => '🐒 Hanuman ji',
            'name'     => 'Hanuman ji',
            'source'   => 'Hanuman Chalisa (Goswami Tulsidas)',
            'title'    => ['hindi' => 'जय श्री हनुमान', 'gujarati' => 'જય શ્રી હનુમાન'],
            'closing'  => ['hindi' => '॥ जय बजरंगबली ॥', 'gujarati' => '॥ જય બજરંગબલી ॥'],
            'intro'    => 'जय श्री राम। जय हनुमान।',
            'hashtags' => '#hanuman #hanumanji #jaihanuman #bajrangbali #hanumanchalisa #jaishreeram #bhakti #reels',
            'occasions' => [
                'mangalvar' => ['label' => 'Mangalvar vishesh', 'brief' => 'Mangalvar Hanuman ji ka din hai — har mangalvar Chalisa padhne ki prerna', 'verse' => 'doha_buddhi'],
                'shanivar'  => ['label' => 'Shanivar vishesh', 'brief' => 'Shanivar ko Hanuman ji ki pooja ki parampara — mann ka dar door ho', 'verse' => 'c_sharna'],
                'sankat'    => ['label' => 'Sankat Mochan', 'brief' => 'Mushkil samay me Hanuman ji ka naam — himmat aur bharosa', 'verse' => 'c_sankat_chhudave'],
                'vidya'     => ['label' => 'Vidya · Buddhi', 'brief' => 'Padhai karne wale bachchon / pariksha ke liye — buddhi aur vidya ki prarthana', 'verse' => 'c_vidyavan'],
                'swasthya'  => ['label' => 'Rog-peeda se raksha', 'brief' => 'Parivaar ki sehat ke liye prarthana (dawai ki jagah nahi — bas shraddha)', 'verse' => 'c_nasai'],
                'subah'     => ['label' => 'Subah ki shuruaat', 'brief' => 'Din ki shuruaat Hanuman ji ke naam se — shubh din ki kaamna', 'verse' => 'c_jay'],
                'jayanti'   => ['label' => 'Hanuman Jayanti', 'brief' => 'Hanuman Jayanti ki shubhkaamnayein', 'verse' => 'c_ramdoot'],
            ],
            'verses' => [
                'doha_guru'         => ['दोहा', 'श्रीगुरु चरन सरोज रज, निज मनु मुकुरु सुधारि ।', 'बरनउँ रघुबर बिमल जसु, जो दायकु फल चारि ॥'],
                'doha_buddhi'       => ['दोहा', 'बुद्धिहीन तनु जानिके, सुमिरौं पवन-कुमार ।', 'बल बुधि बिद्या देहु मोहिं, हरहु कलेस बिकार ॥'],
                'c_jay'             => ['चौपाई', 'जय हनुमान ज्ञान गुन सागर ।', 'जय कपीस तिहुँ लोक उजागर ॥'],
                'c_ramdoot'         => ['चौपाई', 'राम दूत अतुलित बल धामा ।', 'अंजनि-पुत्र पवनसुत नामा ॥'],
                'c_mahabir'         => ['चौपाई', 'महाबीर बिक्रम बजरंगी ।', 'कुमति निवार सुमति के संगी ॥'],
                'c_vidyavan'        => ['चौपाई', 'बिद्यावान गुनी अति चातुर ।', 'राम काज करिबे को आतुर ॥'],
                'c_sanjivan'        => ['चौपाई', 'लाय सजीवन लखन जियाये ।', 'श्रीरघुबीर हरषि उर लाये ॥'],
                'c_durgam'          => ['चौपाई', 'दुर्गम काज जगत के जेते ।', 'सुगम अनुग्रह तुम्हरे तेते ॥'],
                'c_sharna'          => ['चौपाई', 'सब सुख लहै तुम्हारी सरना ।', 'तुम रच्छक काहू को डर ना ॥'],
                'c_bhoot'           => ['चौपाई', 'भूत पिसाच निकट नहिं आवै ।', 'महाबीर जब नाम सुनावै ॥'],
                'c_nasai'           => ['चौपाई', 'नासै रोग हरै सब पीरा ।', 'जपत निरंतर हनुमत बीरा ॥'],
                'c_sankat_chhudave' => ['चौपाई', 'संकट तें हनुमान छुड़ावै ।', 'मन क्रम बचन ध्यान जो लावै ॥'],
                'c_ashtsiddhi'      => ['चौपाई', 'अष्ट सिद्धि नौ निधि के दाता ।', 'अस बर दीन जानकी माता ॥'],
                'c_ram_rasayan'     => ['चौपाई', 'राम रसायन तुम्हरे पासा ।', 'सदा रहो रघुपति के दासा ॥'],
                'c_sankat_katai'    => ['चौपाई', 'संकट कटै मिटै सब पीरा ।', 'जो सुमिरै हनुमत बलबीरा ॥'],
                'doha_pavantanay'   => ['दोहा', 'पवनतनय संकट हरन, मंगल मूरति रूप ।', 'राम लखन सीता सहित, हृदय बसहु सुर भूप ॥'],
            ],
        ],
        'ganesh' => [
            'label'    => '🐘 Ganesh ji',
            'name'     => 'Ganesh ji',
            'source'   => 'Ganesh ji ke shlok / Ganesh Chalisa / aarti',
            'title'    => ['hindi' => 'जय श्री गणेश', 'gujarati' => 'જય શ્રી ગણેશ'],
            'closing'  => ['hindi' => '॥ गणपति बप्पा मोरया ॥', 'gujarati' => '॥ ગણપતિ બાપ્પા મોરયા ॥'],
            'intro'    => 'गणपति बप्पा मोरया। जय श्री गणेश।',
            'hashtags' => '#ganesh #ganpati #ganpatibappamorya #ganeshji #vighnaharta #bhakti #reels',
            'occasions' => [
                'budhvar'   => ['label' => 'Budhvar vishesh', 'brief' => 'Budhvar Ganesh ji ka din hai — har budhvar Ganpati ko yaad karne ki prerna', 'verse' => 'vakratund'],
                'aarambh'   => ['label' => 'Shubh aarambh', 'brief' => 'Naye kaam ki shuruaat se pehle Ganesh ji ka naam — vighn door hon', 'verse' => 'vakratund'],
                'chaturthi' => ['label' => 'Ganesh Chaturthi', 'brief' => 'Ganesh Chaturthi ki shubhkaamnayein — bappa ka swagat', 'verse' => 'g_aarti'],
                'sankashti' => ['label' => 'Sankashti Chaturthi', 'brief' => 'Sankashti Chaturthi vrat — sankat door karne wale Ganpati', 'verse' => 'gajananam'],
                'vidya'     => ['label' => 'Vidya · Buddhi', 'brief' => 'Bachchon ki padhai / pariksha ke liye buddhi ke daata Ganesh ji', 'verse' => 'g_chalisa_doha'],
                'subah'     => ['label' => 'Subah ki shuruaat', 'brief' => 'Din ki shuruaat Ganpati ke naam se — shubh din ki kaamna', 'verse' => 'g_mantra'],
            ],
            'verses' => [
                'vakratund'      => ['श्लोक', 'वक्रतुण्ड महाकाय सूर्यकोटि समप्रभ ।', 'निर्विघ्नं कुरु मे देव सर्वकार्येषु सर्वदा ॥'],
                'gajananam'      => ['श्लोक', 'गजाननं भूतगणादि सेवितं, कपित्थ जम्बू फलचारु भक्षणम् ।', 'उमासुतं शोक विनाशकारकं, नमामि विघ्नेश्वर पादपङ्कजम् ॥'],
                'g_chalisa_doha' => ['दोहा', 'जय गणपति सदगुण सदन, कविवर बदन कृपाल ।', 'विघ्न हरण मंगल करण, जय जय गिरिजालाल ॥'],
                'g_aarti'        => ['आरती', 'जय गणेश जय गणेश, जय गणेश देवा ।', 'माता जाकी पार्वती, पिता महादेवा ॥'],
                'g_mantra'       => ['मंत्र', 'ॐ गं गणपतये नमः ।', 'ॐ गं गणपतये नमः ॥'],
            ],
        ],
        'shiv' => [
            'label'    => '🔱 Shiv ji (Mahadev)',
            'name'     => 'Shiv ji (Mahadev)',
            'source'   => 'Shiv mantra / shlok / Shiv Chalisa / aarti',
            'title'    => ['hindi' => 'हर हर महादेव', 'gujarati' => 'હર હર મહાદેવ'],
            'closing'  => ['hindi' => '॥ ॐ नमः शिवाय ॥', 'gujarati' => '॥ ૐ નમઃ શિવાય ॥'],
            'intro'    => 'हर हर महादेव। ॐ नमः शिवाय।',
            'hashtags' => '#mahadev #harharmahadev #shiv #bholenath #omnamahshivaya #shiva #bhakti #reels',
            'occasions' => [
                'somvar'        => ['label' => 'Somvar vishesh', 'brief' => 'Somvar Mahadev ka din hai — har somvar Bholenath ko yaad karne ki prerna', 'verse' => 'karpur'],
                'mahashivratri' => ['label' => 'Mahashivratri', 'brief' => 'Mahashivratri ki shubhkaamnayein — Shiv-Parvati ka paavan din', 'verse' => 'om_namah'],
                'shravan'       => ['label' => 'Shravan maas', 'brief' => 'Shravan ka mahina — Bholenath ki bhakti ka samay', 'verse' => 's_aarti'],
                'raksha'        => ['label' => 'Parivaar ki raksha', 'brief' => 'Parivaar ki sehat aur raksha ke liye prarthana (dawai ki jagah nahi — bas shraddha)', 'verse' => 'mrityunjay'],
                'pradosh'       => ['label' => 'Pradosh vrat', 'brief' => 'Pradosh vrat — shaam ki Shiv pooja', 'verse' => 's_chalisa_doha'],
                'subah'         => ['label' => 'Subah ki shuruaat', 'brief' => 'Din ki shuruaat Mahadev ke naam se — mann ki shanti', 'verse' => 'om_namah'],
            ],
            'verses' => [
                'om_namah'       => ['मंत्र', 'ॐ नमः शिवाय ।', 'ॐ नमः शिवाय ॥'],
                'mrityunjay'     => ['महामृत्युंजय मंत्र', 'ॐ त्र्यम्बकं यजामहे सुगन्धिं पुष्टिवर्धनम् ।', 'उर्वारुकमिव बन्धनान् मृत्योर्मुक्षीय मामृतात् ॥'],
                'karpur'         => ['श्लोक', 'कर्पूरगौरं करुणावतारं, संसारसारं भुजगेन्द्रहारम् ।', 'सदा वसन्तं हृदयारविन्दे, भवं भवानीसहितं नमामि ॥'],
                's_chalisa_doha' => ['दोहा', 'जय गणेश गिरिजा सुवन, मंगल मूल सुजान ।', 'कहत अयोध्यादास तुम, देहु अभय वरदान ॥'],
                's_aarti'        => ['आरती', 'ॐ जय शिव ओंकारा, स्वामी जय शिव ओंकारा ।', 'ब्रह्मा विष्णु सदाशिव, अर्द्धांगी धारा ॥'],
            ],
        ],
        'krishna' => [
            'label'    => '🪈 Krishna ji',
            'name'     => 'Shri Krishna',
            'source'   => 'Bhagavad Gita ke shlok / Krishna mantra',
            'title'    => ['hindi' => 'जय श्री कृष्ण', 'gujarati' => 'જય શ્રી કૃષ્ણ'],
            'closing'  => ['hindi' => '॥ राधे राधे ॥', 'gujarati' => '॥ રાધે રાધે ॥'],
            'intro'    => 'जय श्री कृष्ण। राधे राधे।',
            'hashtags' => '#krishna #shrikrishna #radheradhe #harekrishna #bhagavadgita #kanha #bhakti #reels',
            'occasions' => [
                'gita'        => ['label' => 'Gita ka gyan', 'brief' => 'Gita ki seekh — karm karo, phal ki chinta Krishna par chhodo', 'verse' => 'karmanye'],
                'janmashtami' => ['label' => 'Janmashtami', 'brief' => 'Janmashtami ki shubhkaamnayein — Kanha ka janm', 'verse' => 'krishnaya'],
                'dharma'      => ['label' => 'Dharm ki jeet', 'brief' => 'Jab-jab adharm badhta hai, Bhagwan aate hain — bharosa rakho', 'verse' => 'yada_yada'],
                'sharan'      => ['label' => 'Mushkil me sharan', 'brief' => 'Mushkil samay me Krishna ki sharan — chinta chhodo', 'verse' => 'sarvadharman'],
                'ekadashi'    => ['label' => 'Ekadashi', 'brief' => 'Ekadashi par Hari naam ka jaap', 'verse' => 'mahamantra'],
                'subah'       => ['label' => 'Subah ki shuruaat', 'brief' => 'Din ki shuruaat Krishna naam se — prem aur shanti', 'verse' => 'mahamantra'],
            ],
            'verses' => [
                'krishnaya'    => ['श्लोक', 'कृष्णाय वासुदेवाय हरये परमात्मने ।', 'प्रणतः क्लेशनाशाय गोविन्दाय नमो नमः ॥'],
                'karmanye'     => ['गीता 2.47', 'कर्मण्येवाधिकारस्ते मा फलेषु कदाचन ।', 'मा कर्मफलहेतुर्भूर्मा ते सङ्गोऽस्त्वकर्मणि ॥'],
                'yada_yada'    => ['गीता 4.7', 'यदा यदा हि धर्मस्य ग्लानिर्भवति भारत ।', 'अभ्युत्थानमधर्मस्य तदात्मानं सृजाम्यहम् ॥'],
                'sarvadharman' => ['गीता 18.66', 'सर्वधर्मान्परित्यज्य मामेकं शरणं व्रज ।', 'अहं त्वा सर्वपापेभ्यो मोक्षयिष्यामि मा शुचः ॥'],
                'mahamantra'   => ['महामंत्र', 'हरे कृष्ण हरे कृष्ण, कृष्ण कृष्ण हरे हरे ।', 'हरे राम हरे राम, राम राम हरे हरे ॥'],
            ],
        ],
        'durga' => [
            'label'    => '🌺 Mata Rani (Durga Maa)',
            'name'     => 'Mata Rani (Durga Maa)',
            'source'   => 'Durga Saptashati ke shlok',
            'title'    => ['hindi' => 'जय माता दी', 'gujarati' => 'જય માતાજી'],
            'closing'  => ['hindi' => '॥ जय माँ अम्बे ॥', 'gujarati' => '॥ જય અંબે માં ॥'],
            'intro'    => 'जय माता दी। जय माँ दुर्गा।',
            'hashtags' => '#jaimatadi #durgamaa #matarani #navratri #maadurga #ambemaa #bhakti #reels',
            'occasions' => [
                'navratri'    => ['label' => 'Navratri', 'brief' => 'Navratri ki shubhkaamnayein — Maa ke nau roop', 'verse' => 'ya_devi'],
                'shukravar'   => ['label' => 'Shukravar vishesh', 'brief' => 'Shukravar Mata Rani ki pooja ka din — Maa ka ashirwad', 'verse' => 'sarva_mangal'],
                'maa'         => ['label' => 'Maa ka pyaar', 'brief' => 'Jagat Janani Maa — har maa me Mata Rani', 'verse' => 'ya_devi_matru'],
                'raksha'      => ['label' => 'Parivaar ki raksha', 'brief' => 'Parivaar ki raksha aur sukh ke liye Maa se prarthana', 'verse' => 'jayanti'],
                'nari_shakti' => ['label' => 'Nari shakti', 'brief' => 'Har naari me Maa ki shakti — samman aur himmat', 'verse' => 'ya_devi'],
                'subah'       => ['label' => 'Subah ki shuruaat', 'brief' => 'Din ki shuruaat Maa ke naam se — mangal din ki kaamna', 'verse' => 'sarva_mangal'],
            ],
            'verses' => [
                'ya_devi'       => ['श्लोक', 'या देवी सर्वभूतेषु शक्तिरूपेण संस्थिता ।', 'नमस्तस्यै नमस्तस्यै नमस्तस्यै नमो नमः ॥'],
                'ya_devi_matru' => ['श्लोक', 'या देवी सर्वभूतेषु मातृरूपेण संस्थिता ।', 'नमस्तस्यै नमस्तस्यै नमस्तस्यै नमो नमः ॥'],
                'sarva_mangal'  => ['श्लोक', 'सर्वमङ्गलमाङ्गल्ये शिवे सर्वार्थसाधिके ।', 'शरण्ये त्र्यम्बके गौरि नारायणि नमोऽस्तु ते ॥'],
                'jayanti'       => ['श्लोक', 'जयन्ती मङ्गला काली भद्रकाली कपालिनी ।', 'दुर्गा क्षमा शिवा धात्री स्वाहा स्वधा नमोऽस्तु ते ॥'],
            ],
        ],
        'sai' => [
            'label'    => '🙏 Sai Baba',
            'name'     => 'Sai Baba (Shirdi)',
            'source'   => 'Sai Baba ke vachan / dhun / mantra',
            'title'    => ['hindi' => 'ॐ साईं राम', 'gujarati' => 'ૐ સાંઈ રામ'],
            'closing'  => ['hindi' => '॥ सबका मालिक एक ॥', 'gujarati' => '॥ સબકા માલિક એક ॥'],
            'intro'    => 'ॐ साईं राम। जय साईं नाथ।',
            'hashtags' => '#saibaba #omsairam #shirdisaibaba #sabkamalikek #sai #bhakti #reels',
            'occasions' => [
                'guruvar'       => ['label' => 'Guruvar vishesh', 'brief' => 'Guruvar Sai Baba ka din — har guruvar Sai ko yaad karne ki prerna', 'verse' => 'dhun'],
                'saburi'        => ['label' => 'Shraddha aur Saburi', 'brief' => 'Sai ki seekh — shraddha rakho, sabr rakho', 'verse' => 'saburi'],
                'guru_purnima'  => ['label' => 'Guru Purnima', 'brief' => 'Guru Purnima — Sadguru Sai ko pranaam', 'verse' => 'sai_gayatri'],
                'sankat'        => ['label' => 'Mushkil me bharosa', 'brief' => 'Mushkil samay me Sai par bharosa — sab theek hoga ki ummeed', 'verse' => 'saburi'],
                'subah'         => ['label' => 'Subah ki shuruaat', 'brief' => 'Din ki shuruaat Sai naam se — shanti aur sukoon', 'verse' => 'om_sai'],
            ],
            'verses' => [
                'saburi'      => ['वचन', 'श्रद्धा और सबुरी ।', 'सबका मालिक एक ॥'],
                'dhun'        => ['धुन', 'ॐ साईं नमो नमः, श्री साईं नमो नमः ।', 'जय जय साईं नमो नमः, सद्गुरु साईं नमो नमः ॥'],
                'sai_gayatri' => ['मंत्र', 'ॐ शिरडी वासाय विद्महे, सच्चिदानंदाय धीमहि ।', 'तन्नो साईं प्रचोदयात् ॥'],
                'om_sai'      => ['मंत्र', 'ॐ साईं राम ।', 'ॐ साईं राम ॥'],
            ],
        ],
    ];

    public static function deity(string $key): ?array
    {
        return self::DEITIES[$key] ?? null;
    }

    public static function hasOccasion(string $deity, string $occasion): bool
    {
        return isset(self::DEITIES[$deity]['occasions'][$occasion]);
    }

    public static function hasVerse(string $deity, string $verse): bool
    {
        return isset(self::DEITIES[$deity]['verses'][$verse]);
    }

    /** "॥ मंगलवार विशेष ॥" → "मंगलवार विशेष" (trim() multibyte ॥ ko byte-byte kaat deta hai — isliye regex) */
    public static function bare(?string $text): string
    {
        return (string) preg_replace('/^[॥।\s]+|[॥।\s]+$/u', '', (string) $text);
    }

    public static function title(string $language): string
    {
        return $language === 'gujarati' ? '🎨 વેક્ટર વીડિયો — ગુજરાતી' : '🎨 वेक्टर वीडियो — हिंदी';
    }

    /** Shlok us bhasha ki lipi me: [label, line1, line2] */
    public static function verse(string $deity, string $key, string $language): array
    {
        $verses = self::DEITIES[$deity]['verses'] ?? self::DEITIES['hanuman']['verses'];
        $v = $verses[$key] ?? reset($verses);

        return $language === 'gujarati' ? array_map([self::class, 'toGujarati'], $v) : $v;
    }

    /**
     * Devanagari → Gujarati lipi. Dono Unicode block ek hi kram me hain (U+0900 → U+0A80, +0x180),
     * isliye akshar-dar-akshar badalna sahi hai. "।" / "॥" Gujarati me bhi wahi.
     */
    public static function toGujarati(string $text): string
    {
        $map = ["ड़" => 'ડ', "ढ़" => 'ઢ', 'ड़' => 'ડ', 'ढ़' => 'ઢ', 'ज़' => 'જ', 'फ़' => 'ફ', 'ऍ' => 'ઍ', 'ॅ' => 'ૅ'];
        $text = strtr($text, $map);

        return preg_replace_callback('/[\x{0901}-\x{0963}\x{0966}-\x{096F}]/u', function ($m) {
            $cp = mb_ord($m[0]) + 0x180;

            return mb_chr($cp);
        }, $text);
    }

    // ------------------------------------------------------------- Render jobs (file par status)

    public static function jobDir(string $id): string
    {
        return 'vector-video/' . $id;
    }

    public static function newJobId(): string
    {
        return now()->format('YmdHis') . '-' . Str::lower(Str::random(6));
    }

    public static function validJobId(string $id): bool
    {
        return (bool) preg_match('/^\d{14}-[a-z0-9]{6}$/', $id);
    }

    public static function status(string $id): ?array
    {
        $f = self::jobDir($id) . '/status.json';
        $disk = Storage::disk('local');

        return $disk->exists($f) ? json_decode($disk->get($f), true) : null;
    }

    public static function setStatus(string $id, array $data): void
    {
        $f = self::jobDir($id) . '/status.json';
        $disk = Storage::disk('local');
        $old = $disk->exists($f) ? (json_decode($disk->get($f), true) ?: []) : [];
        $disk->put($f, json_encode(array_merge($old, $data, ['updated_at' => now()->toIso8601String()]), JSON_UNESCAPED_UNICODE));
    }

    /** Is user ki aakhri N jobs (nayi pehle) */
    public static function recentJobs(int $userId, int $limit = 12): array
    {
        $disk = Storage::disk('local');
        $out = [];
        foreach (array_reverse($disk->directories('vector-video')) as $dir) {
            $id = basename($dir);
            $s = self::status($id);
            if ($s && (int) ($s['user_id'] ?? 0) === $userId) {
                $out[] = ['id' => $id] + $s;
                if (count($out) >= $limit) {
                    break;
                }
            }
        }

        return $out;
    }

    /** Remotion project ka folder */
    public static function studioPath(string $rel = ''): string
    {
        $base = rtrim((string) config('services.video_studio.path', base_path('video-studio')), '\\/');

        return $rel === '' ? $base : $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    }
}
