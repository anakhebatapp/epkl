<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentCriteria extends Model
{
    protected $table = 'assessment_criteria';

    protected $fillable = ['name', 'description', 'assessor_type', 'bulan', 'tahun', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function responses()
    {
        return $this->hasMany(AssessmentResponse::class, 'criteria_id');
    }
}
