<?php

namespace App\Http\Controllers\Admin;

use App\Models\PartCard;

/**
 * 🧘 Pandit Video Studio — Vault wala hi AI Explainer (YouTube link → Vector Pandit / Deity video),
 * par alag menu: admin jis user ko 'pandit_studio' menu de, wo bhi bana sake.
 * Videos apne type (pandit_studio) me — har user ko apni, admin ko sabki. Admin Video Vault alag hi rehta hai.
 */
class PanditStudioController extends CustomReelController
{
    public const TYPE = 'pandit_studio';

    protected const STORY_TITLE = 'Pandit Video Studio';

    protected const ROUTES = 'admin.pandit_studio';

    protected function scopeOwner($query)
    {
        $user = auth()->user();

        return $user?->isAdmin() ? $query : $query->where('user_id', $user?->id);
    }

    protected function ensureVaultCard(PartCard $card): void
    {
        parent::ensureVaultCard($card);
        $user = auth()->user();
        abort_unless($user?->isAdmin() || (int) $card->part->story->user_id === (int) $user?->id, 403);
    }
}
