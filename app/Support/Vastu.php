<?php

namespace App\Support;

/**
 * 🏠 Vastu ke chhote niyam — har video ek topic (tijori, mukhya darwaza, rasoi…), har niyam ka apna AI chitra.
 * Engine Animated Katha ka "AI Cinematic" hai (toon/_ai_scene) — Ken Burns camera, crossfade, AI awaaz.
 */
class Vastu
{
    public const TYPE = 'vastu';

    /** AskedQuestion topic — kaun sa topic kis bhasha me ban chuka (page par ✅). */
    public const TOPIC = 'vastu: made';

    public const LANGUAGES = ['hindi' => 'हिंदी', 'gujarati' => 'ગુજરાતી'];

    /** Taiyar topic (Hindi) — Gujarati script inhi ka anuvaad hoti hai. Naya topic yahin jodo. */
    public const TOPICS = [
        'घर में तिजोरी किस दिशा में रखें',
        'मुख्य दरवाज़े के वास्तु नियम',
        'रसोई किस दिशा में होनी चाहिए',
        'घर के मंदिर के वास्तु नियम',
        'बेडरूम में ये गलतियाँ कभी न करें',
        'घर में आईना कहाँ लगाएँ',
        'तुलसी का पौधा किस दिशा में लगाएँ',
        'घर में ये चीज़ें कभी न रखें',
        'सोते समय सिर किस दिशा में हो',
        'पैसों की तंगी दूर करने के वास्तु उपाय',
        'घर में घड़ी किस दिशा में लगाएँ',
        'मनी प्लांट लगाने के सही नियम',
        'बाथरूम और शौचालय के वास्तु नियम',
        'पढ़ाई की टेबल किस दिशा में रखें',
        'घर में कौन सी तस्वीरें न लगाएँ',
        'झाड़ू रखने के वास्तु नियम',
        'पानी की टंकी और नल के वास्तु नियम',
        'दुकान और ऑफिस के वास्तु नियम',
        'ईशान कोण (उत्तर-पूर्व) को साफ़ क्यों रखें',
        'जूते-चप्पल कहाँ रखें',
        'घर में कछुआ रखने का सही तरीका',
        'गृह प्रवेश से पहले के वास्तु नियम',
        'घर में टूटी चीज़ें क्यों न रखें',
        'सीढ़ियों के वास्तु नियम',
        'घर में दीपक किस दिशा में जलाएँ',
    ];

    public const HASHTAGS = '#vastu #vastutips #vastushastra #vastuforhome #ghar #positiveenergy #वास्तु #वास्तुशास्त्र';

    public static function title(string $lang): string
    {
        return $lang === 'gujarati' ? 'વાસ્તુ ટિપ્સ — ગુજરાતી' : 'वास्तु टिप्स — हिंदी';
    }

    /** "Ban chuka" record ki key (topic + bhasha). */
    public static function doneKey(string $topic, string $lang): string
    {
        return 'vastu|' . $lang . '|' . trim($topic);
    }
}
