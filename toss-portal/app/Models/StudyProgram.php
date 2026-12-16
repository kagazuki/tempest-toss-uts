<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyProgram extends Model
{
    protected $fillable = ['program_code', 'program_name', 'faculty_name', 'campus_name'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
