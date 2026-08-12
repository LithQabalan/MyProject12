<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;


class Course extends Model
{
    use LogsActivity;
    protected $fillable = [
        'title',
        'description',
        'image',
        'price',
        'teacher_id',
        'section_id',
        'duration',
        'discount' ,
        'level'
        
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
   
    public function videos()
    {
        return $this->hasMany(Video::class);
    }
    public function order_items()
    {
        return $this->hasMany(OrderItem::class);
    }
public function section()
{
    return $this->belongsTo(Section::class);
}
public function evaluations()
{
    return $this->hasMany(Evaluation::class);


}
public function orders()
{
    return $this->belongsToMany(Order::class, 'order_items');

}
public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status']) // يراقب تغيير العنوان أو الحالة
            ->logOnlyDirty() // يسجل فقط الحقل الذي تغير فعلياً (يوفر مساحة)
            ->setDescriptionForEvent(fn(string $eventName) => "تم {$eventName} كورس جديد");
    }
protected $hidden = [
    'duration',
];

}