<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpA2 extends Model
{
    use HasFactory;

    protected $table = 'kp_a2';

    protected $fillable = [
        'form_kp_id',
        'nama_mk',
        'kelompok',
        'nama_dosen',
    ];

    public function formKp(): BelongsTo
    {
        return $this->belongsTo(FormKP::class, 'form_kp_id');
    }
}
