<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Prodi;
class Mahasiswa extends Model
{
    public $timestamps = false;

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id',
        'prodi_id',
        'pembimbing_id',
        'tempat_lahir',
        'tanggal_lahir',
        'profile',
    ];

    protected $appends = [
        'profile_url',
    ];

    public function getProfileUrlAttribute(): ?string
    {
        return \App\Services\StorageService::url($this->profile);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function pembimbing()
    {
        return $this->belongsTo(User::class, 'pembimbing_id');
    }

    public function academicInfo()
    {
        return $this->hasOne(AcademicInfo::class);
    }
}
