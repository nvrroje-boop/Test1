<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportLog extends Model
{
    protected $fillable = [
        'user_id',
        'file_name',
        'total_rows',
        'success_count',
        'failed_count',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
