<?php

namespace App\Models;

use App\Services\ProdiService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prodi extends Model
{
    use HasFactory;

    protected $table = 'prodis';

    protected $fillable = [
        'kode',
        'nama',
        'jenjang',
        'fakultas',
        'nim_prefixes',
        'kode_surat',
        'format_nomor_surat',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'prodi_id');
    }

    public function formKps(): HasMany
    {
        return $this->hasMany(FormKP::class, 'prodi_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_prodi')
            ->withPivot(['id', 'matakuliah_id', 'peran', 'periode_id', 'is_active'])
            ->withTimestamps();
    }

    public function koordinatorKps(): BelongsToMany
    {
        return $this->users()
            ->wherePivot('peran', 'KOORDINATOR_KP')
            ->wherePivot('is_active', true);
    }

    /**
     * Get active Koordinator KP user for this prodi.
     */
    public function getActiveKoordinatorKpAttribute(): ?User
    {
        $kpMk = ProdiService::findMatakuliahForProdiByType($this, 'KP');

        return ProdiService::resolveActiveKoordinator($this, $kpMk, 'KOORDINATOR_KP');
    }
}

