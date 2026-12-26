<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'username', 'role', 'partner_id', 'password'])]
#[Hidden(['password', 'remember_token', 'recovery_code', 'pin'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['password' => 'hashed', 'recovery_code' => 'hashed', 'pin' => 'hashed'];
    }

    public function isCoach(): bool
    {
        return $this->role === 'coach';
    }

    /** Orang yang menjalani program: diri sendiri, atau pasangannya kalau ini pendamping. */
    public function member(): self
    {
        return $this->isCoach() ? $this->partner : $this;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(self::class, 'partner_id');
    }

    /** Nama pasangannya, atau sebutan umum selama pendampingnya belum bergabung. */
    public function namaPasangan(): string
    {
        return $this->partner?->name ?? 'pendamping';
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function weights(): HasMany
    {
        return $this->hasMany(Weight::class);
    }

    public function dayLogs(): HasMany
    {
        return $this->hasMany(DayLog::class);
    }

    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class);
    }

    public function menuPlans(): HasMany
    {
        return $this->hasMany(MenuPlan::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function dayLog(string $date): DayLog
    {
        return $this->dayLogs()->firstOrNew(['date' => $date], ['water_ml' => 0]);
    }
}
