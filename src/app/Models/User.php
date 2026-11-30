<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Casts\SafeEncrypted;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'avatar_url',
        'name',
        'email',
        'password',
        'role',
        'no_telepon',
        'privacy_consent_at',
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
            'privacy_consent_at' => 'datetime',
            'password' => 'hashed',
            'no_telepon' => SafeEncrypted::class,
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $user): void {
            $nameChanged = $user->wasChanged('name') && filled($user->name);
            $avatarChanged = $user->wasChanged('avatar_url');

            if (!$nameChanged && !$avatarChanged) {
                return;
            }

            Model::withoutEvents(function () use ($user, $nameChanged, $avatarChanged): void {
                if ($nameChanged && $user->customer()->exists()) {
                    $user->customer()->update(['nama_lengkap' => $user->name]);
                }

                if ($user->teknisi()->exists()) {
                    $teknisiUpdates = [];
                    if ($nameChanged) {
                        $teknisiUpdates['nama_lengkap'] = $user->name;
                    }
                    if ($avatarChanged && (empty($user->avatar_url) || str_starts_with((string) $user->avatar_url, 'data:image/'))) {
                        $teknisiUpdates['foto'] = $user->avatar_url;
                    }
                    if (!empty($teknisiUpdates)) {
                        $user->teknisi()->update($teknisiUpdates);
                    }
                }
            });
        });
    }

    public function getAvatarDisplayUrlAttribute(): ?string
    {
        if (!empty($this->avatar_url)) {
            if (
                str_starts_with($this->avatar_url, 'data:image/')
                || str_starts_with($this->avatar_url, 'http://')
                || str_starts_with($this->avatar_url, 'https://')
            ) {
                return $this->avatar_url;
            }

            if (str_starts_with($this->avatar_url, 'images/')) {
                return asset($this->avatar_url);
            }

            return asset('storage/' . ltrim($this->avatar_url, '/'));
        }

        if ($this->isTeknisi() && $this->teknisi && !empty($this->teknisi->foto)) {
            return $this->teknisi->foto_url;
        }

        return null;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if ($this->avatar_display_url) {
            return $this->avatar_display_url;
        }

        $hash = md5(strtolower(trim($this->email)));

        return 'https://www.gravatar.com/avatar/' . $hash . '?d=mp&r=g&s=250';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function teknisi(): HasOne
    {
        return $this->hasOne(Teknisi::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->hasRole('super_admin') || $this->hasRole('admin');
    }

    public function isTeknisi(): bool
    {
        return $this->role === 'teknisi' || $this->hasRole('teknisi');
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer' || $this->hasRole('customer');
    }
}
