<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // ffmpeg binary path (card image -> reel video conversion)
    'ffmpeg' => [
        'path' => env('FFMPEG_PATH', 'ffmpeg'),
        // Quiz reel ke countdown number ke liye TTF font. Khaali chhodo to
        // common Windows/Linux paths khud dhoond liye jaate hain.
        'font' => env('FFMPEG_FONT'),
    ],

    // 🎨 Vector Video Studio — Remotion project (video-studio/) aur Node.js
    'video_studio' => [
        'path' => env('VIDEO_STUDIO_PATH', base_path('video-studio')),
        'node' => env('VIDEO_STUDIO_NODE', 'node'),
    ],

    // TTS voice-over settings. free_fallback: Gemini ki 10/din limit khatam hone
    // par free Google Translate TTS (unlimited) par gir jao.
    'tts' => [
        'free_fallback' => env('TTS_FREE_FALLBACK', true),
    ],

    // Google AI Studio (Gemini) — TTS voice-over for reels/shorts.
    // Free API key: https://aistudio.google.com/apikey
    'gemini' => [
        'key'         => env('GEMINI_API_KEY'),
        'tts_model'   => env('GEMINI_TTS_MODEL', 'gemini-2.5-flash-preview-tts'),
        'tts_voice'   => env('GEMINI_TTS_VOICE', 'Kore'), // default voice (Hindi supported)
        'image_model' => env('GEMINI_IMAGE_MODEL', 'gemini-2.5-flash-image'), // "Nano Banana"
        // Studio text (JSON) ke models — pehla fail ho to agla. Google model band kare to .env se badlo.
        'text_models' => array_filter(array_map('trim', explode(',', env('GEMINI_TEXT_MODELS', 'gemini-2.5-flash,gemini-3.5-flash-lite')))),
    ],

    // Pixabay — free stock vectors/illustrations (Kids Yoga ke pose images ke liye).
    // Free API key: https://pixabay.com/api/docs/ (account banao → key mil jaati hai)
    // Key na ho to Yoga studio ka Pixabay search band rehta hai, baaki sab chalta hai.
    'pixabay' => [
        'key' => env('PIXABAY_KEY'),
    ],

    // Pollinations (AI tasveer) — bina key: 1 tasveer / 45 sec + watermark (crop ho jaata hai).
    // Key (https://enter.pollinations.ai) daalne par seema hat jaati hai.
    'pollinations' => [
        'key' => env('POLLINATIONS_KEY'),
    ],

    // Instagram comment auto-reply webhook (Meta App dashboard → Webhooks).
    // verify_token: wahi jo Meta dashboard me "Verify Token" me daala.
    // app_secret:   App secret — har webhook POST ka signature isi se verify hota hai.
    'instagram_webhook' => [
        'verify_token' => env('IG_WEBHOOK_VERIFY_TOKEN'),
        'app_secret'   => env('IG_APP_SECRET'),
    ],

    // Google / YouTube Data API v3 (OAuth) — Shorts auto-upload
    // client id/secret Google Cloud Console se aate hain (app-level, sabhi users share karte hain).
    // Har user apna channel OAuth se connect karta hai (refresh token per-user settings me).
    'youtube' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Google Console me isi exact URL ko "Authorized redirect URI" me daalna hai.
        'redirect'      => env('GOOGLE_REDIRECT_URI'),
    ],

];
