<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Traits\HasImage;
use App\Traits\HasStatus;
use App\Traits\Filterable;
use App\Traits\Searchable;
use App\Traits\Sortable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use HasImage;
    use HasStatus;
    use Filterable;
    use Searchable;
    use Sortable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'phone_verified_at',
        'fcm_token',
        'avatar',
        'status',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at'  => 'datetime',
        'phone_verified_at'  => 'datetime',
        'password'           => 'hashed',
        'status'             => UserStatus::class,
    ];

    protected array $searchable = ['name', 'email', 'phone'];
    protected array $filterable = ['status', 'locale'];
    protected array $sortable = ['name', 'email', 'created_at', 'status'];

    protected string $imageColumn = 'avatar';

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function vehicle(): HasOne
    {
        return $this->hasOne(Vehicle::class)->latestOfMany();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(UserSubscription::class)
            ->where('status', SubscriptionStatus::ACTIVE->value)
            ->latest();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
