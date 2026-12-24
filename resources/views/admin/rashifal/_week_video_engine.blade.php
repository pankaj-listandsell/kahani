{{--
    🎬 WeekRashifalVideo — Redesigned 16:9 (1920×1080) Continuous Animated Weekly YouTube Engine
    - Ek hi continuous timeline (Intro → Special → 12 Rashi → Outro) taaki poora video EK SAATH 1 MP4 me bane.
    - Multi-layer Cosmic Aurora + Shooting Stars + Sacred Astrolabe + Element VFX + Mascots + Phase-Synced Spotlight Cards
    - 5 Naye Widescreen Transitions (portal, prism, starburst, curtain, ripple) + Memoized Text Fit (ultra-fast encoding).
--}}
<script>
window.WeekRashifalVideo = (function () {
    const K = window.CanvasKit;
    const VW = 1920, VH = 1080, TAU = Math.PI * 2;
    const SYMBOLS = ['♈', '♉', '♊', '♋', '♌', '♍', '♎', '♏', '♐', '♑', '♒', '♓'];
    const DAY_KEYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
    const lerp = (a, b, t) => a + (b - a) * t;
    const easeOut = t => 1 - Math.pow(1 - clamp(t), 3);
    const easeInOut = t => { t = clamp(t); return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; };
    const easeBack = t => { t = clamp(t); const c = 1.70158; return 1 + (c + 1) * Math.pow(t - 1, 3) + c * Math.pow(t - 1, 2); };

    const WEEK_I18N = {
        gujarati: {
            head: 'સાપ્તાહિક રાશિફળ', sub: '૧૨ રાશિ • પ્રેમ • કામકાજ • ધન • સ્વાસ્થ્ય',
            week: 'આ અઠવાડિયું', overview: '📅 આ અઠવાડિયું કેવું રહેશે',
            love: '💕 પ્રેમ', career: '💼 કામકાજ', money: '💰 ધન', health: '🌿 સ્વાસ્થ્ય',
            luckyDays: '✅ શુભ દિવસ', careful: '⚠️ સાવધાન', upay: '🙏 ઉપાય',
            days: ['સોમ', 'મંગળ', 'બુધ', 'ગુરુ', 'શુક્ર', 'શનિ', 'રવિ'],
            daysLong: ['સોમવાર', 'મંગળવાર', 'બુધવાર', 'ગુરુવાર', 'શુક્રવાર', 'શનિવાર', 'રવિવાર'],
            hint: 'તમારી રાશિ પર સીધા જવા નીચે ચેપ્ટર જુઓ 👇',
            endLine: 'દર સોમવારે નવું સાપ્તાહિક રાશિફળ', endShorts: 'રોજનું રાશિફળ — અમારા Shorts માં 📱',
            start: 'શરૂઆત', chapterHead: '⏱ તમારી રાશિ પર જાઓ:',
            introSay: 'સાપ્તાહિક રાશિફળ. {r}. ચાલો જાણીએ, બારે રાશિ માટે આ અઠવાડિયું કેવું રહેશે.',
            rashiSay: '{n} રાશિ. {o} પ્રેમમાં: {l} કામકાજમાં: {c} ધનની બાબતમાં: {m} સ્વાસ્થ્ય: {h} આ અઠવાડિયે શુભ દિવસ: {d}. ઉપાય: {u}',
            endSay: 'વીડિયો ગમ્યો હોય તો લાઇક, શેર અને સબ્સ્ક્રાઇબ કરો.',
            title: 'સાપ્તાહિક રાશિફળ {r} | ૧૨ રાશિ | Weekly Rashifal',
            descIntro: '{r} નું સાપ્તાહિક રાશિફળ — દરેક રાશિ માટે પ્રેમ, કામકાજ, ધન, સ્વાસ્થ્ય, શુભ દિવસ અને ઉપાય.',
            tags: '#rashifal #saptahikrashifal #weeklyhoroscope #gujaratirashifal #horoscope #astrology',
        },
        hindi: {
            head: 'साप्ताहिक राशिफल', sub: '१२ राशि • प्रेम • करियर • धन • स्वास्थ्य',
            week: 'यह सप्ताह', overview: '📅 यह सप्ताह कैसा रहेगा',
            love: '💕 प्रेम', career: '💼 करियर', money: '💰 धन', health: '🌿 स्वास्थ्य',
            luckyDays: '✅ शुभ दिन', careful: '⚠️ सावधान', upay: '🙏 उपाय',
            days: ['सोम', 'मंगल', 'बुध', 'गुरु', 'शुक्र', 'शनि', 'रवि'],
            daysLong: ['सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार', 'रविवार'],
            hint: 'अपनी राशि पर सीधे जाने के लिए नीचे चैप्टर देखें 👇',
            endLine: 'हर सोमवार नया साप्ताहिक राशिफल', endShorts: 'रोज़ का राशिफल — हमारे Shorts में 📱',
            start: 'शुरुआत', chapterHead: '⏱ अपनी राशि पर जाएँ:',
            introSay: 'साप्ताहिक राशिफल. {r}. आइए जानते हैं, बारह राशियों के लिए यह सप्ताह कैसा रहेगा.',
            rashiSay: '{n} राशि. {o} प्रेम में: {l} करियर में: {c} धन के मामले में: {m} स्वास्थ्य: {h} इस सप्ताह शुभ दिन: {d}. उपाय: {u}',
            endSay: 'वीडियो पसंद आया हो तो लाइक, शेयर और सब्सक्राइब करें.',
            title: 'साप्ताहिक राशिफल {r} | 12 राशि | Weekly Rashifal',
            descIntro: '{r} का साप्ताहिक राशिफल — हर राशि के लिए प्रेम, करियर, धन, स्वास्थ्य, शुभ दिन और उपाय.',
            tags: '#rashifal #saptahikrashifal #weeklyhoroscope #hindirashifal #horoscope #astrology',
        },
        hinglish: {
            head: 'Saptahik Rashifal', sub: '12 Rashi • Love • Career • Dhan • Health',
            week: 'Is hafte', overview: '📅 Ye hafta kaisa rahega',
            love: '💕 Love', career: '💼 Career', money: '💰 Dhan', health: '🌿 Health',
            luckyDays: '✅ Shubh din', careful: '⚠️ Savdhan', upay: '🙏 Upay',
            days: ['Som', 'Mangal', 'Budh', 'Guru', 'Shukra', 'Shani', 'Ravi'],
            daysLong: ['Somvar', 'Mangalvar', 'Budhvar', 'Guruvar', 'Shukravar', 'Shanivar', 'Ravivar'],
            hint: 'Apni rashi par seedha jane ke liye neeche chapters dekho 👇',
            endLine: 'Har Somvar naya Saptahik Rashifal', endShorts: 'Roz ka rashifal — hamare Shorts me 📱',
            start: 'Shuruaat', chapterHead: '⏱ Apni rashi par jao:',
            introSay: 'Saptahik rashifal. {r}. Chaliye jaante hain, barah rashiyon ke liye ye hafta kaisa rahega.',
            rashiSay: '{n} rashi. {o} Love me: {l} Career me: {c} Dhan ke maamle me: {m} Health: {h} Is hafte shubh din: {d}. Upay: {u}',
            endSay: 'Video pasand aaya ho to like, share aur subscribe karo.',
            title: 'Saptahik Rashifal {r} | 12 Rashi | Weekly Horoscope',
            descIntro: '{r} ka saptahik rashifal — har rashi ke liye love, career, dhan, health, shubh din aur upay.',
            tags: '#rashifal #saptahikrashifal #weeklyhoroscope #horoscope #astrology',
        },
    };

    const WEEK_SP = {
        gujarati: {
            lucky4:   { head: 'આ અઠવાડિયાની ટોપ ૪ લકી રાશિ', yt: 'આ અઠવાડિયે ૪ રાશિની ચમકશે કિસ્મત 🍀 | સાપ્તાહિક રાશિફળ {r}', badge: '🍀 ૪ લકી રાશિ', say: 'આ અઠવાડિયાની ટોપ ચાર લકી રાશિ છે: {l}.' },
            savdhan3: { head: 'આ અઠવાડિયે સાવધાન રહે આ ૩ રાશિ', yt: '⚠️ આ અઠવાડિયે ૩ રાશિ સાવધાન રહે | સાપ્તાહિક રાશિફળ {r}', badge: '⚠️ ૩ રાશિ સાવધાન', say: 'આ અઠવાડિયે આ ત્રણ રાશિએ થોડું સાવધાન રહેવું: {l}. ગભરાશો નહીં, દરેક માટે સરળ ઉપાય પણ જણાવીશું.' },
            dhan3:    { head: 'આ અઠવાડિયે ધન લાભ — ટોપ ૩ રાશિ', yt: '💰 આ અઠવાડિયે ૩ રાશિને ધન લાભ | સાપ્તાહિક રાશિફળ {r}', badge: '💰 ધન લાભ', say: 'આ અઠવાડિયે ધન લાભના સૌથી સારા યોગ આ ત્રણ રાશિ માટે છે: {l}.' },
            jodi3:    { head: 'આ અઠવાડિયાની બેસ્ટ જોડી', yt: '🤝 આ અઠવાડિયાની બેસ્ટ જોડી | સાપ્તાહિક રાશિફળ {r}', badge: '🤝 બેસ્ટ જોડી', say: 'આ અઠવાડિયાની બેસ્ટ જોડી છે: {l}.' },
            fest:     { head: '{f} — ૪ રાશિ પર વિશેષ કૃપા', yt: '🪔 {f} વાળું અઠવાડિયું — ૪ રાશિ પર કૃપા | સાપ્તાહિક રાશિફળ {r}', badge: '🪔 {f} સ્પેશિયલ', say: '{f} વાળા આ અઠવાડિયે આ ચાર રાશિ પર વિશેષ કૃપા રહેશે: {l}.' },
            outro: 'હવે જાણીએ દરેક રાશિનું વિગતવાર રાશિફળ.', chapter: '⭐ આ અઠવાડિયાનું સ્પેશિયલ',
            hint: 'દરેક રાશિનું પૂરું રાશિફળ આગળ જુઓ ⏩', and: 'અને',
        },
        hindi: {
            lucky4:   { head: 'इस सप्ताह की टॉप ४ लकी राशि', yt: 'इस सप्ताह ४ राशियों की चमकेगी किस्मत 🍀 | साप्ताहिक राशिफल {r}', badge: '🍀 ४ लकी राशि', say: 'इस सप्ताह की टॉप चार लकी राशियाँ हैं: {l}.' },
            savdhan3: { head: 'इस सप्ताह सावधान रहें ये ३ राशि', yt: '⚠️ इस सप्ताह ३ राशि सावधान रहें | साप्ताहिक राशिफल {r}', badge: '⚠️ ३ राशि सावधान', say: 'इस सप्ताह इन तीन राशियों को थोड़ा सावधान रहना है: {l}. घबराइए नहीं, हर राशि के लिए आसान उपाय भी बताएँगे.' },
            dhan3:    { head: 'इस सप्ताह धन लाभ — टॉप ३ राशि', yt: '💰 इस सप्ताह ३ राशियों को धन लाभ | साप्ताहिक राशिफल {r}', badge: '💰 धन लाभ', say: 'इस सप्ताह धन लाभ के सबसे अच्छे योग इन तीन राशियों के लिए हैं: {l}.' },
            jodi3:    { head: 'इस सप्ताह की बेस्ट जोड़ी', yt: '🤝 इस सप्ताह की बेस्ट जोड़ी | साप्ताहिक राशिफल {r}', badge: '🤝 बेस्ट जोड़ी', say: 'इस सप्ताह की बेस्ट जोड़ी है: {l}.' },
            fest:     { head: '{f} — ४ राशियों पर विशेष कृपा', yt: '🪔 {f} वाला सप्ताह — ४ राशियों पर कृपा | साप्ताहिक राशिफल {r}', badge: '🪔 {f} स्पेशल', say: '{f} वाले इस सप्ताह इन चार राशियों पर विशेष कृपा रहेगी: {l}.' },
            outro: 'अब जानते हैं हर राशि का विस्तार से राशिफल.', chapter: '⭐ इस सप्ताह का स्पेशल',
            hint: 'हर राशि का पूरा राशिफल आगे देखें ⏩', and: 'और',
        },
        hinglish: {
            lucky4:   { head: 'Is Hafte Ki Top 4 Lucky Rashi', yt: 'Is Hafte 4 Rashi Ki Chamkegi Kismat 🍀 | Saptahik Rashifal {r}', badge: '🍀 4 Lucky Rashi', say: 'Is hafte ki top chaar lucky rashi hain: {l}.' },
            savdhan3: { head: 'Is Hafte Savdhan Rahe Ye 3 Rashi', yt: '⚠️ Is Hafte 3 Rashi Savdhan Rahe | Saptahik Rashifal {r}', badge: '⚠️ 3 Rashi Savdhan', say: 'Is hafte in teen rashiyon ko thoda savdhan rehna hai: {l}. Ghabraiye mat, har rashi ke liye aasan upay bhi batayenge.' },
            dhan3:    { head: 'Is Hafte Dhan Labh — Top 3 Rashi', yt: '💰 Is Hafte 3 Rashi Ko Dhan Labh | Saptahik Rashifal {r}', badge: '💰 Dhan Labh', say: 'Is hafte dhan labh ke sabse achhe yog in teen rashiyon ke liye hain: {l}.' },
            jodi3:    { head: 'Is Hafte Ki Best Jodi', yt: '🤝 Is Hafte Ki Best Jodi | Saptahik Rashifal {r}', badge: '🤝 Best Jodi', say: 'Is hafte ki best jodi hai: {l}.' },
            fest:     { head: '{f} — 4 Rashi Par Vishesh Kripa', yt: '🪔 {f} Wala Hafta — 4 Rashi Par Kripa | Saptahik Rashifal {r}', badge: '🪔 {f} Special', say: '{f} wale is hafte in chaar rashiyon par vishesh kripa rahegi: {l}.' },
            outro: 'Ab jaante hain har rashi ka vistaar se rashifal.', chapter: '⭐ Is hafte ka special',
            hint: 'Har rashi ka poora rashifal aage dekho ⏩', and: 'aur',
        },
    };
    const SP_ROTATION = ['lucky4', 'savdhan3', 'dhan3', 'jodi3'];

    const DAILY_I18N = {
        gujarati: {
            head: 'આજનું રાશિફળ', sub: '૧૨ રાશિ • ભવિષ્ય • પ્રેમ • કામકાજ • સ્વાસ્થ્ય • ઉપાય',
            week: 'આજનો દિવસ', overview: '🔮 આજનું ભવિષ્ય',
            love: '💕 પ્રેમ', career: '💼 કામકાજ', money: '💰 ધન', health: '🌿 સ્વાસ્થ્ય',
            doL: '✅ આ કરો', dontL: '⚠️ આ ન કરો', upay: '🙏 ઉપાય',
            hint: 'તમારી રાશિ પર સીધા જવા નીચે ચેપ્ટર જુઓ 👇',
            endLine: 'રોજ સવારે નવું રાશિફળ — ૧૨ રાશિ', endShorts: 'દરેક રાશિનું Shorts પણ અમારી ચેનલ પર 📱',
            start: 'શરૂઆત', chapterHead: '⏱ તમારી રાશિ પર જાઓ:',
            introSay: 'આજનું રાશિફળ. {r}. {v} ચાલો જાણીએ, મેષ થી મીન તમામ બાર રાશિઓ માટે આજનો દિવસ કેવો રહેશે.',
            rashiSay: '{n} રાશિ. {o} પ્રેમમાં: {l} કામકાજમાં: {c} સ્વાસ્થ્ય: {h} આ કરો: {d} આ ન કરો: {x} ઉપાય: {u}',
            endSay: 'વીડિયો ગમ્યો હોય તો લાઇક, શેર અને સબ્સ્ક્રાઇબ કરો.',
            descIntro: '{r} નું આજનું રાશિફળ — તમામ ૧૨ રાશિઓ માટે આજનું ભવિષ્ય, પ્રેમ, કામકાજ, સ્વાસ્થ્ય, શુભ અંક અને ઉપાય.',
            tags: '#rashifal #aajnurasifal #dailyhoroscope #gujaratirashifal #horoscope #astrology',
        },
        hindi: {
            head: 'आज का राशिफल', sub: '१२ राशि • भविष्य • प्रेम • करियर • स्वास्थ्य • उपाय',
            week: 'आज का दिन', overview: '🔮 आज का भविष्य',
            love: '💕 प्रेम', career: '💼 करियर', money: '💰 धन', health: '🌿 स्वास्थ्य',
            doL: '✅ यह करें', dontL: '⚠️ यह न करें', upay: '🙏 उपाय',
            hint: 'अपनी राशि पर सीधे जाने के लिए नीचे चैप्टर देखें 👇',
            endLine: 'रोज़ सुबह नया राशिफल — १२ राशियाँ', endShorts: 'हर राशि का Short भी हमारे चैनल पर 📱',
            start: 'शुरुआत', chapterHead: '⏱ अपनी राशि पर जाएँ:',
            introSay: 'आज का राशिफल. {r}. {v} आइए जानते हैं, मेष से मीन सभी बारह राशियों के लिए आज का दिन कैसा रहेगा.',
            rashiSay: '{n} राशि. {o} प्रेम में: {l} करियर में: {c} स्वास्थ्य: {h} यह करें: {d} यह न करें: {x} उपाय: {u}',
            endSay: 'वीडियो पसंद आया हो तो लाइक, शेयर और सब्सक्राइब करें.',
            descIntro: '{r} का आज का राशिफल — सभी 12 राशियों के लिए आज का भविष्य, प्रेम, करियर, स्वास्थ्य, शुभ अंक और उपाय.',
            tags: '#rashifal #aajkarashifal #dailyhoroscope #hindirashifal #horoscope #astrology',
        },
        hinglish: {
            head: 'Aaj Ka Rashifal', sub: '12 Rashi • Bhavishya • Love • Career • Health • Upay',
            week: 'Aaj ka din', overview: '🔮 Aaj ka Bhavishya',
            love: '💕 Love', career: '💼 Career', money: '💰 Dhan', health: '🌿 Health',
            doL: '✅ Ye Karein', dontL: '⚠️ Ye Na Karein', upay: '🙏 Upay',
            hint: 'Apni rashi par seedha jane ke liye neeche chapters dekho 👇',
            endLine: 'Roz subah naya Rashifal — 12 Rashi', endShorts: 'Har rashi ka Short bhi hamare channel par 📱',
            start: 'Shuruaat', chapterHead: '⏱ Apni rashi par jao:',
            introSay: 'Aaj ka rashifal. {r}. {v} Chaliye jaante hain, Mesh se Meen sabhi barah rashiyon ke liye aaj ka din kaisa rahega.',
            rashiSay: '{n} rashi. {o} Love me: {l} Career me: {c} Health: {h} Ye karein: {d} Ye na karein: {x} Upay: {u}',
            endSay: 'Video pasand aaya ho to like, share aur subscribe karo.',
            descIntro: '{r} ka aaj ka rashifal — sabhi 12 rashiyon ke liye bhavishya, love, career, health, lucky number aur upay.',
            tags: '#rashifal #aajkarashifal #dailyhoroscope #horoscope #astrology',
        },
    };
    const DAILY_SP = {
        gujarati: {
            head: 'આજની ટોપ ૪ લકી રાશિ', yt: 'આજનું રાશિફળ {r} | 🍀 આજની ૪ લકી રાશિ | 12 Rashi Daily Rashifal',
            badge: '🍀 આજની ૪ લકી રાશિ', say: 'આજની સૌથી ભાગ્યશાળી ચાર રાશિ છે: {l}.',
            festHead: '{f} — ૪ લકી રાશિ', festYt: '🪔 {f} સ્પેશિયલ આજનું રાશિફળ {r} | 12 Rashi', festBadge: '🪔 {f}',
            festSay: '{f} ના શુભ દિવસે આ ચાર રાશિ પર વિશેષ કૃપા રહેશે: {l}.',
            outro: 'હવે જાણીએ દરેક રાશિનું આજનું રાશિફળ.', chapter: '🍀 આજની લકી રાશિ',
            hint: 'તમારી રાશિનું આજનું ભવિષ્ય આગળ જુઓ ⏩',
        },
        hindi: {
            head: 'आज की टॉप ४ लकी राशि', yt: 'आज का राशिफल {r} | 🍀 आज की ४ लकी राशि | 12 Rashi Daily Rashifal',
            badge: '🍀 आज की ४ लकी राशि', say: 'आज की सबसे भाग्यशाली चार राशियाँ हैं: {l}.',
            festHead: '{f} — ४ लकी राशि', festYt: '🪔 {f} स्पेशल आज का राशिफल {r} | 12 Rashi', festBadge: '🪔 {f}',
            festSay: '{f} के शुभ दिन पर इन चार राशियों पर विशेष कृपा रहेगी: {l}.',
            outro: 'अब जानते हैं हर राशि का आज का राशिफल.', chapter: '🍀 आज की लकी राशि',
            hint: 'अपनी राशि का आज का भविष्य आगे देखें ⏩',
        },
        hinglish: {
            head: 'Aaj Ki Top 4 Lucky Rashi', yt: 'Aaj Ka Rashifal {r} | 🍀 Aaj Ki 4 Lucky Rashi | 12 Rashi',
            badge: '🍀 Aaj Ki 4 Lucky Rashi', say: 'Aaj ki sabse lucky chaar rashi hain: {l}.',
            festHead: '{f} — 4 Lucky Rashi', festYt: '🪔 {f} Special Aaj Ka Rashifal {r} | 12 Rashi', festBadge: '🪔 {f}',
            festSay: '{f} ke shubh din par in chaar rashiyon par vishesh kripa rahegi: {l}.',
            outro: 'Ab jaante hain har rashi ka aaj ka rashifal.', chapter: '🍀 Aaj Ki Lucky Rashi',
            hint: 'Apni rashi ka aaj ka bhavishya aage dekho ⏩',
        },
    };

    // Shared runtime config injected from index.blade.php
    let CFG = {};
    function configure(c) { CFG = c || {}; }

    const wt = lang => WEEK_I18N[lang] || WEEK_I18N.gujarati;
    const dt = lang => DAILY_I18N[lang] || DAILY_I18N.gujarati;
    const pt = plan => plan?.isDaily ? dt(plan.lang) : wt(plan?.lang);
    const wl = lang => (CFG.I18N && CFG.I18N[lang]) || CFG.I18N?.gujarati;
    const wdz = lang => (CFG.DESIGN && CFG.DESIGN[lang]) || CFG.DESIGN?.gujarati;
    const wnum = (n, lang) => String(n ?? '').replace(/\d/g, d => (wl(lang)?.digits || '0123456789')[d]);
    const fill = (tpl, vars) => String(tpl ?? '').replace(/\{(\w)\}/g, (_, k) => vars[k] ?? '');
    const endDot = s => { s = K.str(s).trim(); return s === '' || /[.।!?]$/.test(s) ? s : s + '.'; };
    const dayIdx = s => DAY_KEYS.indexOf(String(s || '').toLowerCase().trim());
    const wDays = it => (Array.isArray(it.lucky_days) ? it.lucky_days : String(it.lucky_days || '').split(/[,/]/))
        .map(dayIdx).filter(i => i >= 0).slice(0, 2);
    const wDayNames = (it, lang, long = false) => wDays(it).map(i => (long ? wt(lang).daysLong : wt(lang).days)[i]).join(', ');
    const wCareful = (it, lang) => { const i = dayIdx(it.careful_day); return i >= 0 ? wt(lang).days[i] : '—'; };
    const wScore = (it, k) => {
        let v = parseInt(it[k], 10);
        if (!v) return Math.min(10, Math.max(2, wRating(it) * 2));
        if (v > 10 && v <= 100) v = Math.round(v / 10);
        return Math.max(1, Math.min(10, v));
    };
    const wRating = it => Math.max(1, Math.min(5, parseInt(it.rating, 10) || 3));
    const wShort = it => K.str(it.short).trim() || K.str(it.overview || it.prediction).split(/[.।]/)[0];
    const symFont = px => `${px}px "Segoe UI Symbol", "Noto Sans Symbols 2", ${K.STACK}`;
    const emojiFont = px => `${px}px ${CFG.EMOJI || '"Segoe UI Emoji", "Noto Color Emoji", sans-serif'}`;

    function rgba(hex, a) {
        const n = parseInt(String(hex || '#ffffff').slice(1), 16);
        return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
    }

    // ---------- Memoized K.fit & K.fitOneLine (10x faster 10k-frame encoding) ----------
    const FIT_CACHE = new Map();
    function fitCached(ctx, text, opts) {
        const key = `${text}|${opts.maxW}|${opts.maxH}|${opts.size}|${opts.minSize || 24}|${opts.lineHeight || 1.3}|${opts.weight || 'bold'}`;
        let r = FIT_CACHE.get(key);
        if (!r) {
            if (FIT_CACHE.size > 600) FIT_CACHE.clear();
            r = K.fit(ctx, K.str(text), opts);
            FIT_CACHE.set(key, r);
        }
        // Cache hit par bhi font lagana zaroori — warna text pichhle draw ke size me banta hai
        ctx.font = K.font(r.size, opts.weight || 'bold');
        return r;
    }
    const ONE_CACHE = new Map();
    function fitOneCached(ctx, text, maxW, size, minSize = 24, weight = 'bold') {
        const key = `${text}|${maxW}|${size}|${minSize}|${weight}`;
        let r = ONE_CACHE.get(key);
        if (!r) {
            if (ONE_CACHE.size > 600) ONE_CACHE.clear();
            const s = K.fitOneLine(ctx, text, maxW, size, minSize, weight);
            r = { s, w: ctx.measureText(String(text ?? '')).width };
            ONE_CACHE.set(key, r);
        }
        ctx.font = K.font(r.s, weight);
        return r;
    }

    function weekRangeLabel(weekStart, weekEnd, lang) {
        try {
            const L = wl(lang);
            const a = new Date(weekStart + 'T00:00:00'), b = new Date(weekEnd + 'T00:00:00');
            const f = d => d.toLocaleDateString(L.locale, { day: 'numeric', month: 'long' });
            return wnum(f(a) + ' – ' + f(b) + ' ' + b.getFullYear(), lang);
        } catch (e) { return weekStart + ' – ' + weekEnd; }
    }

    function computeSpecial({ items, lang, weekStart, festival }) {
        const L = wl(lang), T = WEEK_SP[lang] || WEEK_SP.gujarati;
        const fname = festival ? ((CFG.THEME_TXT?.[lang] || CFG.THEME_TXT?.gujarati)?.festNames?.[festival] || '') : '';
        const weekNo = Math.floor(Date.parse(weekStart + 'T00:00:00Z') / (7 * 864e5));
        const key = fname ? 'fest' : SP_ROTATION[((weekNo % 4) + 4) % 4];
        const txt = T[key];
        const total = it => wRating(it) * 100 + ['love', 'career', 'money', 'health'].reduce((s, k) => s + wScore(it, k + '_score'), 0);
        const byDesc = f => (a, b) => (f(b) - f(a)) || a._idx - b._idx;
        let chips, list;

        if (key === 'jodi3') {
            const pairs = [];
            for (let a = 0; a < items.length; a++) {
                for (let b = a + 1; b < items.length; b++) {
                    const x = items[a], y = items[b];
                    if (x._idx % 2 !== y._idx % 2) continue;
                    pairs.push([x, y, (wRating(x) + wRating(y)) * 20 + wScore(x, 'love_score') + wScore(y, 'love_score')]);
                }
            }
            pairs.sort((p, q) => (q[2] - p[2]) || (p[0]._idx - q[0]._idx) || (p[1]._idx - q[1]._idx));
            const used = new Set(), best = [];
            for (const [x, y] of pairs) {
                if (used.has(x._idx) || used.has(y._idx)) continue;
                used.add(x._idx); used.add(y._idx);
                best.push([x, y]);
                if (best.length === 3) break;
            }
            chips = best.map(([x, y]) => ({
                idx: x._idx, idx2: y._idx,
                glyph: SYMBOLS[x._idx] + '︎' + SYMBOLS[y._idx] + '︎', pair: true,
                name: L.names[x._idx] + ' + ' + L.names[y._idx],
                line: '💕 ' + wnum(Math.round((wScore(x, 'love_score') + wScore(y, 'love_score')) * 5), lang) + '%',
            }));
            list = best.map(([x, y]) => L.names[x._idx] + ' ' + T.and + ' ' + L.names[y._idx]).join(', ');
        } else {
            const picks = key === 'savdhan3' ? [...items].sort((a, b) => (total(a) - total(b)) || a._idx - b._idx).slice(0, 3)
                : key === 'dhan3' ? [...items].sort(byDesc(it => wScore(it, 'money_score') * 10 + wRating(it))).slice(0, 3)
                : [...items].sort(byDesc(total)).slice(0, 4);
            chips = picks.map(it => ({
                idx: it._idx,
                glyph: SYMBOLS[it._idx] + '︎', pair: false, name: L.names[it._idx],
                line: key === 'savdhan3' ? wt(lang).careful + ': ' + wCareful(it, lang)
                    : key === 'dhan3' ? wt(lang).money + ' ' + wnum(wScore(it, 'money_score') * 10, lang) + '%'
                    : wt(lang).luckyDays + ': ' + (wDayNames(it, lang) || '—'),
            }));
            list = picks.map(it => L.names[it._idx]).join(', ');
        }

        return {
            key,
            head: fill(txt.head, { f: fname }),
            yt: txt.yt.replace('{f}', fname),
            badge: fill(txt.badge, { f: fname }),
            say: fill(txt.say, { l: list, f: fname }) + ' ' + T.outro,
            chapter: T.chapter, hint: T.hint,
            emoji: key === 'fest' ? '🪔' : ({ lucky4: '🍀', savdhan3: '⚠️', dhan3: '💰', jodi3: '🤝' })[key],
            names: chips.map(c => c.name).join(', '),
            chips, rank: key !== 'savdhan3',
        };
    }

    // ---------- Pre-seeded Cosmic Data ----------
    const STARS = Array.from({ length: 150 }, (_, i) => ({
        x: ((i * 211 + 17) % 1920) / 1920,
        y: ((i * 157 + 29) % 1080) / 1080,
        r: 0.9 + (i % 5) * 0.65,
        ph: (i * 0.73) % TAU,
        sp: 0.8 + (i % 4) * 0.55,
        layer: i % 3,
    }));
    const MOTES = Array.from({ length: 40 }, (_, i) => ({
        x: ((i * 227 + 41) % 1920) / 1920,
        y: ((i * 179 + 53) % 1080) / 1080,
        s: 0.55 + (i % 5) * 0.25,
        ph: (i * 0.91) % TAU,
        sp: 0.45 + (i % 3) * 0.25,
    }));
    const SHOOT = [
        { period: 5.5, offset: 1.1, y0: 0.14, x0: 0.78, dx: -540, dy: 260 },
        { period: 7.2, offset: 3.8, y0: 0.08, x0: 0.38, dx: 480, dy: 240 },
    ];

    // ---------- Shared Visual Primitives ----------
    function stroked(ctx, lines, cy, lh, fillStyle, strokeW = 14, x = VW / 2, D) {
        ctx.save();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.lineJoin = 'round'; ctx.miterLimit = 2;
        const y0 = cy - ((lines.length - 1) * lh) / 2;
        lines.forEach((l, i) => {
            const y = y0 + i * lh;
            ctx.shadowColor = 'rgba(0,0,0,0.6)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 6;
            ctx.strokeStyle = D.stroke; ctx.lineWidth = strokeW;
            ctx.strokeText(l, x, y);
            ctx.shadowColor = 'transparent';
            ctx.fillStyle = fillStyle;
            ctx.fillText(l, x, y);
        });
        ctx.restore();
    }

    function drawCosmicBg(ctx, lang, idx, t, colors = null, elem = null) {
        const D = wdz(lang);
        const sky = colors || (idx < 12 ? D.sky(idx) : D.skyAlt);
        const g = ctx.createLinearGradient(0, 0, VW, VH);
        g.addColorStop(0, sky[0]); g.addColorStop(0.52, sky[1]); g.addColorStop(1, sky[2]);
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, VW, VH);

        // Soft drifting nebula auroras
        const el = elem !== null ? elem : (idx < 12 ? idx % 4 : 2);
        const nebColors = [
            ['#fb923c', '#dc2626'], // Agni
            ['#34d399', '#eab308'], // Prithvi
            ['#60a5fa', '#c084fc'], // Vayu
            ['#22d3ee', '#3b82f6'], // Jal
        ][el % 4];
        ctx.save();
        ctx.globalCompositeOperation = 'screen';
        for (let k = 0; k < 2; k++) {
            const nx = VW * (0.28 + 0.48 * k) + Math.sin(t * 0.28 + k * 2.1) * 120;
            const ny = VH * (0.35 + 0.30 * k) + Math.cos(t * 0.22 + k * 1.4) * 90;
            const nr = 520 + 70 * Math.sin(t * 0.4 + k);
            const ng = ctx.createRadialGradient(nx, ny, 10, nx, ny, nr);
            ng.addColorStop(0, rgba(nebColors[k], 0.16));
            ng.addColorStop(1, rgba(nebColors[k], 0));
            ctx.fillStyle = ng;
            ctx.fillRect(0, 0, VW, VH);
        }
        ctx.restore();

        // Parallax starfield
        ctx.save();
        const starLim = Math.round(STARS.length * Math.min(1.4, D.starCount || 1));
        for (let i = 0; i < starLim; i++) {
            const st = STARS[i % STARS.length];
            const driftX = (st.x * VW + t * (6 + st.layer * 7)) % VW;
            ctx.globalAlpha = 0.2 + 0.7 * Math.abs(Math.sin(t * st.sp + st.ph));
            ctx.fillStyle = i % 9 === 0 ? D.soft : '#ffffff';
            ctx.beginPath(); ctx.arc(driftX, st.y * VH, st.r, 0, TAU); ctx.fill();
        }
        ctx.restore();

        // Diagonal shooting stars
        ctx.save();
        SHOOT.forEach(s => {
            const ph = ((t + s.offset) % s.period) / s.period;
            if (ph > 0.16) return;
            const p = ph / 0.16;
            const x = s.x0 * VW + s.dx * p, y = s.y0 * VH + s.dy * p;
            const tx = x - s.dx * 0.18, ty = y - s.dy * 0.18;
            const sg = ctx.createLinearGradient(tx, ty, x, y);
            sg.addColorStop(0, 'rgba(255,255,255,0)');
            sg.addColorStop(1, rgba(D.accent, Math.sin(p * Math.PI) * 0.85));
            ctx.strokeStyle = sg; ctx.lineWidth = 3.5; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(tx, ty); ctx.lineTo(x, y); ctx.stroke();
            ctx.fillStyle = '#ffffff';
            ctx.globalAlpha = Math.sin(p * Math.PI);
            ctx.beginPath(); ctx.arc(x, y, 4.5, 0, TAU); ctx.fill();
        });
        ctx.restore();

        // Subtle rotating background sacred astrolabe
        ctx.save();
        ctx.translate(VW * 0.5, VH * 0.54);
        ctx.rotate(t * 0.04);
        ctx.strokeStyle = D.a(0.06); ctx.lineWidth = 2;
        [360, 520, 680].forEach(r => { ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.stroke(); });
        for (let k = 0; k < 24; k++) {
            const a = (k / 24) * TAU;
            ctx.beginPath();
            ctx.moveTo(Math.cos(a) * 500, Math.sin(a) * 500);
            ctx.lineTo(Math.cos(a) * 538, Math.sin(a) * 538);
            ctx.stroke();
        }
        ctx.restore();

        // Element ambient particles
        ctx.save();
        if (el === 0) { // Agni rising glowing embers
            MOTES.forEach((p, k) => {
                const ph = (t * 0.14 * p.sp + p.y) % 1, y = VH * (1 - ph), x = p.x * VW + Math.sin(t * 1.4 + p.ph) * 36;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.78;
                ctx.fillStyle = k % 3 ? '#fb923c' : '#fde047';
                ctx.beginPath(); ctx.arc(x, y, 2.5 + p.s * 3.8, 0, TAU); ctx.fill();
            });
        } else if (el === 1) { // Prithvi floating petals/leaves
            MOTES.slice(0, 24).forEach((p, k) => {
                const ph = (t * 0.11 * p.sp + p.y) % 1, y = -40 + ph * (VH + 80), x = p.x * VW + Math.sin(t * 1.1 + p.ph) * 52;
                ctx.save(); ctx.globalAlpha = 0.52; ctx.translate(x, y); ctx.rotate(t * (k % 2 ? 0.7 : -0.7) + p.ph);
                ctx.fillStyle = k % 3 ? '#86efac' : '#facc15';
                ctx.beginPath(); ctx.ellipse(0, 0, 11 + p.s * 7, 4.5 + p.s * 3, 0, 0, TAU); ctx.fill();
                ctx.restore();
            });
        } else if (el === 2) { // Vayu cosmic silk streaks
            ctx.lineCap = 'round';
            MOTES.slice(0, 18).forEach(p => {
                const ph = (t * 0.16 * p.sp + p.x) % 1, x = -260 + ph * (VW + 520), y = p.y * VH;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.28;
                ctx.strokeStyle = '#bae6fd'; ctx.lineWidth = 3 + p.s * 2.5;
                ctx.beginPath(); ctx.moveTo(x, y); ctx.quadraticCurveTo(x + 110, y - 18, x + 240, y); ctx.stroke();
            });
        } else { // Jal shimmering bubbles
            MOTES.slice(0, 26).forEach(p => {
                const ph = (t * 0.12 * p.sp + p.y) % 1, y = VH + 40 - ph * (VH + 80), x = p.x * VW + Math.sin(t * 1.2 + p.ph) * 28;
                ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.45;
                ctx.strokeStyle = '#a5f3fc'; ctx.lineWidth = 2.5;
                ctx.beginPath(); ctx.arc(x, y, 5 + p.s * 10, 0, TAU); ctx.stroke();
            });
        }
        ctx.restore();

        if (typeof CFG.drawDeco === 'function') {
            CFG.drawDeco(ctx, VW, VH, idx, lang);
        }
    }

    function glassCard(ctx, D, x, y, w, h, { fill = null, stroke = null, glowColor = null, active = false, sheen = -1, radius = 28 } = {}) {
        ctx.save();
        if (active || glowColor) {
            ctx.shadowColor = glowColor || D.a(0.65);
            ctx.shadowBlur = active ? 28 : 16;
        } else {
            ctx.shadowColor = 'rgba(0,0,0,0.28)';
            ctx.shadowBlur = 18;
            ctx.shadowOffsetY = 6;
        }
        const bg = fill || 'rgba(12, 16, 44, 0.46)';
        ctx.fillStyle = bg;
        ctx.beginPath(); ctx.roundRect(x, y, w, h, radius); ctx.fill();
        ctx.shadowColor = 'transparent';

        // Crisp top glass highlight
        const topGrad = ctx.createLinearGradient(x, y, x, y + h * 0.35);
        topGrad.addColorStop(0, 'rgba(255,255,255,0.12)');
        topGrad.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = topGrad;
        ctx.beginPath(); ctx.roundRect(x + 2, y + 2, w - 4, h * 0.35, [radius, radius, 6, 6]); ctx.fill();

        // Optional animated gloss sweep
        if (sheen >= 0 && sheen <= 1) {
            ctx.save();
            ctx.beginPath(); ctx.roundRect(x, y, w, h, radius); ctx.clip();
            const sx = x - 180 + sheen * (w + 360);
            const sg = ctx.createLinearGradient(sx - 90, y, sx + 90, y + h);
            sg.addColorStop(0, 'rgba(255,255,255,0)');
            sg.addColorStop(0.5, 'rgba(255,255,255,0.16)');
            sg.addColorStop(1, 'rgba(255,255,255,0)');
            ctx.fillStyle = sg;
            ctx.fillRect(x, y, w, h);
            ctx.restore();
        }

        ctx.strokeStyle = active ? D.accent : (stroke || D.a(0.35));
        ctx.lineWidth = active ? 4.5 : 2.2;
        ctx.beginPath(); ctx.roundRect(x, y, w, h, radius); ctx.stroke();
        ctx.restore();
    }

    function drawGoldEmblem(ctx, D, x, y, r, glyph, font, rot = 0) {
        ctx.save();
        ctx.shadowColor = D.a(0.72); ctx.shadowBlur = r * 0.38;
        const g = ctx.createRadialGradient(x - r * 0.25, y - r * 0.25, r * 0.1, x, y, r + 6);
        g.addColorStop(0, '#ffffff');
        g.addColorStop(0.25, D.medal[0]);
        g.addColorStop(1, D.medal[1]);
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.arc(x, y, r, 0, TAU); ctx.fill();
        ctx.restore();

        // Inner bevel ring
        ctx.save();
        ctx.strokeStyle = 'rgba(255,255,255,0.55)'; ctx.lineWidth = Math.max(2, r * 0.04);
        ctx.beginPath(); ctx.arc(x, y, r * 0.86, 0, TAU); ctx.stroke();
        ctx.translate(x, y);
        if (rot) ctx.rotate(rot);
        ctx.fillStyle = D.ink; ctx.font = font;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(glyph, 0, r / 18);
        ctx.restore();
    }

    function drawText(ctx, text, x, cy, maxW, maxH, size, min, color = '#ffffff', align = 'left', lh = 1.28, weight = 'bold') {
        ctx.save();
        ctx.fillStyle = color; ctx.textAlign = align;
        const f = fitCached(ctx, K.str(text), { maxW, maxH, size, minSize: min, lineHeight: lh, weight });
        K.drawLines(ctx, f.lines, x, cy, f.lh);
        ctx.restore();
    }

    function drawPill(ctx, D, text, cx, cy, size, bg, color, maxW, borderColor = null) {
        ctx.save();
        const r = fitOneCached(ctx, text, maxW - 70, size, 22);
        const w = r.w + 84, h = r.s + 42;
        ctx.shadowColor = 'rgba(0,0,0,0.38)'; ctx.shadowBlur = 20; ctx.shadowOffsetY = 5;
        ctx.fillStyle = bg;
        ctx.beginPath(); ctx.roundRect(cx - w / 2, cy - h / 2, w, h, h / 2); ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.strokeStyle = borderColor || D.accent; ctx.lineWidth = 3.5; ctx.stroke();
        ctx.fillStyle = color; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(text, cx, cy + 2);
        ctx.restore();
    }

    function drawBoxPill(ctx, x, y, w, h, bg, text, color, size, swatch = null, stroke = null) {
        ctx.save();
        ctx.fillStyle = bg;
        ctx.beginPath(); ctx.roundRect(x, y, w, h, h / 2); ctx.fill();
        if (stroke) { ctx.strokeStyle = stroke; ctx.lineWidth = 2.5; ctx.stroke(); }
        ctx.fillStyle = color; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        const dot = swatch ? 22 : 0, gap = swatch ? 14 : 0;
        const fit = fitOneCached(ctx, text, w - 50 - dot * 2 - gap, size, 20);
        const tw = fit.w;
        const left = x + w / 2 - (dot * 2 + gap + tw) / 2;
        if (swatch) {
            ctx.fillStyle = swatch; ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(left + dot, y + h / 2, dot, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.fillStyle = color; ctx.font = K.font(fit.s);
        }
        ctx.fillText(text, left + dot * 2 + gap + tw / 2, y + h / 2 + 2);
        ctx.restore();
    }

    function drawStarsAnimated(ctx, D, n, cx, cy, size = 56, step = 68, localT = 5, t = 1.2) {
        ctx.save();
        ctx.font = `${size}px "Segoe UI Symbol", ${K.STACK}`;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        for (let k = 0; k < 5; k++) {
            const on = k < n;
            const pop = easeBack(clamp((localT - (0.35 + k * 0.13)) / 0.35));
            const pulse = on ? (1 + 0.09 * Math.sin(t * 3.2 - k * 0.7)) : 1;
            const sc = pop * pulse;
            if (sc <= 0.01) continue;
            ctx.save();
            ctx.translate(cx + (k - 2) * step, cy);
            ctx.scale(sc, sc);
            if (on) { ctx.shadowColor = D.accent; ctx.shadowBlur = 16; }
            ctx.fillStyle = on ? D.accent : 'rgba(255,255,255,0.20)';
            ctx.fillText('★', 0, 0);
            ctx.restore();
        }
        ctx.restore();
    }

    function drawTopHud(ctx, plan, rightText, activeRashiIdx, progress) {
        const { lang, range } = plan;
        const D = wdz(lang), T = pt(plan);

        ctx.save();
        ctx.fillStyle = 'rgba(5, 8, 24, 0.62)';
        ctx.fillRect(0, 0, VW, 88);

        // Left: Title & date
        ctx.textBaseline = 'middle'; ctx.textAlign = 'left'; ctx.fillStyle = D.accent;
        fitOneCached(ctx, T.head + '  •  ' + range, 760, 34, 22);
        ctx.fillText(T.head + '  •  ' + range, 40, 44);

        // Center: 12-Rashi journey pill bar
        if (activeRashiIdx >= 0 && activeRashiIdx < 12) {
            const startX = 870, step = 52;
            SYMBOLS.forEach((sym, k) => {
                const x = startX + k * step, y = 44;
                const isCur = k === activeRashiIdx, isPast = k < activeRashiIdx;
                ctx.save();
                if (isCur) {
                    ctx.shadowColor = D.accent; ctx.shadowBlur = 14;
                    ctx.fillStyle = D.accent;
                    ctx.beginPath(); ctx.arc(x, y, 22, 0, TAU); ctx.fill();
                    ctx.shadowColor = 'transparent';
                    ctx.fillStyle = D.ink;
                    ctx.font = symFont(27);
                } else {
                    ctx.fillStyle = isPast ? 'rgba(255,255,255,0.16)' : 'rgba(255,255,255,0.06)';
                    ctx.beginPath(); ctx.arc(x, y, 17, 0, TAU); ctx.fill();
                    ctx.fillStyle = isPast ? D.soft : 'rgba(255,255,255,0.45)';
                    ctx.font = symFont(20);
                }
                ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(sym + '︎', x, y + 1);
                ctx.restore();
            });
        }

        // Right: Counter / badge
        ctx.textAlign = 'right'; ctx.fillStyle = '#ffffff';
        fitOneCached(ctx, rightText, 380, 34, 22);
        ctx.fillText(rightText, VW - 40, 44);

        // Bottom glowing progress bar
        ctx.fillStyle = 'rgba(255,255,255,0.14)'; ctx.fillRect(0, 86, VW, 6);
        const pg = ctx.createLinearGradient(0, 0, VW * clamp(progress), 0);
        pg.addColorStop(0, D.medal[1]); pg.addColorStop(1, D.accent);
        ctx.fillStyle = pg; ctx.fillRect(0, 86, VW * clamp(progress), 6);
        ctx.fillStyle = '#ffffff';
        ctx.beginPath(); ctx.arc(VW * clamp(progress), 89, 5, 0, TAU); ctx.fill();
        ctx.restore();
    }

    function drawChipMedallion(ctx, D, lang, ch, x, cy, r, nameSize, rank = null, localT = 5, t = 1.2) {
        const pop = easeBack(clamp((localT - 0.15) / 0.45));
        if (pop <= 0.01) return;
        ctx.save();
        ctx.translate(x, cy);
        ctx.scale(pop, pop);

        // Rotating dashed cosmic aura around medallion
        ctx.save();
        ctx.rotate(t * 0.45);
        ctx.setLineDash([14, 10]);
        ctx.strokeStyle = D.a(0.6); ctx.lineWidth = 4;
        ctx.beginPath(); ctx.arc(0, 0, r + 18, 0, TAU); ctx.stroke();
        ctx.restore();

        drawGoldEmblem(ctx, D, 0, 0, r, ch.glyph, symFont(Math.round(r * (ch.pair ? 0.58 : 0.96))));
        ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 6;
        ctx.beginPath(); ctx.arc(0, 0, r, 0, TAU); ctx.stroke();

        if (rank) {
            const bx = r * 0.72, by = -r * 0.72, br = Math.max(32, r * 0.28);
            const rPop = easeBack(clamp((localT - 0.45) / 0.35));
            ctx.save();
            ctx.translate(bx, by); ctx.scale(rPop, rPop);
            ctx.fillStyle = rank === 1 ? '#eab308' : '#16a34a';
            ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 5;
            ctx.beginPath(); ctx.arc(0, 0, br, 0, TAU); ctx.fill(); ctx.stroke();
            ctx.fillStyle = rank === 1 ? '#1e1b4b' : '#ffffff';
            ctx.font = K.font(Math.round(br * 0.92));
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(rank === 1 ? '👑' : '#' + wnum(rank, lang), 0, 2);
            ctx.restore();
        }
        const fit = fitOneCached(ctx, ch.name, r * 2.5, nameSize, 26);
        stroked(ctx, [ch.name], r + fit.s * 0.9, fit.s, '#ffffff', 10, 0, D);
        ctx.restore();
    }

    // =====================================================================
    //  🎬 SCENE A: INTRO (Grand Cosmic Opening)
    // =====================================================================
    function drawIntro(ctx, plan, localT, dur, t) {
        const { lang, range, items, isDaily, devta } = plan;
        const D = wdz(lang), T = pt(plan);
        drawCosmicBg(ctx, lang, 99, t, null, 2);

        const cx = 480, cy = 540, R = 305;
        const wheelIn = easeBack(clamp(localT / 0.95));

        // Outer glowing sacred halo
        ctx.save();
        ctx.translate(cx, cy);
        ctx.scale(wheelIn, wheelIn);
        ctx.rotate(t * 0.08);
        ctx.strokeStyle = D.a(0.35); ctx.lineWidth = 3;
        [R + 74, R - 74].forEach(rad => { ctx.beginPath(); ctx.arc(0, 0, rad, 0, TAU); ctx.stroke(); });
        ctx.setLineDash([12, 16]);
        ctx.strokeStyle = D.a(0.5); ctx.lineWidth = 3;
        ctx.beginPath(); ctx.arc(0, 0, R + 102, 0, TAU); ctx.stroke();
        ctx.restore();

        // 12 Rashi medallions orbiting & flying in with stagger
        SYMBOLS.forEach((s, k) => {
            const p = easeBack(clamp((localT - k * 0.04) / 0.55));
            const a = -Math.PI / 2 + k * Math.PI / 6 + t * 0.16;
            const rad = R * p;
            if (p <= 0.01) return;
            ctx.save();
            ctx.globalAlpha = clamp(p * 1.4);
            drawGoldEmblem(ctx, D, cx + rad * Math.cos(a), cy + rad * Math.sin(a), 52 * clamp(p), s + '︎', symFont(58));
            ctx.restore();
        });

        // Center showcase: live animated mascot cycling gently or crystal orb
        const centerPop = easeBack(clamp((localT - 0.15) / 0.65));
        const bob = Math.sin(t * 2.2) * 10;
        const rIdx = Math.floor(localT / 1.8) % 12;
        if (centerPop > 0.01) {
            ctx.save();
            ctx.translate(cx, cy + bob);
            ctx.scale(centerPop, centerPop);
            if (window.RashiMascots && items?.[rIdx]) {
                const rashi = items[rIdx];
                ctx.save();
                const cg = ctx.createRadialGradient(0, 0, 20, 0, 0, 155);
                cg.addColorStop(0, D.a(0.38)); cg.addColorStop(1, D.deep(0.92));
                ctx.fillStyle = cg;
                ctx.beginPath(); ctx.arc(0, 0, 155, 0, TAU); ctx.fill();
                ctx.strokeStyle = D.accent; ctx.lineWidth = 6; ctx.stroke();
                ctx.clip();
                window.RashiMascots.draw(ctx, rashi._idx, 0, 165, 290, {
                    t, mood: 5, style: rashi._idx % (window.RashiMascots.STYLE_COUNT || 5),
                    wave: true, talk: 0.2 + 0.5 * Math.abs(Math.sin(t * 7)),
                });
                ctx.restore();
            } else {
                drawGoldEmblem(ctx, D, 0, 0, 155, '🔮', emojiFont(165));
            }
            ctx.restore();
        }

        // Right Stage: Kinetic Title + Date Pill + Topic Chips + Equalizer
        const tx = 1340;
        const titleIn = easeOut(clamp((localT - 0.18) / 0.65));
        const titleSc = lerp(0.86, 1, titleIn) * (1 + 0.018 * Math.sin(t * 2.4));
        ctx.save();
        ctx.globalAlpha = titleIn;
        ctx.translate(tx, 300 + (1 - titleIn) * 40);
        ctx.scale(titleSc, titleSc);
        const f = fitCached(ctx, T.head, { maxW: 960, maxH: 320, size: 146, minSize: 78, lineHeight: 1.12 });
        const tg = ctx.createLinearGradient(0, -140, 0, 140);
        tg.addColorStop(0, '#ffffff'); tg.addColorStop(0.55, D.accent); tg.addColorStop(1, D.medal[1]);
        stroked(ctx, f.lines, 0, f.lh, tg, Math.max(12, Math.round(f.size / 8)), 0, D);
        ctx.restore();

        // Date pill slide-up
        const pillIn = easeBack(clamp((localT - 0.45) / 0.55));
        if (pillIn > 0.01) {
            ctx.save();
            ctx.globalAlpha = clamp(pillIn);
            ctx.translate(tx, 550 + (1 - pillIn) * 35);
            drawPill(ctx, D, '🗓️ ' + range, 0, 0, 46, '#dc2626', '#ffffff', 960, '#fde047');
            ctx.restore();
        }

        // Staggered Feature Pills (3 for Daily + Devta line, or 4 for Weekly)
        if (isDaily) {
            if (devta?.line) {
                const dvIn = easeOut(clamp((localT - 0.62) / 0.45));
                ctx.save();
                ctx.globalAlpha = dvIn;
                drawText(ctx, '🙏 ' + devta.line, tx, 648, 940, 60, 36, 22, D.accent, 'center');
                ctx.restore();
            }
            const dTopics = [T.love, T.career, T.health];
            dTopics.forEach((lbl, k) => {
                const p = easeBack(clamp((localT - (0.72 + k * 0.12)) / 0.45));
                if (p <= 0.01) return;
                const px = tx + (k - 1) * 310, py = 745 + (1 - p) * 28;
                ctx.save();
                ctx.globalAlpha = clamp(p);
                glassCard(ctx, D, px - 140, py - 38, 280, 76, { radius: 38, sheen: ((t * 0.35 + k * 0.2) % 1.4) });
                ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                fitOneCached(ctx, lbl, 240, 32, 20);
                ctx.fillText(lbl, px, py + 2);
                ctx.restore();
            });
        } else {
            const topics = [T.love, T.career, T.money, T.health];
            topics.forEach((lbl, k) => {
                const p = easeBack(clamp((localT - (0.65 + k * 0.12)) / 0.45));
                if (p <= 0.01) return;
                const px = 945 + k * 265, py = 710 + (1 - p) * 28;
                ctx.save();
                ctx.globalAlpha = clamp(p);
                glassCard(ctx, D, px - 122, py - 38, 244, 76, { radius: 38, sheen: ((t * 0.35 + k * 0.2) % 1.4) });
                ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                fitOneCached(ctx, lbl, 210, 32, 20);
                ctx.fillText(lbl, px, py + 2);
                ctx.restore();
            });
        }

        // Animated hint & audio equalizer bars
        const hintIn = easeOut(clamp((localT - 1.0) / 0.5));
        ctx.save();
        ctx.globalAlpha = hintIn;
        drawText(ctx, T.hint, tx, 865 + Math.sin(t * 3.0) * 6, 940, 60, 34, 24, D.soft, 'center');
        for (let b = 0; b < 18; b++) {
            const bh = 10 + Math.abs(Math.sin(t * 5.2 + b * 0.55)) * 34;
            ctx.fillStyle = D.a(0.65);
            ctx.beginPath(); ctx.roundRect(tx - 180 + b * 20, 960 - bh / 2, 10, bh, 5); ctx.fill();
        }
        ctx.restore();
    }

    // =====================================================================
    //  ⭐ SCENE B: WEEKLY SPECIAL (3D Podiums & Sparkles)
    // =====================================================================
    function drawSpecial(ctx, plan, localT, dur, t) {
        const { lang, special: sp } = plan;
        const D = wdz(lang);
        drawCosmicBg(ctx, lang, 98, t, D.skySpecial, 0);
        drawTopHud(ctx, plan, '⭐ ' + sp.badge, -1, 0);

        // Top radiating spotlight cone
        ctx.save();
        const cone = ctx.createRadialGradient(VW / 2, 90, 40, VW / 2, 420, 820);
        cone.addColorStop(0, D.a(0.24)); cone.addColorStop(1, D.a(0));
        ctx.fillStyle = cone; ctx.fillRect(0, 90, VW, VH - 90);
        ctx.restore();

        const titleIn = easeOut(clamp(localT / 0.55));
        ctx.save();
        ctx.globalAlpha = titleIn;
        ctx.translate(0, (1 - titleIn) * 30);
        const f = fitCached(ctx, sp.head, { maxW: 1680, maxH: 190, size: 100, minSize: 56, lineHeight: 1.12 });
        stroked(ctx, f.lines, 215, f.lh, D.accent, Math.max(10, Math.round(f.size / 8)), VW / 2, D);
        ctx.restore();

        const n = sp.chips.length;
        const step = n === 4 ? 445 : 550;
        const cardW = step - 46, cardH = 540, topY = 345;

        sp.chips.forEach((ch, k) => {
            const p = easeBack(clamp((localT - (0.25 + k * 0.22)) / 0.55));
            if (p <= 0.01) return;
            const cx = VW / 2 + (k - (n - 1) / 2) * step;
            const cardY = topY + (1 - p) * 70 + Math.sin(t * 2.1 + k * 1.2) * 8;
            const sheen = ((t * 0.32 - k * 0.18) % 1.8);

            ctx.save();
            ctx.globalAlpha = clamp(p);
            glassCard(ctx, D, cx - cardW / 2, cardY, cardW, cardH, {
                active: sp.rank && k === 0,
                glowColor: sp.rank && k === 0 ? D.accent : null,
                sheen,
                radius: 34,
            });
            drawChipMedallion(ctx, D, lang, ch, cx, cardY + 185, n === 4 ? 116 : 126, 48, sp.rank ? k + 1 : null, localT - k * 0.2, t);
            drawBoxPill(ctx, cx - (cardW - 44) / 2, cardY + 425, cardW - 44, 72, 'rgba(0,0,0,0.48)', ch.line, D.medal[0], 30, null, D.a(0.45));
            ctx.restore();
        });

        drawText(ctx, sp.hint, VW / 2, 995 + Math.sin(t * 2.8) * 5, 1600, 60, 38, 24, D.soft, 'center');
    }

    // =====================================================================
    //  🔮 SCENE C: EACH OF THE 12 RASHIS (Phase-Synced Spotlight + Animated Gauges)
    // =====================================================================
    /** Kaunsa dabba kab chamke — bole jaane wale text ki lambai ke hisaab se (awaaz ke saath chale). */
    const PHASE_CACHE = new WeakMap();
    function phasesOf(it, isDaily) {
        const hit = PHASE_CACHE.get(it);
        if (hit && hit.isDaily === isDaily) return hit.list;
        const len = (...a) => a.reduce((n, x) => n + K.str(x).length + 10, 0); // +10 = label + ruk
        const parts = isDaily
            ? [['overview', len(it.prediction)], ['love', len(it.love)], ['career', len(it.career)], ['health', len(it.health)], ['do', len(it.do, it.dont)], ['upay', len(it.upay)]]
            // Weekly me health ke baad shubh din bola jaata hai, phir upay
            : [['overview', len(it.overview)], ['love', len(it.love)], ['career', len(it.career)], ['money', len(it.money)], ['health', len(it.health)], ['upay', len(it.upay) + 25]];
        const sum = parts.reduce((n, x) => n + x[1], 0);
        let acc = 0;
        const list = parts.map(([key, w]) => ({ key, until: (acc += w) / sum }));
        PHASE_CACHE.set(it, { isDaily, list });
        return list;
    }

    function drawRashi(ctx, plan, it, pos, localT, dur, t) {
        const { lang, isDaily } = plan;
        const D = wdz(lang), L = wl(lang), T = pt(plan);
        const i = it._idx;

        drawCosmicBg(ctx, lang, i, t, null, i % 4);
        drawTopHud(ctx, plan, wnum(pos, lang) + ' / ' + wnum(12, lang), i, clamp(localT / dur));

        // Phase progression inside Rashi scene (0..1) -> active topic spotlight!
        const p = clamp(localT / Math.max(1, dur));
        const activePhase = (phasesOf(it, isDaily).find(ph => p < ph.until) || { key: 'upay' }).key;

        // ---------- LEFT HERO STAGE ----------
        const leftIn = easeOut(clamp(localT / 0.55));
        const lx = 365, cardX = 56, cardW = 618;
        ctx.save();
        ctx.globalAlpha = leftIn;
        ctx.translate((1 - leftIn) * -40, 0);

        glassCard(ctx, D, cardX, 114, cardW, 932, { fill: 'rgba(6, 10, 32, 0.50)', radius: 34 });

        // Rotating double zodiac chakra behind mascot
        ctx.save();
        ctx.translate(lx, 310);
        ctx.rotate(t * 0.45);
        ctx.strokeStyle = D.a(0.36); ctx.lineWidth = 3.5;
        ctx.beginPath(); ctx.arc(0, 0, 200, 0, TAU); ctx.stroke();
        ctx.setLineDash([16, 12]);
        ctx.beginPath(); ctx.arc(0, 0, 170, 0, TAU); ctx.stroke();
        ctx.restore();

        // Radial glow behind mascot
        ctx.save();
        const mg = ctx.createRadialGradient(lx, 310, 20, lx, 310, 210);
        mg.addColorStop(0, D.a(0.35)); mg.addColorStop(1, D.a(0));
        ctx.fillStyle = mg; ctx.beginPath(); ctx.arc(lx, 310, 210, 0, TAU); ctx.fill();
        ctx.restore();

        if (window.RashiMascots) {
            const stStyle = typeof it._style === 'number' ? it._style : (i % (window.RashiMascots.STYLE_COUNT || 5));
            const bounce = Math.sin(t * 2.6 + i) * 6;
            ctx.save();
            window.RashiMascots.draw(ctx, i, lx, 495 + bounce, 365, {
                t, mood: wRating(it), style: stStyle,
                star: wRating(it) >= 5 && localT > 1.0 && localT < 3.5,
                wave: localT < 2.2 || localT > dur - 1.8,
                talk: localT < dur - 0.6 ? (0.22 + 0.68 * Math.abs(Math.sin(t * 9.5 + i))) : 0,
            });
            ctx.restore();
        } else {
            drawGoldEmblem(ctx, D, lx, 310, 165, SYMBOLS[i] + '︎', symFont(180));
        }

        // Small zodiac symbol badge on corner of mascot stage
        drawGoldEmblem(ctx, D, cardX + cardW - 64, 178, 42, SYMBOLS[i] + '︎', symFont(44));

        // Rashi Name + Akshar + Week label
        ctx.save();
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        fitOneCached(ctx, L.names[i], 560, 92, 50);
        stroked(ctx, [L.names[i]], 565, 100, '#ffffff', 12, lx, D);
        if (L.letters) {
            ctx.fillStyle = D.soft;
            fitOneCached(ctx, '(' + L.letters[i] + ')', 560, 34, 22, '400');
            ctx.fillText('(' + L.letters[i] + ')', lx, 634);
        }
        ctx.fillStyle = 'rgba(255,255,255,0.82)';
        fitOneCached(ctx, T.week, 540, 32, 22, '400');
        ctx.fillText(T.week, lx, 696);
        ctx.restore();

        drawStarsAnimated(ctx, D, wRating(it), lx, 764, 58, 70, localT, t);

        const luckIn = easeBack(clamp((localT - 0.55) / 0.5));
        if (luckIn > 0.01) {
            ctx.save();
            ctx.globalAlpha *= clamp(luckIn);
            drawBoxPill(ctx, cardX + 34, 834 + (1 - luckIn) * 20, cardW - 68, 76, D.a(0.95), L.num + ': ' + wnum(it.lucky_number, lang), D.ink, 36);
            drawBoxPill(ctx, cardX + 34, 932 + (1 - luckIn) * 20, cardW - 68, 76, D.a(0.95), L.color + ': ' + K.str(it.lucky_color), D.ink, 36, CFG.colorHex?.(it.lucky_color));
            ctx.restore();
        }
        ctx.restore();

        // ---------- RIGHT STORYTELLING STAGE ----------
        const x0 = 706, rw = 1158;

        // 1) Overview Card (with active spotlight)
        const ovIn = easeOut(clamp((localT - 0.12) / 0.5));
        const ovActive = activePhase === 'overview';
        ctx.save();
        ctx.globalAlpha = ovIn;
        ctx.translate(0, (1 - ovIn) * 32);
        glassCard(ctx, D, x0, 114, rw, 308, {
            active: ovActive,
            sheen: ovActive ? ((t * 0.45) % 1.6) : -1,
            radius: 30,
        });
        ctx.fillStyle = D.accent;
        ctx.beginPath(); ctx.roundRect(x0 + 18, 138, 10, 260, 5); ctx.fill();
        ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillStyle = D.accent;
        fitOneCached(ctx, T.overview, rw - 90, 36, 24);
        ctx.fillText(T.overview, x0 + 46, 162);
        if (ovActive) {
            ctx.textAlign = 'right'; ctx.fillStyle = D.soft;
            ctx.font = K.font(26);
            ctx.fillText('● LIVE', x0 + rw - 32, 162);
        }
        drawText(ctx, K.str(isDaily ? it.prediction : (it.overview || wShort(it))), x0 + 46, 302, rw - 88, 210, 42, 23);
        ctx.restore();

        const barFillProgress = easeOut(clamp((localT - 0.35) / 1.0));
        if (isDaily) {
            // 2A) Daily: 3 Animated Score Cards side by side (Love, Career, Health)
            const dBoxes = [
                ['love', T.love, '#ec4899'],
                ['career', T.career, '#38bdf8'],
                ['health', T.health, '#22c55e'],
            ];
            const bw = 374, bh = 236, by = 444;
            dBoxes.forEach(([k, label, col], j) => {
                const cIn = easeBack(clamp((localT - (0.24 + j * 0.13)) / 0.48));
                if (cIn <= 0.01) return;
                const bx = x0 + j * 392;
                const isAct = activePhase === k;
                const sc = wScore(it, k + '_score');
                const animSc = Math.round(sc * 10 * barFillProgress);
                const barW = Math.max(18, (bw - 48) * (sc / 10) * barFillProgress);

                ctx.save();
                ctx.globalAlpha = clamp(cIn);
                ctx.translate(bx + bw / 2, by + bh / 2);
                ctx.scale(isAct ? 1.022 : 1, isAct ? 1.022 : 1);
                ctx.translate(-(bx + bw / 2), -(by + bh / 2));

                glassCard(ctx, D, bx, by, bw, bh, {
                    active: isAct, glowColor: isAct ? col : null,
                    sheen: isAct ? ((t * 0.5) % 1.5) : -1, radius: 26,
                });
                ctx.textBaseline = 'middle'; ctx.textAlign = 'left'; ctx.fillStyle = D.medal[0];
                fitOneCached(ctx, label, bw - 140, 30, 20);
                ctx.fillText(label, bx + 24, by + 36);

                ctx.textAlign = 'right'; ctx.fillStyle = '#ffffff';
                ctx.font = K.font(30);
                ctx.fillText(wnum(animSc, lang) + '%', bx + bw - 24, by + 36);

                ctx.fillStyle = 'rgba(255,255,255,0.16)';
                ctx.beginPath(); ctx.roundRect(bx + 24, by + 64, bw - 48, 15, 7.5); ctx.fill();
                ctx.save();
                ctx.beginPath(); ctx.roundRect(bx + 24, by + 64, barW, 15, 7.5); ctx.clip();
                const bg = ctx.createLinearGradient(bx + 24, 0, bx + 24 + barW, 0);
                bg.addColorStop(0, col); bg.addColorStop(1, '#ffffff');
                ctx.fillStyle = bg; ctx.fillRect(bx + 24, by + 64, barW, 15);
                ctx.restore();
                ctx.fillStyle = '#ffffff';
                ctx.beginPath(); ctx.arc(bx + 24 + barW, by + 71.5, 6.5, 0, TAU); ctx.fill();

                drawText(ctx, K.str(it[k]), bx + 24, by + 152, bw - 48, 130, 29, 19);
                ctx.restore();
            });

            // 3A) Daily: Do / Dont + Upay
            const botIn = easeBack(clamp((localT - 0.62) / 0.5));
            if (botIn > 0.01) {
                const doActive = activePhase === 'do', upActive = activePhase === 'upay';
                ctx.save();
                ctx.globalAlpha = clamp(botIn);
                ctx.translate(0, (1 - clamp(botIn)) * 24);
                [[x0, T.doL, K.str(it.do), '#22c55e'], [x0 + 586, T.dontL, K.str(it.dont), '#f59e0b']].forEach(([ax, lbl, txt, col]) => {
                    glassCard(ctx, D, ax, 704, 572, 206, {
                        active: doActive, glowColor: doActive ? col : null,
                        sheen: doActive ? ((t * 0.45) % 1.5) : -1, radius: 26,
                    });
                    ctx.fillStyle = col;
                    ctx.beginPath(); ctx.roundRect(ax + 14, 722, 8, 170, 4); ctx.fill();
                    ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillStyle = col;
                    fitOneCached(ctx, lbl, 510, 32, 22);
                    ctx.fillText(lbl, ax + 36, 744);
                    drawText(ctx, txt || '—', ax + 36, 826, 510, 120, 31, 19);
                });
                glassCard(ctx, D, x0, 932, rw, 114, {
                    fill: D.a(0.95), active: upActive,
                    sheen: upActive ? ((t * 0.45) % 1.6) : -1, radius: 28,
                });
                drawText(ctx, T.upay + ': ' + K.str(it.upay), x0 + rw / 2, 989, rw - 68, 94, 34, 22, D.ink, 'center', 1.22);
                ctx.restore();
            }
        } else {
            // 2B) Weekly: 4 Animated Score Cards (Love, Career, Money, Health)
            const boxes = [
                ['love', T.love, '#ec4899'],
                ['career', T.career, '#38bdf8'],
                ['money', T.money, D.accent],
                ['health', T.health, '#22c55e'],
            ];
            boxes.forEach(([k, label, col], j) => {
                const cIn = easeBack(clamp((localT - (0.24 + j * 0.13)) / 0.48));
                if (cIn <= 0.01) return;
                const bx = x0 + (j % 2) * 586, by = 446 + Math.floor(j / 2) * 194, bw = 572, bh = 180;
                const isAct = activePhase === k;
                const sc = wScore(it, k + '_score');
                const animSc = Math.round(sc * 10 * barFillProgress);
                const barW = Math.max(18, (bw - 52) * (sc / 10) * barFillProgress);

                ctx.save();
                ctx.globalAlpha = clamp(cIn);
                ctx.translate(bx + bw / 2, by + bh / 2);
                ctx.scale(isAct ? 1.018 : 1, isAct ? 1.018 : 1);
                ctx.translate(-(bx + bw / 2), -(by + bh / 2));

                glassCard(ctx, D, bx, by, bw, bh, {
                    active: isAct,
                    glowColor: isAct ? col : null,
                    sheen: isAct ? ((t * 0.5) % 1.5) : -1,
                    radius: 26,
                });

                ctx.textBaseline = 'middle'; ctx.textAlign = 'left'; ctx.fillStyle = D.medal[0];
                fitOneCached(ctx, label, bw - 160, 32, 22);
                ctx.fillText(label, bx + 26, by + 36);

                ctx.textAlign = 'right'; ctx.fillStyle = '#ffffff';
                ctx.font = K.font(32);
                ctx.fillText(wnum(animSc, lang) + '%', bx + bw - 26, by + 36);

                ctx.fillStyle = 'rgba(255,255,255,0.16)';
                ctx.beginPath(); ctx.roundRect(bx + 26, by + 62, bw - 52, 16, 8); ctx.fill();

                ctx.save();
                ctx.beginPath(); ctx.roundRect(bx + 26, by + 62, barW, 16, 8); ctx.clip();
                const bg = ctx.createLinearGradient(bx + 26, 0, bx + 26 + barW, 0);
                bg.addColorStop(0, col); bg.addColorStop(1, '#ffffff');
                ctx.fillStyle = bg;
                ctx.fillRect(bx + 26, by + 62, barW, 16);
                const sx = bx + 26 + (((t * 0.55) % 1.3) * (barW + 80)) - 40;
                const sg = ctx.createLinearGradient(sx - 25, 0, sx + 25, 0);
                sg.addColorStop(0, 'rgba(255,255,255,0)'); sg.addColorStop(0.5, 'rgba(255,255,255,0.75)'); sg.addColorStop(1, 'rgba(255,255,255,0)');
                ctx.fillStyle = sg; ctx.fillRect(sx - 25, by + 62, 50, 16);
                ctx.restore();

                ctx.fillStyle = '#ffffff';
                ctx.beginPath(); ctx.arc(bx + 26 + barW, by + 70, 7, 0, TAU); ctx.fill();

                drawText(ctx, K.str(it[k]), bx + 26, by + 128, bw - 52, 82, 30, 19);
                ctx.restore();
            });

            // 3B) Weekly: Lucky Days / Careful / Upay
            const botIn = easeBack(clamp((localT - 0.68) / 0.5));
            if (botIn > 0.01) {
                const upActive = activePhase === 'upay';
                ctx.save();
                ctx.globalAlpha = clamp(botIn);
                ctx.translate(0, (1 - clamp(botIn)) * 24);
                drawBoxPill(ctx, x0, 842, 572, 74, 'rgba(22, 163, 74, 0.92)', T.luckyDays + ': ' + (wDayNames(it, lang) || '—'), '#ffffff', 32, null, upActive ? '#bbf7d0' : null);
                drawBoxPill(ctx, x0 + 586, 842, 572, 74, 'rgba(217, 119, 6, 0.92)', T.careful + ': ' + wCareful(it, lang), '#ffffff', 32, null, upActive ? '#fde68a' : null);
                glassCard(ctx, D, x0, 934, rw, 112, {
                    fill: D.a(0.95),
                    active: upActive,
                    sheen: upActive ? ((t * 0.45) % 1.6) : -1,
                    radius: 28,
                });
                drawText(ctx, T.upay + ': ' + K.str(it.upay), x0 + rw / 2, 990, rw - 68, 92, 34, 22, D.ink, 'center', 1.22);
                ctx.restore();
            }
        }
    }

    // =====================================================================
    //  🔔 SCENE D: OUTRO (Celebratory Subscribe Finale)
    // =====================================================================
    function drawEnd(ctx, plan, localT, dur, t) {
        const { lang } = plan;
        const D = wdz(lang), T = pt(plan), S = CFG.SHORT_I18N?.[lang] || CFG.SHORT_I18N?.gujarati;
        drawCosmicBg(ctx, lang, 55, t, null, 2);

        // Celebratory rising gold sparkles
        ctx.save();
        for (let k = 0; k < 28; k++) {
            const ph = (t * (0.2 + (k % 3) * 0.08) + k * 0.13) % 1;
            const x = ((k * 173 + 60) % (VW - 120)) + 60 + Math.sin(t * 2 + k) * 30;
            const y = VH - ph * (VH + 60);
            ctx.globalAlpha = Math.sin(ph * Math.PI) * 0.75;
            ctx.fillStyle = k % 2 ? D.accent : '#ffffff';
            ctx.font = symFont(22 + (k % 3) * 10);
            ctx.fillText('✦', x, y);
        }
        ctx.restore();

        const titleIn = easeBack(clamp(localT / 0.6));
        ctx.save();
        ctx.globalAlpha = clamp(titleIn);
        ctx.translate(0, (1 - clamp(titleIn)) * 40);
        const f = fitCached(ctx, T.endLine, { maxW: 1560, maxH: 220, size: 96, minSize: 56, lineHeight: 1.15 });
        stroked(ctx, f.lines, 200, f.lh, D.accent, 14, VW / 2, D);
        ctx.restore();

        const btns = [['👍', S.like, '#2563eb', 420], ['↗️', S.share, '#16a34a', 960], ['🔔', S.subscribe, '#dc2626', 1500]];
        btns.forEach(([icon, label, color, x], idx) => {
            const p = easeBack(clamp((localT - (0.2 + idx * 0.16)) / 0.45));
            if (p <= 0.01) return;
            const bw = 470, bh = 152, y = 465;
            const pulse = p * (1 + 0.055 * Math.sin(t * 3.2 - idx * 1.1));
            ctx.save();
            ctx.globalAlpha = clamp(p);
            ctx.translate(x, y); ctx.scale(pulse, pulse);
            ctx.shadowColor = rgba(color, 0.7); ctx.shadowBlur = 28;
            ctx.fillStyle = color;
            ctx.beginPath(); ctx.roundRect(-bw / 2, -bh / 2, bw, bh, bh / 2); ctx.fill();
            ctx.shadowColor = 'transparent';
            ctx.strokeStyle = 'rgba(255,255,255,0.65)'; ctx.lineWidth = 4; ctx.stroke();

            // Gloss reflection
            ctx.save();
            ctx.beginPath(); ctx.roundRect(-bw / 2, -bh / 2, bw, bh, bh / 2); ctx.clip();
            const sx = -bw / 2 - 100 + ((t * 0.55 - idx * 0.25) % 1.8) * (bw + 200);
            const sg = ctx.createLinearGradient(sx - 50, 0, sx + 50, 0);
            sg.addColorStop(0, 'rgba(255,255,255,0)'); sg.addColorStop(0.5, 'rgba(255,255,255,0.32)'); sg.addColorStop(1, 'rgba(255,255,255,0)');
            ctx.fillStyle = sg; ctx.fillRect(-bw / 2, -bh / 2, bw, bh);
            ctx.restore();

            // Icon (ringing bell for Subscribe)
            ctx.save();
            ctx.translate(-bw / 2 + 92, 4);
            if (idx === 2) ctx.rotate(Math.sin(t * 9) * 0.18);
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.font = emojiFont(68);
            ctx.fillText(icon, 0, 0);
            ctx.restore();

            ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            fitOneCached(ctx, label, bw - 200, 58, 30);
            ctx.fillText(label, 48, 4);
            ctx.restore();
        });

        drawText(ctx, T.endShorts, VW / 2, 680, 1500, 80, 52, 30, D.soft, 'center');
        drawText(ctx, S.endAsk, VW / 2, 785, 1500, 70, 44, 28, '#ffffff', 'center');

        ctx.save();
        ctx.font = symFont(62); ctx.fillStyle = D.a(0.75);
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        SYMBOLS.forEach((s, k) => ctx.fillText(s + '︎', VW / 2 + (k - 5.5) * 140, 945 + Math.sin(t * 3 + k * 0.5) * 16));
        ctx.restore();
    }

    // =====================================================================
    //  ✨ 5 BRAND-NEW WIDESCREEN 16:9 TRANSITIONS
    // =====================================================================
    const TRANS_KINDS = ['portal', 'prism', 'starburst', 'curtain', 'ripple'];
    function drawTransition(ctx, kind, p, D) {
        const peak = Math.sin(clamp(p) * Math.PI);
        if (peak <= 0.002) return;
        ctx.save();
        ctx.globalAlpha = 1; ctx.shadowBlur = 0;
        switch (kind) {
            case 'portal': {
                const maxR = 1180;
                const r = Math.abs(p - 0.5) * 2 * maxR;
                ctx.beginPath(); ctx.rect(0, 0, VW, VH); ctx.arc(VW / 2, VH / 2, Math.max(0, r), 0, TAU, true);
                ctx.fillStyle = D.stroke || '#090d24';
                ctx.fill();
                if (r > 4) {
                    ctx.strokeStyle = D.accent; ctx.lineWidth = 10;
                    ctx.beginPath(); ctx.arc(VW / 2, VH / 2, r, 0, TAU); ctx.stroke();
                    ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 3;
                    ctx.beginPath(); ctx.arc(VW / 2, VH / 2, Math.max(2, r - 18), 0, TAU); ctx.stroke();
                }
                break;
            }
            case 'prism': {
                const span = VW + VH;
                const cx = -span * 0.35 + easeInOut(p) * (span * 1.7);
                const half = span * 0.42 * peak;
                ctx.translate(VW / 2, VH / 2); ctx.rotate(-0.42); ctx.translate(-VW / 2, -VH / 2);
                const g = ctx.createLinearGradient(cx - half, 0, cx + half, 0);
                g.addColorStop(0, rgba(D.accent, 0));
                g.addColorStop(0.25, rgba(D.medal[1], 0.92));
                g.addColorStop(0.5, '#ffffff');
                g.addColorStop(0.75, rgba(D.accent, 0.95));
                g.addColorStop(1, rgba(D.accent, 0));
                ctx.fillStyle = g;
                ctx.fillRect(cx - half, -VH, half * 2, VH * 3);
                break;
            }
            case 'starburst': {
                ctx.save();
                ctx.translate(VW / 2, VH / 2); ctx.rotate(p * 0.9);
                ctx.fillStyle = rgba(D.accent, 0.48 * peak);
                for (let k = 0; k < 24; k++) {
                    ctx.rotate(TAU / 24);
                    const w = 32 + (k % 3) * 20, len = 300 + 1600 * easeOut(p);
                    ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(-w, -len); ctx.lineTo(w, -len); ctx.closePath(); ctx.fill();
                }
                ctx.restore();
                ctx.fillStyle = `rgba(255,255,255,${0.72 * Math.pow(peak, 2.2)})`;
                ctx.fillRect(0, 0, VW, VH);
                break;
            }
            case 'curtain': {
                const h = (VH / 2) * easeInOut(peak);
                ctx.fillStyle = D.stroke || '#080b1f';
                ctx.fillRect(0, 0, VW, h);
                ctx.fillRect(0, VH - h, VW, h);
                if (h > 8) {
                    ctx.fillStyle = D.accent;
                    ctx.fillRect(0, h - 8, VW, 8);
                    ctx.fillRect(0, VH - h, VW, 8);
                }
                break;
            }
            case 'ripple': {
                ctx.fillStyle = rgba(D.stroke || '#080b1f', 0.8 * Math.pow(peak, 1.6));
                ctx.fillRect(0, 0, VW, VH);
                for (let k = 0; k < 3; k++) {
                    const rr = (120 + k * 280) + easeOut(p) * 900;
                    ctx.strokeStyle = rgba(D.accent, (1 - k * 0.25) * peak);
                    ctx.lineWidth = 10 - k * 2;
                    ctx.beginPath(); ctx.arc(VW / 2, VH / 2, rr, 0, TAU); ctx.stroke();
                }
                break;
            }
        }
        ctx.restore();
    }

    // =====================================================================
    //  🖼 REDESIGNED HIGH-CTR YOUTUBE THUMBNAIL (1920×1080)
    // =====================================================================
    function prepCtx(ctx) {
        const s = ctx.canvas ? (ctx.canvas.width / VW) : 1;
        K.reset(ctx);
        if (s !== 1) ctx.setTransform(s, 0, 0, s, 0, 0);
    }

    function drawThumb(canvas, plan) {
        const ctx = canvas.getContext('2d');
        const { lang, range, special: sp } = plan;
        const D = wdz(lang), T = pt(plan);
        prepCtx(ctx);
        drawCosmicBg(ctx, lang, 5, 1.8, D.skyThumb, 0);

        // Dual dramatic radial spotlights
        [[560, 480, D.accent], [1460, 520, '#ffffff']].forEach(([gx, gy, c]) => {
            const g = ctx.createRadialGradient(gx, gy, 30, gx, gy, 680);
            g.addColorStop(0, rgba(c, 0.24)); g.addColorStop(1, rgba(c, 0));
            ctx.fillStyle = g; ctx.fillRect(0, 0, VW, VH);
        });

        drawPill(ctx, D, sp.badge, 560, 145, 62, '#dc2626', '#ffffff', 980, '#fde047');

        const f = fitCached(ctx, T.head, { maxW: 1000, maxH: 470, size: 204, minSize: 100, lineHeight: 1.06 });
        const tg = ctx.createLinearGradient(0, 250, 0, 680);
        tg.addColorStop(0, '#ffffff'); tg.addColorStop(0.5, D.accent); tg.addColorStop(1, D.medal[1]);
        stroked(ctx, f.lines, 465, f.lh, tg, Math.max(16, Math.round(f.size / 7)), 560, D);

        drawPill(ctx, D, '🗓️ ' + range, 560, 800, 54, D.deep(0.92), '#ffffff', 1000, D.accent);

        fitOneCached(ctx, T.sub, 1000, 46, 26);
        stroked(ctx, [T.sub], 935, 56, '#ffffff', 10, 560, D);

        // Right side glowing Rashi medallions
        const pos = sp.chips.length === 4
            ? [[1275, 295], [1655, 295], [1275, 690], [1655, 690]]
            : [[1465, 275], [1255, 695], [1675, 695]];
        sp.chips.forEach((ch, k) => {
            const [x, y] = pos[k] || pos[0];
            drawChipMedallion(ctx, D, lang, ch, x, y, 132, 52, sp.rank ? k + 1 : null, 5, 1.8);
        });
    }

    function dailyDateLabel(dateStr, lang) {
        try {
            const L = wl(lang);
            const d = new Date(dateStr + 'T00:00:00');
            return wnum(d.toLocaleDateString(L.locale, { day: 'numeric', month: 'long', year: 'numeric', weekday: 'long' }), lang);
        } catch (e) { return dateStr; }
    }

    function computeDailySpecial({ items, lang, festival = '' }) {
        const L = wl(lang), S = DAILY_SP[lang] || DAILY_SP.gujarati;
        const fname = festival ? ((CFG.THEME_TXT?.[lang] || CFG.THEME_TXT?.gujarati)?.festNames?.[festival] || '') : '';
        const total = it => wRating(it) * 100 + ['love', 'career', 'health'].reduce((s, k) => s + wScore(it, k + '_score'), 0);
        const picks = [...items].sort((a, b) => (total(b) - total(a)) || a._idx - b._idx).slice(0, 4);
        const dtLbl = dt(lang);
        const chips = picks.map(it => ({
            idx: it._idx,
            glyph: SYMBOLS[it._idx] + '︎', pair: false, name: L.names[it._idx],
            line: '★ '.repeat(wRating(it)).trim() + '  •  ' + wnum(Math.round((wScore(it, 'love_score') + wScore(it, 'career_score') + wScore(it, 'health_score')) * 10 / 3), lang) + '%',
        }));
        const list = picks.map(it => L.names[it._idx]).join(', ');
        return {
            key: fname ? 'fest' : 'daily_lucky4',
            head: fname ? fill(S.festHead, { f: fname }) : S.head,
            yt: fname ? S.festYt.replace('{f}', fname) : S.yt,
            badge: fname ? fill(S.festBadge, { f: fname }) : S.badge,
            say: fill(fname ? S.festSay : S.say, { l: list, f: fname }) + ' ' + S.outro,
            chapter: S.chapter, hint: S.hint,
            emoji: fname ? '🪔' : '🍀',
            names: chips.map(c => c.name).join(', '),
            chips, rank: true,
        };
    }

    // =====================================================================
    //  🎬 UNIFIED PLAN + CONTINUOUS TIMELINE RENDERER (Weekly + Daily)
    // =====================================================================
    function buildPlan({ mode = 'week', items, lang, weekStart = '', weekEnd = '', date = '', festival = '', devta = null, durations = null }) {
        const isDaily = mode === 'daily';
        const L = wl(lang), T = isDaily ? dt(lang) : wt(lang), S = CFG.SHORT_I18N?.[lang] || CFG.SHORT_I18N?.gujarati;
        const range = isDaily ? dailyDateLabel(date || weekStart, lang) : weekRangeLabel(weekStart, weekEnd, lang);
        const sp = isDaily ? computeDailySpecial({ items, lang, festival }) : computeSpecial({ items, lang, weekStart, festival });

        const frames = [
            { kind: 'intro', label: T.start, text: fill(T.introSay, { r: range, v: devta?.line ? endDot(devta.line) : '' }).replace(/\s+/g, ' ').trim(), item: null, pos: 0 },
            { kind: 'special', label: sp.chapter, text: sp.say, item: null, pos: 0 },
        ];
        items.forEach((it, k) => frames.push({
            kind: 'rashi',
            label: SYMBOLS[it._idx] + ' ' + L.names[it._idx],
            text: isDaily
                ? fill(T.rashiSay, {
                    n: L.names[it._idx], o: endDot(it.prediction), l: endDot(it.love), c: endDot(it.career),
                    h: endDot(it.health), d: endDot(it.do || '—'), x: endDot(it.dont || '—'), u: endDot(it.upay),
                })
                : fill(T.rashiSay, {
                    n: L.names[it._idx], o: endDot(it.overview), l: endDot(it.love), c: endDot(it.career),
                    m: endDot(it.money), h: endDot(it.health), d: wDayNames(it, lang, true) || '—', u: endDot(it.upay),
                }),
            item: it,
            pos: k + 1,
        }));
        frames.push({ kind: 'end', label: null, text: T.endSay, item: null, pos: 0 });

        const defDurs = frames.map(f => f.kind === 'intro' ? 10.5 : (f.kind === 'end' ? 8.0 : (f.kind === 'special' ? 12.5 : (isDaily ? 15.0 : 16.0))));
        const durs = (Array.isArray(durations) && durations.length === frames.length) ? durations.map(Number) : defDurs;

        let tAcc = 0;
        const timeline = frames.map((f, idx) => {
            const dur = Math.max(5.0, durs[idx] || 12.0);
            const seg = { ...f, idx, at: tAcc, dur, end: tAcc + dur };
            tAcc += dur;
            return seg;
        });

        const title = fill(sp.yt, { r: range });
        const lines = items.map(it => SYMBOLS[it._idx] + ' ' + L.names[it._idx] + ': ' + wShort(it)).join('\n');
        const caption = `${title}\n\n${sp.emoji} ${sp.head}: ${sp.names}\n\n${fill(T.descIntro, { r: range })}\n\n[CHAPTERS]\n\n${lines}\n\n${S.endAsk}\n\n${T.tags}`;

        return {
            mode, isDaily, lang, weekStart: weekStart || date, weekEnd, date: date || weekStart,
            festival, devta, range, special: sp, items,
            frames: timeline, durations: durs, total: tAcc,
            title, caption, chapterHead: T.chapterHead || '',
        };
    }

    function drawScene(ctx, plan, segIdx, localT, dur, globalT) {
        const seg = plan.frames[segIdx];
        if (!seg) return;
        prepCtx(ctx);
        if (seg.kind === 'intro') drawIntro(ctx, plan, localT, dur, globalT);
        else if (seg.kind === 'special') drawSpecial(ctx, plan, localT, dur, globalT);
        else if (seg.kind === 'rashi') drawRashi(ctx, plan, seg.item, seg.pos, localT, dur, globalT);
        else drawEnd(ctx, plan, localT, dur, globalT);
    }

    /** Poori video (t = 0 .. plan.total) — scenes + widescreen transitions between every chapter. */
    function drawMovie(ctx, plan, t) {
        const frames = plan.frames;
        let segIdx = frames.length - 1;
        for (let i = 0; i < frames.length; i++) {
            if (t < frames[i].end) { segIdx = i; break; }
        }
        const seg = frames[segIdx];
        const localT = Math.max(0, t - seg.at);
        drawScene(ctx, plan, segIdx, localT, seg.dur, t);

        // Transition overlay at every cut boundary (dur = 0.65s)
        const trDur = 0.65, half = trDur / 2;
        const D = wdz(plan.lang);
        for (let i = 1; i < frames.length; i++) {
            const cut = frames[i].at;
            if (Math.abs(t - cut) <= half) {
                const p = (t - (cut - half)) / trDur;
                const kind = TRANS_KINDS[(i - 1) % TRANS_KINDS.length];
                drawTransition(ctx, kind, p, D);
                break;
            }
        }
        return seg;
    }

    return {
        VW, VH, WEEK_I18N, WEEK_SP, configure,
        weekRangeLabel, buildPlan, drawThumb, drawScene, drawMovie,
        art: { transition: drawTransition, TRANS: TRANS_KINDS, emblem: drawGoldEmblem },   // Long Rashifal bhi yahi use karta hai
    };
})();
</script>
