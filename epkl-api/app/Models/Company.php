<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'alamat', 'owner', 'bidang_usaha',
        'username', 'password', 'is_active',
        'latitude', 'longitude',
        'owner_name', 'latitude_2', 'longitude_2', 'latitude_3', 'longitude_3', 'latitude_4', 'longitude_4'
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function locations()
    {
        return $this->hasMany(CompanyLocation::class);
    }

    public function students()
    {
        return $this->hasMany(User::class);
    }
}
