<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermissionPkl extends Model
{
    use HasFactory;

    protected $table = 'permissions_pkl';

    protected $fillable = ['user_id', 'input_by', 'date', 'type', 'keterangan'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function inputtedBy()
    {
        return $this->belongsTo(User::class, 'input_by');
    }

    /**
     * Get display code: S for sakit, I for ijin
     */
    public function getCodeAttribute(): string
    {
        return $this->type === 'sakit' ? 'S' : 'I';
    }
}
