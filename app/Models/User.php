<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'plan', 'subscribed_until'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Computed flags exposed to the frontend. */
    protected $appends = ['is_super_admin', 'is_subscribed'];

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
            'is_active' => 'boolean',
            'subscribed_until' => 'datetime',
        ];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function broadcasts(): HasMany
    {
        return $this->hasMany(Broadcast::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function getIsSuperAdminAttribute(): bool
    {
        return $this->isSuperAdmin();
    }

    public function isSubscribed(): bool
    {
        return $this->subscribed_until !== null && $this->subscribed_until->isFuture();
    }

    public function getIsSubscribedAttribute(): bool
    {
        return $this->isSubscribed();
    }

    /**
     * Why this user may NOT use the messaging service, or null if allowed.
     * Super admins are always allowed; subscription is only enforced when the
     * global subscription mode is on.
     */
    public function accessDenialReason(): ?string
    {
        if (! $this->is_active) {
            return 'Akun dinonaktifkan. Hubungi admin.';
        }

        if ($this->isSuperAdmin()) {
            return null;
        }

        if (Setting::subscriptionEnabled() && ! $this->isSubscribed()) {
            return 'Langganan tidak aktif. Aktifkan langganan untuk mengirim pesan.';
        }

        return null;
    }

    public function canUseService(): bool
    {
        return $this->accessDenialReason() === null;
    }
}
