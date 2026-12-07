<?php

namespace App\Support;

/**
 * 📈 Growth Tips Video — Facebook / Instagram ki wo settings jinse views / followers badhte hain,
 * phone ki screen par step-by-step animation ke saath (Hindi / Gujarati).
 *
 * Har tip ke STEPS (kaunsi screen, kya search karna, kaunsa button) yahin pehle se tay hain — AI sirf
 * bolne aur screen par likhne ke shabd banata hai, raasta khud nahi gadhta (galat raasta = bharosa khatam).
 * Raasta "Settings me search karo" wala rakha hai, taaki Meta menu badle to bhi tip kaam kare.
 *
 * Screen ke prakaar (resources/views/admin/growth/_engine.blade.php me inka chitra):
 *   profile  — apni profile; target: menu (☰) | plus (＋ nayi reel) | dashboard (Professional dashboard) | more (•••, Facebook)
 *   search   — settings ka search: query type hota hai, ek result par tap
 *   toggle   — list; target wali line ka switch ON hota hai
 *   choice   — vikalp (radio); target chuna jaata hai, phir button
 *   status   — har line par hara ✓ (Account status jaisi jaanch)
 *   list     — saadi list; target wali line par tap
 *   insights — din ke ghante ka bar chart; sabse ooncha bar chamakta hai
 *
 * Naya tip: yahan ek entry. Naya screen prakaar: engine me function + upar ki list.
 */
class GrowthTips
{
    /** stories.type */
    public const TYPE = 'growth_tips';

    /** AskedQuestion topic — kaunsa tip kis bhasha me ban chuka (Auto agla naya chune). */
    public const TOPIC = 'growth: tips';

    public const LANGUAGES = ['hindi' => 'हिंदी', 'gujarati' => 'ગુજરાતી'];

    /** Collection ka naam (bhasha ke hisaab se alag). */
    public static function title(string $language): string
    {
        return '📈 Growth Tips — ' . ($language === 'gujarati' ? 'Gujarati' : 'Hindi');
    }

    /** Video ke ant ki line — Follow + Share (comment / share badhte hain). */
    public const CTA = [
        'hindi'    => ['lines' => ['ऐसी और काम की settings के लिए', '*Follow* करो'], 'share' => 'दोस्त को Share करो',
            'say' => 'ऐसी और काम की settings के लिए Follow करो, और ये वीडियो अपने दोस्त को भेजो।'],
        'gujarati' => ['lines' => ['આવી બીજી કામની settings માટે', '*Follow* કરો'], 'share' => 'મિત્રને Share કરો',
            'say' => 'આવી બીજી કામની settings માટે Follow કરો, અને આ વીડિયો તમારા મિત્રને મોકલો.'],
    ];

    public const HASHTAGS = '#instagramtips #reelstips #socialmediatips #instagramgrowth #facebooktips';

    /**
     * Tip ki list. `facts` + har step ka `what` AI ke liye (Hinglish) — video me seedhe nahi dikhte.
     * hook: blur (dhundhla vs HD photo) | graph (views ka seedha → upar jaata graph)
     */
    public const TIPS = [
        'ig_hq' => [
            'platform' => 'ig', 'label' => 'Instagram: Upload at highest quality (HD reel)', 'hook' => 'blur', 'badge' => 'HD ✓',
            'facts' => 'Instagram data bachane ke liye reel ko compress karke dhundhla upload karta hai. "Upload at highest quality" ON karne se har reel HD me jaati hai. Saaf video log poora dekhte hain, isse watch time aur views badhte hain.',
            'steps' => [
                ['what' => 'Profile kholo, upar daayein 3 line (menu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'menu']],
                ['what' => 'Search me likho: highest quality', 'screen' => ['kind' => 'search', 'title' => 'Settings and activity', 'query' => 'highest quality', 'result' => 'Data usage and media quality', 'sub' => 'Upload at highest quality']],
                ['what' => '"Upload at highest quality" ka button ON karo', 'screen' => ['kind' => 'toggle', 'title' => 'Data usage and media quality', 'section' => 'Uploads', 'target' => 1, 'rows' => [
                    ['label' => 'Data saver', 'desc' => 'Use less cellular data for videos.'],
                    ['label' => 'Upload at highest quality', 'desc' => 'Always upload the highest quality media, even if uploading takes longer.'],
                ]]],
            ],
        ],
        'ig_professional' => [
            'platform' => 'ig', 'label' => 'Instagram: Professional (Creator) account', 'hook' => 'graph', 'badge' => 'Creator ✓',
            'facts' => 'Personal account par Insights (kaun dekh raha hai, kab online hai), Trial reels, contact button jaise tools nahi milte. Professional (Creator) account free hai, followers ya posts kuch nahi badalta, aur growth ke saare tools khul jaate hain.',
            'steps' => [
                ['what' => 'Profile kholo, upar 3 line (menu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'menu']],
                ['what' => 'Search me likho: professional, result "Account type and tools" par tap', 'screen' => ['kind' => 'search', 'title' => 'Settings and activity', 'query' => 'professional', 'result' => 'Account type and tools', 'sub' => 'Switch to professional account']],
                ['what' => '"Creator" chuno aur Next dabao', 'screen' => ['kind' => 'choice', 'title' => 'Switch to professional account', 'note' => 'Which best describes you?', 'options' => ['Creator', 'Business'], 'target' => 0, 'button' => 'Next']],
            ],
        ],
        'ig_remix' => [
            'platform' => 'ig', 'label' => 'Instagram: Reels remix ON (zyada share)', 'hook' => 'graph', 'badge' => 'Remix ✓',
            'facts' => 'Remix ON ho to doosre log aapki reel ke saath apni reel bana sakte hain — har remix me aapka naam aur reel dikhti hai, yaani muft me naye logon tak pahunch.',
            'steps' => [
                ['what' => 'Profile kholo, upar 3 line (menu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'menu']],
                ['what' => 'Search me likho: remix', 'screen' => ['kind' => 'search', 'title' => 'Settings and activity', 'query' => 'remix', 'result' => 'Sharing and reuse', 'sub' => 'Allow remixing']],
                ['what' => '"Allow remixing" (reels) ON karo', 'screen' => ['kind' => 'toggle', 'title' => 'Sharing and reuse', 'section' => 'Reels', 'target' => 1, 'rows' => [
                    ['label' => 'Allow sharing to Story', 'desc' => 'Others can share your reels to their stories.', 'on' => true],
                    ['label' => 'Allow remixing', 'desc' => 'Let people remix your reels and use your audio.'],
                ]]],
            ],
        ],
        'ig_status' => [
            'platform' => 'ig', 'label' => 'Instagram: Account status (recommend ho rahi hai?)', 'hook' => 'graph', 'badge' => 'Eligible ✓',
            'facts' => 'Account status me dikhta hai ki aapki post naye logon (non-followers) ko recommend ho sakti hai ya nahi. Wahan koi laal nishaan ho to reach ruk jaati hai — use theek karne se views wapas aate hain. Har hafte ek baar zaroor dekho.',
            'steps' => [
                ['what' => 'Profile kholo, upar 3 line (menu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'menu']],
                ['what' => 'Search me likho: account status', 'screen' => ['kind' => 'search', 'title' => 'Settings and activity', 'query' => 'account status', 'result' => 'Account status', 'sub' => 'Check what can be recommended']],
                ['what' => 'Har line par hara tick hona chahiye, khaas kar "recommend" wali', 'screen' => ['kind' => 'status', 'title' => 'Account status', 'target' => 1, 'rows' => [
                    'Removed content', 'What can\'t be recommended', 'Features you can\'t use', 'Monetisation status',
                ]]],
            ],
        ],
        'ig_captions' => [
            'platform' => 'ig', 'label' => 'Instagram: Auto captions ON', 'hook' => 'graph', 'badge' => 'CC ✓',
            'facts' => 'Bahut log reel bina awaaz ke dekhte hain (office, bus, raat). Captions ON ho to wo bhi poori baat samajh lete hain aur aage scroll nahi karte — watch time badhta hai.',
            'steps' => [
                ['what' => 'Profile kholo, upar 3 line (menu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'menu']],
                ['what' => 'Search me likho: captions', 'screen' => ['kind' => 'search', 'title' => 'Settings and activity', 'query' => 'captions', 'result' => 'Accessibility', 'sub' => 'Captions']],
                ['what' => '"Captions" ON karo', 'screen' => ['kind' => 'toggle', 'title' => 'Accessibility', 'section' => 'Captions', 'target' => 0, 'rows' => [
                    ['label' => 'Captions', 'desc' => 'Show auto-generated captions on videos.'],
                    ['label' => 'Reduce motion', 'desc' => 'Limit animations and effects.'],
                ]]],
            ],
        ],
        'ig_crosspost' => [
            'platform' => 'ig', 'label' => 'Instagram reel apne-aap Facebook par bhi', 'hook' => 'graph', 'badge' => 'FB ✓',
            'facts' => 'Ek hi reel Instagram ke saath Facebook par bhi apne-aap chali jaaye to bina mehnat do jagah views milte hain. Accounts Center me "Sharing across profiles" se ye ON hota hai.',
            'steps' => [
                ['what' => 'Profile kholo, upar 3 line (menu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'menu']],
                ['what' => 'Search me likho: sharing, result "Sharing across profiles"', 'screen' => ['kind' => 'search', 'title' => 'Settings and activity', 'query' => 'sharing', 'result' => 'Sharing across profiles', 'sub' => 'Accounts Center']],
                ['what' => '"Your reels" (Facebook par share) ON karo', 'screen' => ['kind' => 'toggle', 'title' => 'Sharing across profiles', 'section' => 'Automatically share to Facebook', 'target' => 1, 'rows' => [
                    ['label' => 'Your stories', 'desc' => 'Share your stories to Facebook.'],
                    ['label' => 'Your reels', 'desc' => 'Share your reels to Facebook.'],
                ]]],
            ],
        ],
        'ig_besttime' => [
            'platform' => 'ig', 'label' => 'Instagram Insights: post karne ka sahi time', 'hook' => 'graph', 'badge' => 'Best time ✓',
            'facts' => 'Insights me dikhta hai ki aapke followers din ke kis ghante sabse zyada online hote hain. Usi time post karne par pehle ghante me zyada log dekhte hain aur Instagram reel ko aage dikhata hai. (Professional account chahiye.)',
            'steps' => [
                ['what' => 'Profile par "Professional dashboard" kholo', 'screen' => ['kind' => 'profile', 'target' => 'dashboard']],
                ['what' => 'Insights me "Total followers" par tap', 'screen' => ['kind' => 'list', 'title' => 'Professional dashboard', 'section' => 'Insights', 'target' => 2, 'rows' => [
                    'Accounts reached', 'Accounts engaged', 'Total followers', 'Content you shared',
                ]]],
                ['what' => '"Most active times" me sabse ooncha bar dekho — wahi post ka time', 'screen' => ['kind' => 'insights', 'title' => 'Most active times', 'target' => 6, 'label' => '8 PM', 'bars' => [22, 18, 30, 41, 55, 72, 96, 64]]],
            ],
        ],
        'ig_trial' => [
            'platform' => 'ig', 'label' => 'Instagram: Trial reels (pehle naye logon ko)', 'hook' => 'graph', 'badge' => 'Trial ✓',
            'facts' => 'Trial reel pehle sirf naye logon (non-followers) ko dikhti hai. Achhi chale to Instagram use followers ko bhi dikha deta hai; na chale to followers ki feed kharab nahi hoti. Reel share karte waqt "Trial" ka switch hota hai. (Professional account chahiye.)',
            'steps' => [
                ['what' => 'Nayi reel banao aur share wali screen par jao', 'screen' => ['kind' => 'profile', 'target' => 'plus']],
                ['what' => 'Share se pehle "Trial" ka switch ON karo', 'screen' => ['kind' => 'toggle', 'title' => 'New reel', 'section' => 'Audience', 'target' => 1, 'rows' => [
                    ['label' => 'Also share to Facebook', 'desc' => 'Your reel will be shared to Facebook.', 'on' => true],
                    ['label' => 'Trial', 'desc' => 'Share to non-followers first. You can share to followers later.'],
                ]]],
            ],
        ],
        'fb_professional' => [
            'platform' => 'fb', 'label' => 'Facebook: Professional mode ON', 'hook' => 'graph', 'badge' => 'Pro ✓',
            'facts' => 'Facebook profile par Professional mode ON karne se followers, Insights, Stars aur kamaai ke tools milte hain, aur reels naye logon ko recommend hoti hain. Profile, dost aur purani posts waise hi rehte hain.',
            'steps' => [
                ['what' => 'Apni Facebook profile par ••• (teen bindu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'more']],
                ['what' => '"Turn on professional mode" chuno aur Turn on dabao', 'screen' => ['kind' => 'choice', 'title' => 'Profile settings', 'note' => 'Grow your audience', 'options' => ['Turn on professional mode', 'Edit profile'], 'target' => 0, 'button' => 'Turn on']],
            ],
        ],
        'fb_followers' => [
            'platform' => 'fb', 'label' => 'Facebook: koi bhi follow kar sake (Public)', 'hook' => 'graph', 'badge' => 'Public ✓',
            'facts' => 'Agar "Who can follow me" me sirf Friends hai to anjaan log aapko follow hi nahi kar sakte. Public karne se reel dekhne wala koi bhi Follow daba sakta hai — followers tezi se badhte hain.',
            'steps' => [
                ['what' => 'Profile par ••• (teen bindu) par tap', 'screen' => ['kind' => 'profile', 'target' => 'more']],
                ['what' => 'Settings ke search me likho: followers', 'screen' => ['kind' => 'search', 'title' => 'Settings & privacy', 'query' => 'followers', 'result' => 'Followers and public content', 'sub' => 'Who can follow me']],
                ['what' => '"Who can follow me" me Public chuno', 'screen' => ['kind' => 'choice', 'title' => 'Who can follow me', 'note' => 'Followers see your public posts in their feed.', 'options' => ['Public', 'Friends'], 'target' => 0, 'button' => 'Save']],
            ],
        ],
    ];

    /** Admin dropdown ke liye: key => label. */
    public static function labels(): array
    {
        return array_map(fn ($t) => $t['label'], self::TIPS);
    }

    /** Ban chuka tip pehchaanne ki line (AskedQuestion). */
    public static function doneKey(string $key, string $language): string
    {
        return "tip:{$key}|{$language}";
    }

    /**
     * Auto: is bhasha me jo tip abhi tak nahi bana, wo pehle (sab ban gaye to sabse purana phir se).
     *
     * @param  list<string>  $made  AskedQuestion::recentFor() ki list (naye pehle)
     * @return list<string> tip keys
     */
    public static function nextKeys(string $language, int $count, array $made): array
    {
        $keys = array_keys(self::TIPS);
        $fresh = array_values(array_filter($keys, fn ($k) => ! in_array(self::doneKey($k, $language), $made, true)));
        // Sab ban chuke: jo sabse pehle bana tha wo pehle (made me sabse neeche)
        $old = array_values(array_filter(array_reverse($made), fn ($m) => str_starts_with($m, 'tip:') && str_ends_with($m, "|{$language}")));
        $old = array_map(fn ($m) => substr($m, 4, strpos($m, '|') - 4), $old);
        $order = array_values(array_unique(array_merge($fresh, array_intersect($old, $keys), $keys)));

        return array_slice($order, 0, max(1, min($count, count($order))));
    }
}
