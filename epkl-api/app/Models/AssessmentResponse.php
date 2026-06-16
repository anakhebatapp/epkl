<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentResponse extends Model
{
    protected $fillable = ['criteria_id', 'student_id', 'assessor_id', 'score', 'notes', 'bulan', 'tahun'];

    public function criteria()
    {
        return $this->belongsTo(AssessmentCriteria::class, 'criteria_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }
}
