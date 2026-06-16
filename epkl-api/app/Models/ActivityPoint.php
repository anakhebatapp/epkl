<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityPoint extends Model
{
    protected $fillable = ['user_id', 'type', 'points', 'date'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'points' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
