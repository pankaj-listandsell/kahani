<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\CarouselController;
use App\Http\Controllers\Admin\CustomReelController;
use App\Http\Controllers\Admin\PanditStudioController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FacebookController;
use App\Http\Controllers\Admin\InstagramController;
use App\Http\Controllers\Admin\JanmMahinaController;
use App\Http\Controllers\Admin\ToonKathaController;
use App\Http\Controllers\Admin\VastuController;
use App\Http\Controllers\Admin\VarshphalController;
use App\Http\Controllers\Admin\NuskhaController;
use App\Http\Controllers\Admin\PremPatraController;
use App\Http\Controllers\Admin\PartController;
use App\Http\Controllers\Admin\PanchangController;
use App\Http\Controllers\Admin\RashifalController;
use App\Http\Controllers\Admin\RashifalLongController;
use App\Http\Controllers\Admin\RashifalPostController;
use App\Http\Controllers\Admin\SalahController;
use App\Http\Controllers\Admin\RomanceController;
use App\Http\Controllers\Admin\DharmikController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StoryController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\GrowthController;
use App\Http\Controllers\Admin\RashiYogController;
use App\Http\Controllers\Admin\KhaasDinController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\YoutubeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Home — seedha admin dashboard / login par bhej do (koi public site nahi)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
})->name('home');

/*
|--------------------------------------------------------------------------
| Auth routes — admin login/logout
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')
    ->middleware('throttle:5,1'); // 1 minute me max 5 login try (password guessing rokne ke liye)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/privacy-policy', function () {
    return view('privacy');
})->name('privacy');

/*
|--------------------------------------------------------------------------
| Admin routes — sirf logged-in admin (middleware 'auth')
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'menu'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard & Analytics
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::post('analytics/refresh', [AnalyticsController::class, 'refresh'])->name('analytics.refresh');
    Route::post('followers/refresh', [AnalyticsController::class, 'refreshFollowers'])->name('followers.refresh');

    // 🗓️ Content Calendar — agle 7 din: kis platform par kab kya jaayega, kaunse slot khaali hain
    Route::get('calendar', [\App\Http\Controllers\Admin\CalendarController::class, 'index'])->name('calendar.index');

    // 🤖 AI Quota — Gemini keys ka aaj ka istemal, limit, aur studio-wise kharch
    Route::get('ai-usage', [\App\Http\Controllers\Admin\AiUsageController::class, 'index'])->name('ai_usage.index');

    // Settings
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::post('settings/reel-motion', [SettingsController::class, 'updateReelMotion'])->name('settings.reelmotion');
    Route::post('settings/reel-audio', [SettingsController::class, 'updateReelAudio'])->name('settings.reelaudio');
    Route::post('settings/reel-outro', [SettingsController::class, 'updateReelOutro'])->name('settings.reeloutro');
    Route::put('settings/quiz-caption', [SettingsController::class, 'updateQuizCaption'])->name('settings.quizcaption');
    Route::put('settings/gemini-keys', [SettingsController::class, 'updateGeminiKeys'])->name('settings.geminikeys');
    Route::put('settings/cloudflare', [SettingsController::class, 'updateCloudflare'])->name('settings.cloudflare');
    Route::put('settings/tts-provider', [SettingsController::class, 'updateTtsProvider'])->name('settings.ttsprovider');

    // Instagram
    Route::get('instagram', [InstagramController::class, 'index'])->name('instagram.index');
    Route::put('instagram/settings', [InstagramController::class, 'saveSettings'])->name('instagram.settings');
    // Pura token dikhana — password se confirm, 1 minute me max 5 try
    Route::post('instagram/token/reveal', [InstagramController::class, 'revealToken'])
        ->middleware('throttle:5,1')->name('instagram.token.reveal');
    Route::put('instagram/auto-post',[InstagramController::class, 'saveAutoPost'])->name('instagram.autopost');
    Route::post('instagram/test', [InstagramController::class, 'test'])->name('instagram.test');
    Route::get('instagram/limit', [InstagramController::class, 'limit'])->name('instagram.limit');
    Route::post('instagram/music', [InstagramController::class, 'saveReelMusic'])->name('instagram.music');
    Route::delete('instagram/music', [InstagramController::class, 'removeReelMusic'])->name('instagram.music.remove');
    Route::get('instagram/cards/{card}/caption', [InstagramController::class, 'getCaption'])->name('instagram.card.caption.get');
    Route::post('instagram/cards/{card}/caption/generate', [InstagramController::class, 'generateCaption'])->name('instagram.card.caption.generate');
    Route::put('instagram/cards/{card}/caption', [InstagramController::class, 'saveCaption'])->name('instagram.card.caption.save');
    Route::post('instagram/cards/{card}/post', [InstagramController::class, 'postCard'])->name('instagram.card.post');
    Route::post('instagram/cards/{card}/reel', [InstagramController::class, 'postReel'])->name('instagram.card.reel');
    Route::post('instagram/parts/{part}/post', [InstagramController::class, 'postPart'])->name('instagram.part.post');
    Route::post('instagram/parts/{part}/reels', [InstagramController::class, 'postPartReels'])->name('instagram.part.reels');
    Route::post('instagram/parts/{part}/captions', [InstagramController::class, 'generatePartCaptions'])->name('instagram.part.captions');

    // YouTube (Shorts)
    Route::get('youtube', [YoutubeController::class, 'index'])->name('youtube.index');
    Route::get('youtube/connect', [YoutubeController::class, 'connect'])->name('youtube.connect');
    Route::get('youtube/callback', [YoutubeController::class, 'callback'])->name('youtube.callback');
    Route::put('youtube/app', [YoutubeController::class, 'saveApp'])->name('youtube.app');
    Route::post('youtube/disconnect', [YoutubeController::class, 'disconnect'])->name('youtube.disconnect');
    Route::post('youtube/test', [YoutubeController::class, 'test'])->name('youtube.test');
    Route::put('youtube/auto-post', [YoutubeController::class, 'saveAutoPost'])->name('youtube.autopost');
    Route::post('youtube/run-now', [YoutubeController::class, 'runNow'])->name('youtube.runnow');
    Route::post('youtube/unlock', [YoutubeController::class, 'unlock'])->name('youtube.unlock');
    Route::post('youtube/retry-token-failed', [YoutubeController::class, 'retryTokenFailed'])->name('youtube.retrytoken');
    Route::post('youtube/music', [YoutubeController::class, 'saveMusic'])->name('youtube.music');
    Route::delete('youtube/music', [YoutubeController::class, 'removeMusic'])->name('youtube.music.remove');
    Route::get('youtube/cards/{card}/caption', [YoutubeController::class, 'getCaption'])->name('youtube.card.caption.get');
    Route::post('youtube/cards/{card}/caption/generate', [YoutubeController::class, 'generateCaption'])->name('youtube.card.caption.generate');
    Route::put('youtube/cards/{card}/caption', [YoutubeController::class, 'saveCaption'])->name('youtube.card.caption.save');
    Route::post('youtube/cards/{card}/short', [YoutubeController::class, 'postCard'])->name('youtube.card.short');
    Route::post('youtube/parts/{part}/captions', [YoutubeController::class, 'generatePartCaptions'])->name('youtube.part.captions');

    // Facebook (Page photo + Reel)
    Route::get('facebook', [FacebookController::class, 'index'])->name('facebook.index');
    Route::put('facebook/settings', [FacebookController::class, 'saveSettings'])->name('facebook.settings');
    Route::put('facebook/auto-post', [FacebookController::class, 'saveAutoPost'])->name('facebook.autopost');
    Route::post('facebook/test', [FacebookController::class, 'test'])->name('facebook.test');
    Route::post('facebook/cards/{card}/photo', [FacebookController::class, 'postCard'])->name('facebook.card.photo');
    Route::post('facebook/cards/{card}/reel', [FacebookController::class, 'postReel'])->name('facebook.card.reel');
    Route::post('facebook/parts/{part}/photos', [FacebookController::class, 'postPart'])->name('facebook.part.photos');
    Route::post('facebook/parts/{part}/reels', [FacebookController::class, 'postPartReels'])->name('facebook.part.reels');

    // 👮 Quiz = "Gujarat Constable Special 2026" — syllabus par animation wali quiz video (MP4)
    Route::get('quiz', [QuizController::class, 'index'])->name('quiz.index');
    Route::post('quiz/generate', [QuizController::class, 'generate'])->name('quiz.generate');
    Route::post('quiz/voice', [QuizController::class, 'voice'])->name('quiz.voice');
    Route::post('quiz/save', [QuizController::class, 'save'])->name('quiz.save');
    Route::post('quiz/guide/generate', [QuizController::class, 'guideGenerate'])->name('quiz.guide.generate'); // 📋 Jaankari (details) video
    Route::post('quiz/guide/save', [QuizController::class, 'guideSave'])->name('quiz.guide.save');
    Route::post('quiz/motivation/generate', [QuizController::class, 'motivationGenerate'])->name('quiz.motivation.generate'); // 💪 Motivation video
    Route::post('quiz/motivation/save', [QuizController::class, 'motivationSave'])->name('quiz.motivation.save');
    Route::post('quiz/image/search', [QuizController::class, 'imageSearch'])->name('quiz.image.search');
    Route::post('quiz/image/pick', [QuizController::class, 'imagePick'])->name('quiz.image.pick');
    Route::post('quiz/image/upload', [QuizController::class, 'imageUpload'])->name('quiz.image.upload');
    Route::post('quiz/image/ai', [QuizController::class, 'imageAi'])->name('quiz.image.ai');
    Route::post('quiz/timer', [QuizController::class, 'timer'])->name('quiz.timer'); // purane card wale quiz ki timer reel
    Route::get('quiz/{story}', [QuizController::class, 'show'])->name('quiz.show');
    Route::delete('quiz/{story}', [QuizController::class, 'destroy'])->name('quiz.destroy');

    // 📈 Growth Tips Video — FB / Instagram settings, phone screen par step-by-step
    Route::get('growth', [GrowthController::class, 'index'])->name('growth.index');
    Route::post('growth/generate', [GrowthController::class, 'generate'])->name('growth.generate');
    Route::post('growth/voice', [GrowthController::class, 'voice'])->name('growth.voice');
    Route::post('growth/save', [GrowthController::class, 'save'])->name('growth.save');
    Route::get('growth/{story}', [GrowthController::class, 'show'])->name('growth.show');
    Route::delete('growth/{story}', [GrowthController::class, 'destroy'])->name('growth.destroy');
    Route::get('rashi-yog', [RashiYogController::class, 'index'])->name('rashi_yog.index');
    Route::post('rashi-yog/generate', [RashiYogController::class, 'generate'])->name('rashi_yog.generate');
    Route::post('rashi-yog/voice', [RashiYogController::class, 'voice'])->name('rashi_yog.voice');
    Route::post('rashi-yog/save', [RashiYogController::class, 'save'])->name('rashi_yog.save');
    Route::get('rashi-yog/{story}', [RashiYogController::class, 'show'])->name('rashi_yog.show');
    Route::delete('rashi-yog/{story}', [RashiYogController::class, 'destroy'])->name('rashi_yog.destroy');
    Route::get('khaas-din', [KhaasDinController::class, 'index'])->name('khaas_din.index');
    Route::post('khaas-din/generate', [KhaasDinController::class, 'generate'])->name('khaas_din.generate');
    Route::post('khaas-din/voice', [KhaasDinController::class, 'voice'])->name('khaas_din.voice');
    Route::post('khaas-din/save', [KhaasDinController::class, 'save'])->name('khaas_din.save');
    Route::get('khaas-din/{story}', [KhaasDinController::class, 'show'])->name('khaas_din.show');
    Route::delete('khaas-din/{story}', [KhaasDinController::class, 'destroy'])->name('khaas_din.destroy');


    // 💬 Salah Studio (Reader ka sawaal + expert jawab — advice text cards)
    Route::get('salah', [SalahController::class, 'index'])->name('salah.index');
    Route::post('salah/generate', [SalahController::class, 'generate'])->name('salah.generate');
    Route::post('salah/save', [SalahController::class, 'save'])->name('salah.save');
    Route::post('salah/voice', [SalahController::class, 'voice'])->name('salah.voice');
    Route::post('salah/card/{card}/video', [SalahController::class, 'cardVideo'])->whereNumber('card')->name('salah.card.video');
    Route::get('salah/{story}', [SalahController::class, 'show'])->name('salah.show');
    Route::delete('salah/{story}', [SalahController::class, 'destroy'])->name('salah.destroy');

    // 🔞 Adult Kahani — 1 card me poori romantic kahani (Salah jaisa pipeline, alag menu)
    Route::get('romance', [RomanceController::class, 'index'])->name('romance.index');
    Route::post('romance/generate', [RomanceController::class, 'generate'])->name('romance.generate');
    Route::post('romance/save', [RomanceController::class, 'save'])->name('romance.save');
    Route::post('romance/voice', [RomanceController::class, 'voice'])->name('romance.voice');
    Route::post('romance/card/{card}/video', [RomanceController::class, 'cardVideo'])->whereNumber('card')->name('romance.card.video');
    Route::get('romance/{story}', [RomanceController::class, 'show'])->name('romance.show');
    Route::delete('romance/{story}', [RomanceController::class, 'destroy'])->name('romance.destroy');

    // 🙏 Dharmik Card Studio — mantra list / niyam grid / "kem?" article (4:5 text cards)
    Route::get('dharmik', [DharmikController::class, 'index'])->name('dharmik.index');
    Route::post('dharmik/generate', [DharmikController::class, 'generate'])->name('dharmik.generate');
    Route::post('dharmik/save', [DharmikController::class, 'save'])->name('dharmik.save');
    Route::get('dharmik/{story}', [DharmikController::class, 'show'])->name('dharmik.show');
    Route::delete('dharmik/{story}', [DharmikController::class, 'destroy'])->name('dharmik.destroy');

    // 🔯 Aaj nu Rashifal — 12 rashi cards, sirf apne din auto-post
    // 📅 Aaj nu Panchang
    Route::get('panchang', [PanchangController::class, 'index'])->name('panchang.index');
    Route::post('panchang/compute', [PanchangController::class, 'compute'])->name('panchang.compute');
    Route::post('panchang/save', [PanchangController::class, 'save'])->name('panchang.save');
    Route::get('panchang/{story}', [PanchangController::class, 'show'])->name('panchang.show');
    Route::delete('panchang/{story}', [PanchangController::class, 'destroy'])->name('panchang.destroy');

    Route::get('rashifal', [RashifalController::class, 'index'])->name('rashifal.index');
    Route::post('rashifal/generate', [RashifalController::class, 'generate'])->name('rashifal.generate');
    Route::post('rashifal/festival', [RashifalController::class, 'festival'])->name('rashifal.festival');
    Route::post('rashifal/save', [RashifalController::class, 'save'])->name('rashifal.save');
    Route::post('rashifal/advance', [RashifalController::class, 'advance'])->name('rashifal.advance');                // ⏰ kal ka rashifal aaj shaam
    Route::post('rashifal/voice',[RashifalController::class, 'voice'])->name('rashifal.voice');                     // 🎙 rashi video ki AI awaaz
    Route::post('rashifal/card/{card}/video', [RashifalController::class, 'cardVideo'])->name('rashifal.card.video'); // 🎬 animated rashi video
    Route::post('rashifal/short', [RashifalController::class, 'saveShort'])->name('rashifal.short.save');
    Route::post('rashifal/short/{part}/preview', [RashifalController::class, 'previewShort'])->name('rashifal.short.preview');
    Route::post('rashifal/short/{part}/upload', [RashifalController::class, 'uploadShort'])->name('rashifal.short.upload');
    Route::post('rashifal/short/{part}/facebook', [RashifalController::class, 'facebookShort'])->name('rashifal.short.facebook');
    Route::post('rashifal/{story}/facebook', [RashifalController::class, 'facebookAlbum'])->name('rashifal.facebook');
    Route::post('rashifal/week/voice', [RashifalController::class, 'weekVoice'])->name('rashifal.week.voice');
    Route::post('rashifal/week/save', [RashifalController::class, 'saveWeek'])->name('rashifal.week.save');
    // 📸 Rashifal Post — alag account ke liye agle din ke 2 carousel (18:00 + 20:00 auto)
    Route::get('rashifal-post', [RashifalPostController::class, 'index'])->name('rashifal_post.index');
    Route::post('rashifal-post/generate', [RashifalPostController::class, 'generate'])->name('rashifal_post.generate');
    Route::post('rashifal-post', [RashifalPostController::class, 'store'])->name('rashifal_post.store');
    Route::post('rashifal-post/card/{card}/retry', [RashifalPostController::class, 'retry'])->whereNumber('card')->name('rashifal_post.retry');
    Route::get('rashifal-post/card/{card}/channel', [RashifalPostController::class, 'channel'])->whereNumber('card')->name('rashifal_post.channel');
    Route::delete('rashifal-post/{story}', [RashifalPostController::class, 'destroy'])->whereNumber('story')->name('rashifal_post.destroy');

    // 🎬 Long Rashifal — roz 2 rashi ke 6–7 min ke video (ek din pehle 18:00 + 20:00). 'rashifal/{story}' se PEHLE hona zaroori
    Route::get('rashifal/long', [RashifalLongController::class, 'index'])->name('rashifal.long.index');
    Route::post('rashifal/long/script', [RashifalLongController::class, 'script'])->name('rashifal.long.script');
    Route::post('rashifal/long/voice', [RashifalLongController::class, 'voice'])->name('rashifal.long.voice');
    Route::post('rashifal/long/chunk', [RashifalLongController::class, 'chunk'])->name('rashifal.long.chunk');       // video tukdon me
    Route::post('rashifal/long/save', [RashifalLongController::class, 'save'])->name('rashifal.long.save');
    Route::post('rashifal/long/auto', [RashifalLongController::class, 'auto'])->name('rashifal.long.auto');
    Route::post('rashifal/long/{story}/upload', [RashifalLongController::class, 'upload'])->name('rashifal.long.upload');
    Route::delete('rashifal/long/{story}', [RashifalLongController::class, 'destroy'])->name('rashifal.long.destroy');

    Route::get('rashifal/{story}', [RashifalController::class, 'show'])->name('rashifal.show');
    Route::delete('rashifal/{story}', [RashifalController::class, 'destroy'])->name('rashifal.destroy');

    // 🌿 Gharelu Nuskhe & Recipe cards
    Route::get('nuskha', [NuskhaController::class, 'index'])->name('nuskha.index');
    Route::post('nuskha/generate', [NuskhaController::class, 'generate'])->name('nuskha.generate');
    Route::post('nuskha/save', [NuskhaController::class, 'save'])->name('nuskha.save');
    Route::get('nuskha/{story}', [NuskhaController::class, 'show'])->name('nuskha.show');
    Route::delete('nuskha/{story}', [NuskhaController::class, 'destroy'])->name('nuskha.destroy');

    // 🎂 Janm Mahina Studio — "December me janme log kaise hote hain"
    Route::get('janm-mahina', [JanmMahinaController::class, 'index'])->name('janm_mahina.index');
    Route::post('janm-mahina/generate', [JanmMahinaController::class, 'generate'])->name('janm_mahina.generate');
    Route::post('janm-mahina/save', [JanmMahinaController::class, 'save'])->name('janm_mahina.save');
    Route::get('janm-mahina/{story}', [JanmMahinaController::class, 'show'])->name('janm_mahina.show');
    Route::delete('janm-mahina/{story}', [JanmMahinaController::class, 'destroy'])->name('janm_mahina.destroy');

    // 🔮 Varshphal Kundli Video — "Tula Rashi Varshphal 2027 | Bhagyashali rashiyon me Nambar 2 🏆"
    Route::get('varshphal', [VarshphalController::class, 'index'])->name('varshphal.index');
    Route::post('varshphal/generate', [VarshphalController::class, 'generate'])->name('varshphal.generate');
    Route::post('varshphal/voice', [VarshphalController::class, 'voice'])->name('varshphal.voice');
    Route::post('varshphal/save', [VarshphalController::class, 'save'])->name('varshphal.save');
    Route::post('varshphal/post-custom', [VarshphalController::class, 'postCustom'])->name('varshphal.post_custom');
    Route::delete('varshphal/post-custom/{card}', [VarshphalController::class, 'cancelCustom'])->whereNumber('card')->name('varshphal.post_custom.cancel');
    Route::get('varshphal/{story}', [VarshphalController::class, 'show'])->name('varshphal.show');
    Route::delete('varshphal/{story}', [VarshphalController::class, 'destroy'])->name('varshphal.destroy');

    // 🎬 Animated Katha — koi bhi topic → poori animation wali reel (Hindi + English)
    Route::get('toon', [ToonKathaController::class, 'index'])->name('toon.index');
    Route::post('toon/generate', [ToonKathaController::class, 'generate'])->name('toon.generate');
    Route::post('toon/voice', [ToonKathaController::class, 'voice'])->name('toon.voice');
    Route::post('toon/save', [ToonKathaController::class, 'save'])->name('toon.save');
    Route::post('toon/image/search', [ToonKathaController::class, 'imageSearch'])->name('toon.image.search');
    Route::post('toon/image/pick', [ToonKathaController::class, 'imagePick'])->name('toon.image.pick');
    Route::post('toon/image/upload', [ToonKathaController::class, 'imageUpload'])->name('toon.image.upload');
    Route::post('toon/image/ai', [ToonKathaController::class, 'imageAi'])->name('toon.image.ai');
    Route::get('toon/{story}', [ToonKathaController::class, 'show'])->name('toon.show');
    Route::delete('toon/{story}', [ToonKathaController::class, 'destroy'])->name('toon.destroy');

    // 🏠 Vastu Video — AI tasveer + apna animation (6 look, compass, sahi/galat), Hindi + Gujarati
    // 🧘 Pandit Video Studio — YouTube link → Vector Pandit / Deity video (menu: pandit_studio, admin users ko de sakta hai)
    Route::get('pandit-studio', [PanditStudioController::class, 'index'])->name('pandit_studio.index');
    Route::post('pandit-studio/generate', [PanditStudioController::class, 'generate'])->name('pandit_studio.generate');
    Route::post('pandit-studio/voice', [PanditStudioController::class, 'voice'])->name('pandit_studio.voice');
    Route::post('pandit-studio/build', [PanditStudioController::class, 'build'])->name('pandit_studio.build');
    Route::put('pandit-studio/{card}', [PanditStudioController::class, 'update'])->whereNumber('card')->name('pandit_studio.update');
    Route::get('pandit-studio/{card}/download', [PanditStudioController::class, 'downloadVideo'])->whereNumber('card')->name('pandit_studio.download_video');
    Route::get('pandit-studio/{card}/cover', [PanditStudioController::class, 'downloadCover'])->whereNumber('card')->name('pandit_studio.download_cover');
    Route::delete('pandit-studio/{card}', [PanditStudioController::class, 'destroy'])->whereNumber('card')->name('pandit_studio.destroy');

    Route::get('vastu', [VastuController::class, 'index'])->name('vastu.index');
    Route::post('vastu/generate', [VastuController::class, 'generate'])->name('vastu.generate');
    Route::post('vastu/voice', [VastuController::class, 'voice'])->name('vastu.voice');
    Route::post('vastu/save', [VastuController::class, 'save'])->name('vastu.save');
    Route::post('vastu/image/upload', [VastuController::class, 'imageUpload'])->name('vastu.image.upload');
    Route::post('vastu/image/ai', [VastuController::class, 'imageAi'])->name('vastu.image.ai');
    Route::get('vastu/{story}', [VastuController::class, 'show'])->name('vastu.show');
    Route::delete('vastu/{story}', [VastuController::class, 'destroy'])->name('vastu.destroy');

    // 🎠 Saveable Dharma Carousels — 4-8 swipeable slides (1080×1350 JPG) + direct IG Carousel publish
    Route::get('carousels', [CarouselController::class, 'index'])->name('carousels.index');
    Route::post('carousels/generate', [CarouselController::class, 'generate'])->name('carousels.generate');
    Route::post('carousels', [CarouselController::class, 'store'])->name('carousels.store');
    Route::post('carousels/{card}/publish', [CarouselController::class, 'publish'])->whereNumber('card')->name('carousels.publish');
    Route::get('carousels/{card}/slide/{index}', [CarouselController::class, 'downloadSlide'])->whereNumber(['card', 'index'])->name('carousels.download_slide');
    Route::delete('carousels/{card}', [CarouselController::class, 'destroy'])->whereNumber('card')->name('carousels.destroy');

    // 💌 Prem Patra (love letters — har card alag love theme)
    Route::get('patra', [PremPatraController::class, 'index'])->name('patra.index');
    Route::post('patra/generate', [PremPatraController::class, 'generate'])->name('patra.generate');
    Route::post('patra/save', [PremPatraController::class, 'save'])->name('patra.save');
    Route::get('patra/{story}', [PremPatraController::class, 'show'])->name('patra.show');
    Route::delete('patra/{story}', [PremPatraController::class, 'destroy'])->name('patra.destroy');

    // Topic se AI kahani generate (create form bharne ke liye) — resource se pehle
    Route::post('stories/generate', [StoryController::class, 'generateFromTopic'])->name('stories.generate');

    // Dusri website se kahani(yan) import (URL se) — resource se pehle
    Route::post('stories/import', [StoryController::class, 'import'])->name('stories.import');

    // Bulk delete for stories/collections
    Route::post('stories/bulk-delete', [StoryController::class, 'bulkDestroy'])->name('stories.bulk_destroy');

    // Story CRUD
    // 🚫 Shabd List (resource se PEHLE — warna 'word-filter' ko {story} samjha jaata)
    Route::get('stories/word-filter', [\App\Http\Controllers\Admin\WordFilterController::class, 'index'])->name('stories.words');
    Route::post('stories/word-filter', [\App\Http\Controllers\Admin\WordFilterController::class, 'save'])->name('stories.words.save');
    Route::post('stories/word-filter/defaults', [\App\Http\Controllers\Admin\WordFilterController::class, 'importDefaults'])->name('stories.words.defaults');
    Route::post('stories/word-filter/promote',[\App\Http\Controllers\Admin\WordFilterController::class, 'promote'])->name('stories.words.promote');
    Route::post('stories/word-filter/test', [\App\Http\Controllers\Admin\WordFilterController::class, 'test'])->name('stories.words.test');

    Route::resource('stories', StoryController::class);
    // 🚫 Pehle se saved kahani ke ashleel shabd badlo (list + AI)
    Route::post('stories/{story}/clean-words', [StoryController::class, 'cleanWords'])->name('stories.clean_words');

    // Cover image khud se upload karo (9:16)
    Route::post('stories/{story}/cover/upload', [StoryController::class, 'uploadCover'])->name('stories.cover.upload');
    // Cloudflare Workers AI (+ Pollinations fallback) se 9:16 cover image
    Route::post('stories/{story}/cover/generate', [StoryController::class, 'coverGenerate'])->name('stories.cover.generate');
    // Story cover image hatao
    Route::delete('stories/{story}/cover', [StoryController::class, 'removeCover'])->name('stories.cover.remove');
    // Pixabay se free cover photo (AI cover ka alternative)
    Route::post('stories/{story}/cover/search', [StoryController::class, 'coverSearch'])->name('stories.cover.search');
    Route::post('stories/{story}/cover/pick', [StoryController::class, 'coverPick'])->name('stories.cover.pick');

    // Per-story/collection reel audio mode (voice / voice_music / music)
    Route::put('stories/{story}/audio-mode', [StoryController::class, 'audioMode'])->name('stories.audiomode');
    // Per-story/collection auto-post target platforms
    Route::put('stories/{story}/platforms', [StoryController::class, 'platforms'])->name('stories.platforms');

    // Parts — kahani ke andar nested
    Route::get('stories/{story}/parts/create', [PartController::class, 'create'])->name('parts.create');
    Route::post('stories/{story}/parts', [PartController::class, 'store'])->name('parts.store');
    Route::get('parts/{part}/edit', [PartController::class, 'edit'])->name('parts.edit');
    Route::put('parts/{part}', [PartController::class, 'update'])->name('parts.update');
    Route::delete('parts/{part}', [PartController::class, 'destroy'])->name('parts.destroy');

    // Text cards — part ke text se images banao
    Route::get('parts/{part}/cards', [CardController::class, 'editor'])->name('parts.cards');
    Route::post('parts/{part}/cards', [CardController::class, 'store'])->name('parts.cards.store');
    Route::delete('parts/{part}/cards', [CardController::class, 'clear'])->name('parts.cards.clear');
    Route::post('cards/bulk-delete', [CardController::class, 'bulkDestroy'])->name('cards.bulk_destroy');
    Route::post('cards/{card}/reel', [CardController::class, 'reel'])->name('cards.reel');
    Route::post('cards/{card}/cover/generate', [CardController::class, 'coverGenerate'])->name('cards.cover.generate');
    Route::post('cards/{card}/cover/upload', [CardController::class, 'coverUpload'])->name('cards.cover.upload');
    Route::delete('cards/{card}/cover', [CardController::class, 'coverRemove'])->name('cards.cover.remove');
    Route::get('cards/{card}/share-caption', [CardController::class, 'shareCaption'])->name('cards.share_caption');
    Route::delete('cards/{card}', [CardController::class, 'destroy'])->name('cards.destroy');

    // User management — sirf admin
    Route::middleware('role:admin')->group(function () {
        Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{user}/login-as', [UserManagementController::class, 'loginAs'])->name('users.loginAs');

        // Nayi files upload ke baad config/route/view cache saaf karo
        Route::post('cache/clear', [SettingsController::class, 'clearCache'])->name('cache.clear');

        // 🎞️ Admin Video Vault — sirf admin ke liye private Reels download + caption/hashtag copy + AI Explainer Builder
        Route::get('custom-reels', [CustomReelController::class, 'index'])->name('custom_reels.index');
        Route::post('custom-reels', [CustomReelController::class, 'store'])->name('custom_reels.store');
        Route::post('custom-reels/generate', [CustomReelController::class, 'generate'])->name('custom_reels.generate');
        Route::post('custom-reels/voice', [CustomReelController::class, 'voice'])->name('custom_reels.voice');
        Route::post('custom-reels/build', [CustomReelController::class, 'build'])->name('custom_reels.build');
        Route::put('custom-reels/{card}', [CustomReelController::class, 'update'])->whereNumber('card')->name('custom_reels.update');
        Route::get('custom-reels/{card}/download', [CustomReelController::class, 'downloadVideo'])->whereNumber('card')->name('custom_reels.download_video');
        Route::get('custom-reels/{card}/cover', [CustomReelController::class, 'downloadCover'])->whereNumber('card')->name('custom_reels.download_cover');
        Route::delete('custom-reels/{card}', [CustomReelController::class, 'destroy'])->whereNumber('card')->name('custom_reels.destroy');
    });

    // Impersonation ke dauraan hi chalega — isliye role:admin ke bahar
    Route::post('return-to-admin', [UserManagementController::class, 'returnToAdmin'])->name('users.returnToAdmin');
});

// Instagram Meta Webhook for Comment Auto-Reply (Public verification + listener)
Route::get('webhook/instagram', [\App\Http\Controllers\Admin\InstagramWebhookController::class, 'verify'])->name('instagram.webhook.verify');
Route::post('webhook/instagram', [\App\Http\Controllers\Admin\InstagramWebhookController::class, 'handle'])->name('instagram.webhook.handle');
