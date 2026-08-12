<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable,HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'First_name',
        'Last_name',
        'email',
        'password',
        'device_id',
        'fcm_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];
    public function orders()
{
    return $this->hasMany(Order::class);
}
public function comments()
{
    return $this->morphMany(Comment::class, 'commenter');
}
public function Progress(){
 return $this->hasMany(LessonProgress::class);
}
public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['email_verified_at']) // يراقب تغيير الاسم الأول، الاسم الأخير، والبريد الإلكتروني
            ->logOnlyDirty() // يسجل فقط الحقل الذي تغير فعلياً (يوفر مساحة)
            ->setDescriptionForEvent(fn(string $eventName) => "تم {$eventName} 'طالب جديد");
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function blockedTeachers()
    {
        return $this->belongsToMany(Teacher::class, 'blocks', 'user_id', 'teacher_id');
    }
 
    public function isBlockedInCourse($teacherId, $courseId)
{
    return DB::table('blocks')
        ->where('teacher_id', $teacherId)
        ->where('user_id ', $this->id)
        ->where('course_id', $courseId)
        ->exists();
}
}
