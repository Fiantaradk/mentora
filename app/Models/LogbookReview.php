<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogbookReview extends Model
{
    public $timestamps = true;

    protected $table = 'logbook_review';

    protected $fillable = [
        'logbook_id',
        'dosen_id',
        'catatan',
        'status',
    ];

    public function logbook()
    {
        return $this->belongsTo(Logbook::class, 'logbook_id');
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }
}
