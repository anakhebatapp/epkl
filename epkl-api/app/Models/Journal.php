<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'date', 'kegiatan', 'deskripsi', 'photos',
        'reviewed_guru', 'reviewed_perusahaan',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'photos' => 'array',
            'reviewed_guru' => 'boolean',
            'reviewed_perusahaan' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get review status icon for grid display
     * ✓ = reviewed, ! = submitted but not reviewed, - = not created
     */
    public function getReviewStatusAttribute(): string
    {
        if ($this->reviewed_guru || $this->reviewed_perusahaan) {
            return 'reviewed';
        }
        return 'pending';
    }
}
