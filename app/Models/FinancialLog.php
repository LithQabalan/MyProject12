<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialLog extends Model
{
    protected $fillable = [
        'student_id',
        'teacher_id',
        'course_id',
        'amount_paid',
        'admin_commission',
        'teacher_earning',
    ];
}
