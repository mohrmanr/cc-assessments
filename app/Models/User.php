<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\EmailAddress;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => EmailAddress::normalize($value),
        );
    }

    public function participantProfile(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    public function treatmentTracks(): BelongsToMany
    {
        return $this->belongsToMany(TreatmentTrack::class, 'clinician_treatment_track');
    }

    public function primaryParticipants(): HasMany
    {
        return $this->hasMany(Participant::class, 'primary_clinician_id');
    }

    public function clinicianThreads(): HasMany
    {
        return $this->hasMany(MessageThread::class, 'clinician_id');
    }

    public function assignedRoles(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }

    public function courseAccesses(): HasMany
    {
        return $this->hasMany(CourseAccess::class);
    }
    /**
     * @return list<UserRole>
     */
    public function roleList(): array
    {
        $fromPivot = $this->assignedRoles
            ->pluck('role')
            ->map(fn (string $role): UserRole => UserRole::from($role))
            ->all();

        if ($fromPivot !== []) {
            return $fromPivot;
        }

        return $this->role instanceof UserRole ? [$this->role] : [];
    }

    public function hasRole(UserRole $role): bool
    {
        return in_array($role, $this->roleList(), true);
    }

    public function grantRole(UserRole $role): void
    {
        UserRoleAssignment::query()->firstOrCreate([
            'user_id' => $this->id,
            'role' => $role->value,
        ]);

        if ($this->role === null) {
            $this->forceFill(['role' => $role])->save();
        }
    }

    public function revokeRole(UserRole $role): void
    {
        UserRoleAssignment::query()
            ->where('user_id', $this->id)
            ->where('role', $role->value)
            ->delete();

        if ($this->role === $role) {
            $remaining = UserRoleAssignment::query()
                ->where('user_id', $this->id)
                ->value('role');
            if ($remaining) {
                $this->forceFill(['role' => UserRole::from($remaining)])->save();
            }
        }
    }

    public function isParticipant(): bool
    {
        return $this->hasRole(UserRole::Participant);
    }

    public function isClinician(): bool
    {
        return $this->hasRole(UserRole::Clinician);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isClinicalSupervisor(): bool
    {
        return $this->hasRole(UserRole::ClinicalSupervisor);
    }

    public function isLearner(): bool
    {
        return $this->hasRole(UserRole::Learner);
    }

    public function hasCoursesProduct(): bool
    {
        return $this->isLearner();
    }

    public function hasClinicalProduct(): bool
    {
        return $this->isAdmin()
            || $this->isClinicalSupervisor()
            || $this->isClinician()
            || $this->isParticipant();
    }

    public function needsProductHub(): bool
    {
        return $this->hasClinicalProduct() && $this->hasCoursesProduct();
    }

    /**
     * Clinical Assessment destinations for this Account, highest-ops first.
     *
     * @return list<array{route: string, label: string, description: string}>
     */
    public function clinicalDestinations(): array
    {
        $destinations = [];

        if ($this->isAdmin()) {
            $destinations[] = [
                'route' => 'admin.dashboard',
                'label' => 'Admin tools',
                'description' => 'Screenings, assessments, Manage courses, and uploads.',
            ];
        }

        if ($this->isClinician()) {
            $destinations[] = [
                'route' => 'clinician.dashboard',
                'label' => 'Caseload',
                'description' => 'Participants assigned to you and treatment recommendations.',
            ];
        }

        if ($this->isClinicalSupervisor()) {
            $destinations[] = [
                'route' => 'supervisor.dashboard',
                'label' => 'Screening review',
                'description' => 'Approve or decline eligibility screenings.',
            ];
        }

        if ($this->isParticipant()) {
            $destinations[] = [
                'route' => 'participant.dashboard',
                'label' => 'My surveys',
                'description' => 'Baseline and follow-up surveys for your care team.',
            ];
        }

        return $destinations;
    }

    public function needsClinicalChooser(): bool
    {
        return count($this->clinicalDestinations()) > 1;
    }

    public function singleClinicalRoute(): ?string
    {
        $destinations = $this->clinicalDestinations();

        return count($destinations) === 1 ? $destinations[0]['route'] : null;
    }

    public function clinicalHomeRoute(): string
    {
        if ($this->needsClinicalChooser()) {
            return 'clinical.home';
        }

        return $this->singleClinicalRoute() ?? 'dashboard';
    }

    public function preferredDashboardRoute(): string
    {
        $this->loadMissing('assignedRoles');

        if ($this->needsProductHub()) {
            return 'dashboard';
        }

        if ($this->hasCoursesProduct() && ! $this->hasClinicalProduct()) {
            return 'courses.index';
        }

        if ($this->hasClinicalProduct()) {
            return $this->clinicalHomeRoute();
        }

        return $this->role?->dashboardRoute() ?? 'dashboard';
    }
}
