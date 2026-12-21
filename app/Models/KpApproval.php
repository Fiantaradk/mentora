<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpApproval extends Model
{
    use HasFactory;

    protected $table = 'kp_approval';

    protected $fillable = [
        'form_kp_id',
        'reviewer_id',
        'stage',
        'status',
        'catatan',
    ];

    public function formKp(): BelongsTo
    {
        return $this->belongsTo(FormKP::class, 'form_kp_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
