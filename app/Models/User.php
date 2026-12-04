<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PHARMACY = 'pharmacy';

    public const ROLE_SUPPLIER = 'supplier';

    public const ROLE_USER = 'user';

    /** الأدوار المتاحة للتسجيل الذاتي (لا يمكن التسجيل كمدير). */
    public const SELF_REGISTERABLE_ROLES = [
        self::ROLE_USER,
        self::ROLE_PHARMACY,
        self::ROLE_SUPPLIER,
    ];

    /** الأدوار التي تحتاج موافقة الإدارة قبل التفعيل. */
    public const APPROVAL_REQUIRED_ROLES = [
        self::ROLE_PHARMACY,
        self::ROLE_SUPPLIER,
    ];

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'pharmacy_id',
        'is_active',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Pharmacy, $this>
     */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPharmacy(): bool
    {
        return $this->role === self::ROLE_PHARMACY;
    }

    public function isSupplier(): bool
    {
        return $this->role === self::ROLE_SUPPLIER;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function needsApproval(): bool
    {
        return in_array($this->role, self::APPROVAL_REQUIRED_ROLES, true);
    }
}
