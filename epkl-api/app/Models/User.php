<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'password', 'nis_nip', 'role', 'jurusan',
        'class_id', 'company_id', 'guru_pembimbing_id',
        'pembimbing_industri', 'wa_group_link', 'avatar',
        'is_active', 'is_demo',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    // === Relationships ===

    public function kelas()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function guruPembimbing()
    {
        return $this->belongsTo(User::class, 'guru_pembimbing_id');
    }

    public function siswaBimbingan()
    {
        return $this->hasMany(User::class, 'guru_pembimbing_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function journals()
    {
        return $this->hasMany(Journal::class);
    }

    public function permissionsPkl()
    {
        return $this->hasMany(PermissionPkl::class);
    }

    public function activityPoints()
    {
        return $this->hasMany(ActivityPoint::class);
    }

    // === Scopes ===

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    public function scopeSiswa($query)
    {
        return $query->where('role', 'siswa');
    }

    public function scopeGuru($query)
    {
        return $query->where('role', 'guru');
    }

    // === Helpers ===

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function isPerusahaan(): bool
    {
        return $this->role === 'perusahaan';
    }

    public function isOrtu(): bool
    {
        return $this->role === 'ortu';
    }

    /**
     * Get students this user can access based on role
     */
    public function getAccessibleStudentIds(): array
    {
        if ($this->isAdmin()) {
            return User::siswa()->pluck('id')->toArray();
        }

        if ($this->isGuru()) {
            return $this->siswaBimbingan()->pluck('id')->toArray();
        }

        if ($this->isPerusahaan()) {
            return User::siswa()
                ->where('company_id', $this->company_id)
                ->pluck('id')->toArray();
        }

        if ($this->isOrtu()) {
            // Parent can only see their linked child
            // For now return empty, will implement parent-child link
            return [];
        }

        return [$this->id]; // Siswa can only see themselves
    }
}
