<?php

namespace App\Models;

use App\Enums\DonationStatus;
use App\Enums\MemberType;
use App\Enums\UserStatus;
use App\Notifications\ResetPasswordNotification;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $attributes = ['member_type' => MemberType::General->value];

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
        'contribution_starts_on',
        'member_type',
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

    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty(['password', 'status'])) {
                $user->remember_token = Str::random(60);
            }
        });
        static::updated(function (User $user) {
            if ($user->wasChanged(['password', 'status']) && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'member_type' => MemberType::class,
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'contribution_starts_on' => 'immutable_date',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function memberProfile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    public function isMonthlyDonor(): bool
    {
        return $this->member_type === MemberType::Monthly;
    }

    /**
     * First month a monthly donor pays for: the month an administrator chose, or
     * else the month they joined.
     */
    public function contributionStartMonth(): CarbonImmutable
    {
        return $this->contribution_starts_on?->startOfMonth()
            ?? self::defaultContributionStart($this->approved_at ?? $this->created_at);
    }

    /** The month of joining, but never before contributions opened (launch config). */
    public static function defaultContributionStart(?CarbonInterface $joinedAt): CarbonImmutable
    {
        $launch = CarbonImmutable::parse(config('launch.contributions_start_at'))->startOfMonth();
        $joined = $joinedAt?->toImmutable()->startOfMonth();

        return $joined?->greaterThan($launch) ? $joined : $launch;
    }

    /**
     * Months (as 'Y-m' => Carbon) that have a paid donation. Donations made
     * before month selection existed fall back to the paid_at date.
     */
    public function paidDonationMonths(): array
    {
        return $this->donations()
            ->whereNull('program_id')
            ->where('status', DonationStatus::Paid)
            ->get(['donation_month', 'donation_year', 'paid_at'])
            ->map(fn ($d) => $d->donation_month && $d->donation_year
                ? sprintf('%04d-%02d', $d->donation_year, $d->donation_month)
                : $d->paid_at?->format('Y-m'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function hasPaidDonationForMonth(CarbonInterface $month): bool
    {
        return in_array($month->format('Y-m'), $this->paidDonationMonths(), true);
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
