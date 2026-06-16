<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'date', 'check_in_time', 'check_out_time',
        'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng',
        'check_in_photo', 'check_out_photo',
        'is_manual', 'manual_by', 'manual_note', 'jp_earned',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'is_manual' => 'boolean',
            'jp_earned' => 'integer',
            'check_in_lat' => 'decimal:8',
            'check_in_lng' => 'decimal:8',
            'check_out_lat' => 'decimal:8',
            'check_out_lng' => 'decimal:8',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function manualEditor()
    {
        return $this->belongsTo(User::class, 'manual_by');
    }

    /**
     * Calculate JP (Jam Pelajaran) earned
     * JP = total minutes at PKL / JP_DIVISOR (default 30)
     */
    public function calculateJp(): int
    {
        if (!$this->check_in_time || !$this->check_out_time) {
            return 0;
        }

        $checkIn = Carbon::parse($this->check_in_time);
        $checkOut = Carbon::parse($this->check_out_time);
        $totalMinutes = abs($checkOut->diffInMinutes($checkIn));

        $jpDivisor = (int) (AppSetting::getValue('jp_divisor', 30));

        return (int) floor($totalMinutes / $jpDivisor);
    }

    /**
     * Get attendance status for display
     * H = Hadir (with JP), TPP = Tidak Presensi Pulang, - = Tidak hadir
     */
    public function getStatusAttribute(): string
    {
        if ($this->check_in_time && $this->check_out_time) {
            return 'H';
        }
        if ($this->check_in_time && !$this->check_out_time) {
            return 'TPP';
        }
        return '-';
    }
}
