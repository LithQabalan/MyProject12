<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Like extends Model
{
    protected $fillable = [
        'reply_id',
        'user_id',
        'user_type',
    ];

    public function reply()
    {
        return $this->belongsTo(Reply::class);
    }
}
