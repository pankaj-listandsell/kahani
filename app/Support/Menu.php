<?php

namespace App\Support;

use App\Models\User;

/**
 * Sidebar menu ki ek hi list — sidebar, user form aur 'menu' middleware teeno yahin se chalte hain.
 *
 * 'restrict' => true  : admin har user ke liye ise on/off kar sakta hai.
 * 'restrict' => false : sabko hamesha dikhta hai (Dashboard, Settings, platforms).
 * 'guard'             : in route names par bhi access check hoga (URL seedha type karne par 403).
 */
class Menu
{
    public static function all(): array
    {
        return [
            'dashboard'   => ['route' => 'admin.dashboard',       'active' => 'admin.dashboard',     'icon' => '🏠', 'label' => 'Dashboard',              'restrict' => false],
            'analytics'   => ['route' => 'admin.analytics.index', 'active' => 'admin.analytics.*',   'icon' => '📊', 'label' => 'Analytics',              'restrict' => false],
            'calendar'    => ['route' => 'admin.calendar.index',  'active' => 'admin.calendar.*',    'icon' => '🗓️', 'label' => 'Content Calendar',       'restrict' => false],
            // Stories: sirf list/create/import block — story ke andar wale pages (show/edit/parts/cards)
            // Salah, Rashifal jaise modules bhi use karte hain, isliye unhe nahi roka.
            'stories'     => ['route' => 'admin.stories.index',   'active' => 'admin.stories.*',     'icon' => '📚', 'label' => 'Stories',                'restrict' => true,
                              'guard' => ['admin.stories.index', 'admin.stories.create', 'admin.stories.store', 'admin.stories.generate', 'admin.stories.import', 'admin.stories.words*']],
            'quiz'        => ['route' => 'admin.quiz.index',      'active' => 'admin.quiz.*',        'icon' => '👮', 'label' => 'Constable Special 2026', 'restrict' => true],
            'growth'      => ['route' => 'admin.growth.index',    'active' => 'admin.growth.*',      'icon' => '📈', 'label' => 'Growth Tips Video',      'restrict' => true],
            'salah'       => ['route' => 'admin.salah.index',     'active' => 'admin.salah.*',       'icon' => '💬', 'label' => 'Salah (Q&A)',            'restrict' => true],
            'romance'     => ['route' => 'admin.romance.index',   'active' => 'admin.romance.*',     'icon' => '🔞', 'label' => 'Adult Kahani (1 Card)',  'restrict' => true],
            'rashifal'    => ['route' => 'admin.rashifal.index',  'active' => 'admin.rashifal.*',    'icon' => '🔯', 'label' => 'Rashifal',               'restrict' => true,
                              // Sub-menu: dono ek hi 'rashifal' permission par (guard admin.rashifal.* dono ko cover karta hai)
                              'children' => [
                                  ['route' => 'admin.rashifal.index',      'active' => 'admin.rashifal.*',      'except' => 'admin.rashifal.long.*', 'icon' => '♈', 'label' => 'Rashifal'],
                                  ['route' => 'admin.rashifal.long.index', 'active' => 'admin.rashifal.long.*', 'icon' => '🎬', 'label' => 'Long Rashifal'],
                              ]],
            'rashifal_post' => ['route' => 'admin.rashifal_post.index', 'active' => 'admin.rashifal_post.*', 'icon' => '📸', 'label' => 'Rashifal Post (Carousel)', 'restrict' => true],
            'dharmik'     => ['route' => 'admin.dharmik.index',   'active' => 'admin.dharmik.*',     'icon' => '🙏', 'label' => 'Dharmik Card',           'restrict' => true],
            'panchang'    => ['route' => 'admin.panchang.index',  'active' => 'admin.panchang.*',    'icon' => '📅', 'label' => 'Aaj nu Panchang',        'restrict' => true],
            'nuskha'      => ['route' => 'admin.nuskha.index',    'active' => 'admin.nuskha.*',      'icon' => '🌿', 'label' => 'Nuskhe & Recipe',        'restrict' => true],
            'janm_mahina' => ['route' => 'admin.janm_mahina.index', 'active' => 'admin.janm_mahina.*', 'icon' => '🎂', 'label' => 'Janm Mahina Swabhav',  'restrict' => true],
            'varshphal'   => ['route' => 'admin.varshphal.index', 'active' => 'admin.varshphal.*',   'icon' => '🔮', 'label' => 'Varshphal 2027',         'restrict' => true],
            'rashi_yog'   => ['route' => 'admin.rashi_yog.index', 'active' => 'admin.rashi_yog.*',   'icon' => '🪐', 'label' => 'Rashi Yog Video 2027',   'restrict' => true],
            'khaas_din'   => ['route' => 'admin.khaas_din.index', 'active' => 'admin.khaas_din.*',   'icon' => '📅', 'label' => 'Khaas Din Video',        'restrict' => true],
            'toon'        => ['route' => 'admin.toon.index',      'active' => 'admin.toon.*',        'icon' => '🎬', 'label' => 'Animated Katha',         'restrict' => true],
            'vastu'       => ['route' => 'admin.vastu.index',   'active' => 'admin.vastu.*',     'icon' => '🏠', 'label' => 'Vastu Video',            'restrict' => true],
            'pandit_studio' => ['route' => 'admin.pandit_studio.index', 'active' => 'admin.pandit_studio.*', 'icon' => '🧘', 'label' => 'Pandit Video Studio', 'restrict' => true],
            'carousels'   => ['route' => 'admin.carousels.index', 'active' => 'admin.carousels.*',   'icon' => '🎠', 'label' => 'Dharma Carousels',       'restrict' => true],
            'instagram'   => ['route' => 'admin.instagram.index', 'active' => 'admin.instagram.*',   'icon' => '📸', 'label' => 'Instagram',              'restrict' => false],
            'youtube'     => ['route' => 'admin.youtube.index',   'active' => 'admin.youtube.*',     'icon' => '▶️', 'label' => 'YouTube',                'restrict' => false],
            'facebook'    => ['route' => 'admin.facebook.index',  'active' => 'admin.facebook.*',    'icon' => '📘', 'label' => 'Facebook',               'restrict' => false],
            'ai_usage'    => ['route' => 'admin.ai_usage.index',  'active' => 'admin.ai_usage.*',    'icon' => '🤖', 'label' => 'AI Quota',               'restrict' => false],
            'settings'    => ['route' => 'admin.settings.index',  'active' => 'admin.settings.*',    'icon' => '⚙️', 'label' => 'Settings',               'restrict' => false],
        ];
    }

    /** Wo menus jinhe admin user-wise on/off kar sakta hai. */
    public static function restrictable(): array
    {
        return array_filter(self::all(), fn ($m) => $m['restrict']);
    }

    public static function restrictableKeys(): array
    {
        return array_keys(self::restrictable());
    }

    /** Is user ke sidebar me dikhne wale menus. */
    public static function forUser(?User $user): array
    {
        $items = array_filter(self::all(), fn ($m, $key) => ! $m['restrict'] || ($user && $user->canSeeMenu($key)), ARRAY_FILTER_USE_BOTH);

        if ($user?->isAdmin()) {
            $items['custom_reels'] = ['route' => 'admin.custom_reels.index', 'active' => 'admin.custom_reels.*', 'icon' => '🎞️', 'label' => 'Admin Video Vault', 'restrict' => false];
            // Users menu: Analytics ke theek neeche.
            $users = ['route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => '👥', 'label' => 'Users', 'restrict' => false];
            $pos   = array_search('analytics', array_keys($items), true);
            $items = $pos === false
                ? $items + ['users' => $users]
                : array_slice($items, 0, $pos + 1, true) + ['users' => $users] + array_slice($items, $pos + 1, null, true);
        }

        return $items;
    }

    /** Kis route name ke liye kaunsa menu chahiye (null = koi restriction nahi). */
    public static function keyForRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        foreach (self::restrictable() as $key => $m) {
            foreach ($m['guard'] ?? [$m['active']] as $pattern) {
                if (\Illuminate\Support\Str::is($pattern, $routeName)) {
                    return $key;
                }
            }
        }

        return null;
    }
}
