<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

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
        'contratista_id',
        'centro_costo_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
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
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the contratista associated with this user.
     */
    public function contratista(): BelongsTo
    {
        return $this->belongsTo(Contratista::class);
    }

    /**
     * Get the centro de costo assigned to this user.
     */
    public function centroCosto(): BelongsTo
    {
        return $this->belongsTo(CentroCosto::class);
    }

    /**
     * Get the roles assigned to this user.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    /**
     * Check if the user has a specific role by slug.
     */
    public function hasRole(string $slug): bool
    {
        return $this->roles->contains('slug', $slug);
    }

    /**
     * Check if the user has any of the given roles.
     */
    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles->contains(fn ($role) => in_array($role->slug, $slugs));
    }

    /**
     * Check if the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin || $this->hasRole('admin');
    }

    /**
     * Check if user is a contratista.
     */
    public function isContratista(): bool
    {
        return $this->role === UserRole::Contratista || $this->hasRole('contratista');
    }

    /**
     * Check if user is a supervisor.
     */
    public function isSupervisor(): bool
    {
        return $this->role === UserRole::Supervisor || $this->hasRole('supervisor');
    }

    /**
     * Check if user can configure system parameters.
     */
    public function puedeConfigurarParametros(): bool
    {
        return $this->hasRole('configurador') || $this->isAdmin();
    }

    /**
     * Check if user can manage contratistas.
     */
    public function canManageContratistas(): bool
    {
        return $this->role->canManageContratistas() || $this->hasRole('admin');
    }

    /**
     * Check if user can manage workers.
     */
    public function canManageWorkers(): bool
    {
        return $this->role->canManageWorkers() || $this->hasAnyRole(['admin', 'contratista', 'supervisor']);
    }

    /**
     * Check if user can view all data (cross-contratista).
     */
    public function canViewAllData(): bool
    {
        return $this->role->canViewAllData() || $this->hasRole('admin');
    }

    /**
     * Scope to filter users by contratista.
     */
    public function scopeForContratista($query, int $contratistaId)
    {
        return $query->where('contratista_id', $contratistaId);
    }

    /**
     * Scope to filter active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
