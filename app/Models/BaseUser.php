<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Passport\Passport;

abstract class BaseUser extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /** @var string */
    protected $table = 'users';

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'server_id',
        'role',
        'interface_mode',
        'price_reliability_score',
        'price_reliability_samples',
        'price_reliability_updated_at',
    ];

    /** @var array<int, string> */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        'price_reliability_score',
        'price_reliability_samples',
        'price_reliability_updated_at',
    ];

    /** @var array<int, string> */
    protected $appends = [
        'profile_photo_url',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'price_contributions_count' => 'integer',
            'price_reliability_score' => 'integer',
            'price_reliability_samples' => 'integer',
            'price_reliability_updated_at' => 'datetime',
        ];
    }

    /**
     * Keep relationship keys stable for both User and OAuthUser.
     */
    public function getForeignKey(): string
    {
        return 'user_id';
    }

    public function favoriteItems(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'user_favorites')
            ->withTimestamps();
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(UserFavorite::class);
    }

    public function isFavorite(Item $item): bool
    {
        return $this->favoriteItems()->where('items.id', $item->id)->exists();
    }

    public function toggleFavorite(Item $item): bool
    {
        if ($this->isFavorite($item)) {
            $this->favoriteItems()->detach($item->id);

            return false;
        }

        $this->favoriteItems()->attach($item->id);

        return true;
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function priceReports(): HasMany
    {
        return $this->hasMany(PriceReport::class, 'reported_by');
    }

    public function submittedPrices(): HasMany
    {
        return $this->hasMany(PriceHistory::class, 'created_by');
    }

    public function personalItemPrices(): HasMany
    {
        return $this->hasMany(PersonalItemPrice::class);
    }

    public function itemPricePreferences(): HasMany
    {
        return $this->hasMany(UserItemPricePreference::class);
    }

    public function apiLogs(): HasMany
    {
        return $this->hasMany(ApiLog::class);
    }

    /**
     * OAuth applications registered by this account.
     */
    public function oauthApps(): MorphMany
    {
        return $this->morphMany(Passport::clientModel(), 'owner');
    }

    public function reviewedReports(): HasMany
    {
        return $this->hasMany(PriceReport::class, 'reviewed_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isModerator(): bool
    {
        return in_array($this->role, ['moderator', 'admin']);
    }

    public function canModerate(): bool
    {
        return $this->isModerator();
    }
}
