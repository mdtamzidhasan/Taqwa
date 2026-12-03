<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'member_code',
        'name',
        'phone',
        'email',
        'password',
        'status',
        'preferred_locale',
        'must_change_password',
        'approved_at',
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
            'status' => UserStatus::class,
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function memberProfile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function memberApplications(): HasMany
    {
        return $this->hasMany(MemberApplication::class, 'created_user_id');
    }

    /**
     * Only approved, active accounts may authenticate.
     */
    public function isEligibleToLogin(): bool
    {
        return $this->status === UserStatus::Active && $this->approved_at !== null;
    }

    /**
     * Route name to land on after login, decided by permission rather than role name.
     */
    public function defaultDashboardRouteName(): string
    {
        return $this->can('dashboard.view') ? 'admin.dashboard' : 'dashboard';
    }

    /**
     * Self-service password reset is only offered to members with an email
     * address. Phone-only members must go through the admin-assisted reset
     * process instead (no SMS gateway is configured yet).
     */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->email) {
            $this->notify(new ResetPasswordNotification($token));
        }
    }
}
