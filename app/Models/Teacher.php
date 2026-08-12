<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;


use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;

class Teacher extends Authenticatable
{
     use HasFactory, Notifiable,HasApiTokens;
    protected $fillable = [
        'First_name',
        'Last_name',
        'email',
        'password',
        'device_id',
        'is_accepted',
        'fcm_token',
    ];
    public function comments()
{
    return $this->morphMany(Comment::class, 'commenter');
}
public function courses()
{       
    return $this->hasMany(Course::class);
}
   public function profile()
    {
        return $this->hasOne(TeacherProfile::class);
    }


    protected $hidden = [
        'password',
        'remember_token',
    ];
       protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['email_verified_at' ]) // يراقب تغيير الاسم الأول، الاسم الأخير، البريد الإلكتروني، والحالة
            ->logOnlyDirty() // يسجل فقط الحقل الذي تغير فعلياً (يوفر مساحة)
            ->setDescriptionForEvent(fn(string $eventName) => "تم {$eventName} معلم جديد");
    }
    public function blockedStudentsInCourse($courseId)
{
    return $this->belongsToMany(User::class, 'blocks', 'teacher_id', 'user_id')
                ->wherePivot('course_id', $courseId)
                ->withPivot('course_id')
                ->withTimestamps();
}
// في ملف App\Models\Teacher.php

public function orderItems()
{
    // Teacher -> Course -> OrderItem
    return $this->hasManyThrough(OrderItem::class, Course::class);
}

    
 
}
