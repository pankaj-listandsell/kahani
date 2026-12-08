<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'menus',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'menus' => 'array',
        ];
    }

    /**
     * Kya ye user admin hai (poora access, user management).
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Kya ye user ye menu dekh/khol sakta hai. Admin aur menus=null (purane users) → sab.
     */
    public function canSeeMenu(string $key): bool
    {
        if ($this->isAdmin() || $this->menus === null) {
            return true;
        }

        return in_array($key, $this->menus, true);
    }

    /**
     * Is user ki apni settings (Instagram token, caption, auto-post, music, etc.).
     */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    /**
     * Is user ki apni stories.
     */
    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }
}
