<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'establishment_id', 'name', 'email', 'password', 'role', 'phone', 'is_active',
        'job_title', 'avatar_path', 'permissions', 'preferences',
    ];

    /** Longueur du code PIN de service. */
    public const PIN_LENGTH = 6;

    /** Préférences d'affichage par défaut. */
    public const PREFERENCE_DEFAULTS = [
        'theme' => 'system',      // light | dark | system
        'accent' => 'orange',     // couleur d'accent (voir resources/css/app.css)
        'layout' => 'sidebar',    // sidebar | topbar
        'density' => 'normal',    // compact | normal | large
        'home' => 'auto',         // auto | pos | manager
    ];

    public const ACCENTS = [
        'orange' => ['Orange TUTY', '#ea580c'],
        'amber' => ['Ambre', '#d97706'],
        'emerald' => ['Émeraude', '#059669'],
        'teal' => ['Sarcelle', '#0d9488'],
        'sky' => ['Ciel', '#0284c7'],
        'indigo' => ['Indigo', '#4f46e5'],
        'violet' => ['Violet', '#7c3aed'],
        'rose' => ['Rose', '#e11d48'],
        'zinc' => ['Graphite', '#3f3f46'],
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'permissions' => 'array',
            'preferences' => 'array',
        ];
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function cashSessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    public function hasRole(Role|string $role): bool
    {
        $role = $role instanceof Role ? $role : Role::from($role);

        return $this->role->atLeast($role);
    }

    /** Permissions effectives : celles de l'utilisateur si personnalisées, sinon celles de son rôle. */
    public function permissionList(): array
    {
        if ($this->isAdmin()) {
            return Permission::values();
        }

        return is_array($this->permissions)
            ? Permission::sanitize($this->permissions, $this->role)
            : ($this->establishment?->permissionsFor($this->role) ?? Permission::defaultsFor($this->role));
    }

    public function hasPermission(Permission|string $permission): bool
    {
        $permission = $permission instanceof Permission ? $permission : Permission::from($permission);

        return $this->role->atLeast($permission->minRole()) && in_array($permission->value, $this->permissionList(), true);
    }

    public function preference(string $key): mixed
    {
        return ($this->preferences ?? [])[$key] ?? self::PREFERENCE_DEFAULTS[$key] ?? null;
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function openCashSession(): ?CashSession
    {
        return CashSession::query()
            ->where('user_id', $this->id)
            ->whereNull('closed_at')
            ->latest('opened_at')
            ->first();
    }

    /**
     * Empreinte d'un code PIN. Déterministe (HMAC avec la clé de l'application)
     * pour retrouver le compte sans parcourir tout le personnel, et propre à
     * l'établissement : le même code peut exister ailleurs.
     */
    public static function pinFingerprint(int $establishmentId, string $pin): string
    {
        return hash_hmac('sha256', $establishmentId.':'.$pin, (string) config('app.key'));
    }

    /** Attribue un nouveau code PIN aléatoire et unique, et le renvoie en clair (affiché une seule fois). */
    public function regeneratePin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 10 ** self::PIN_LENGTH - 1), self::PIN_LENGTH, '0', STR_PAD_LEFT);
            $hash = self::pinFingerprint($this->establishment_id, $pin);
        } while (self::where('pin_hash', $hash)->exists() || preg_match('/^(\d)\1+$/', $pin));

        $this->forceFill(['pin_hash' => $hash])->save();

        return $pin;
    }

    public function hasPin(): bool
    {
        return filled($this->pin_hash);
    }

    /** Écran de prise de commande des serveurs : serveurs, caissiers et au-dessus. */
    public function canUseWaiterScreen(): bool
    {
        return $this->role === Role::Waiter || $this->role->atLeast(Role::Cashier);
    }

    /** Écran cuisine : la cuisine, les gérants et les administrateurs. */
    public function canUseKitchenScreen(): bool
    {
        return $this->role === Role::Kitchen || $this->role->atLeast(Role::Manager);
    }

    /** Page d'accueil selon le rôle. */
    public function homeRoute(): string
    {
        if ($this->role === Role::Waiter) {
            return route('service.waiter');
        }
        if ($this->role === Role::Kitchen) {
            return route('service.kitchen');
        }

        $home = $this->preference('home');
        if ($home === 'pos') {
            return route('pos');
        }

        return $this->hasRole(Role::Manager) ? route('manager.dashboard') : route('pos');
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}
