<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'phone'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'suspended' => 'boolean'];
    }

    public function roles() { return $this->hasMany(UserRole::class); }
    public function memberships() { return $this->hasMany(Membership::class); }
    public function registrations() { return $this->hasMany(Registration::class); }
    public function leaderships() { return $this->hasMany(Leadership::class); }
    public function notices() { return $this->hasMany(Notice::class)->latest(); }

    public function hasRole(string $role): bool { return $this->roles->contains('role', $role); }
    public function isAdmin(): bool { return $this->hasRole('admin'); }
    public function isStaff(): bool { return $this->hasRole('staff') || $this->isAdmin(); }
    public function canReviewPayments(): bool { return $this->isAdmin() || $this->hasRole('payment_reviewer'); }
    public function isLeader(): bool { return $this->leaderships()->exists(); }
    public function leadsActivity(Activity $a): bool { return $this->leaderships()->where('activity_id', $a->id)->exists(); }

    /** [code, label, message]. Expiry is computed from dates, so it never depends on a rollover job. */
    public function membershipState(): array
    {
        if ($this->suspended) {
            return ['suspended', 'Suspended', 'Your account is restricted by staff. Paying a fee does not lift this.'];
        }
        $period = MembershipPeriod::current();
        if (! $period) {
            return ['none', 'No open period', 'No membership period is open yet.'];
        }
        $m = $this->memberships()->with('payment')->where('period_id', $period->id)->first();
        if (! $m) {
            return ['renewal', 'Renewal required', "Pay {$period->currency} ".number_format($period->fee).' and submit your reference to unlock registration.'];
        }
        return match ($m->status) {
            'active' => ['active', 'Active', 'Valid until '.$period->end_date->format('j M Y').'.'],
            'rejected' => ['rejected', 'Payment rejected', ($m->payment?->reason ?: 'Payment could not be verified.').' You may correct and resubmit.'],
            default => ['pending', 'Pending verification', 'Staff are verifying your payment. Registration opens once approved.'],
        };
    }

    public function isActiveMember(): bool { return $this->membershipState()[0] === 'active'; }
}
