<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Services\ProdiService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @method bool hasRole(string $role)
 * @method bool hasAnyRole(array $roles)
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    protected $fillable = [
        'name',
        'npp_nim',
        'phone',
        'email',
        'password',
    ];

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

    public function mahasiswa()
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->mahasiswa?->profile_url;
    }

    public function roles()
    {
        return $this->belongsToMany(\App\Models\Role::class, 'user_role');
    }

    /**
     * Check if user has a specific role by name or Enum.
     */
    public function hasRole(Role|string $role): bool
    {
        $roleName = $role instanceof Role ? $role->value : $role;

        return $this->roles->contains(function ($roleItem) use ($roleName) {
            return strcasecmp($roleItem->name, $roleName) === 0;
        });
    }

    /**
     * Check if user has any of the given roles.
     *
     * @param array<Role|string> $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        $roleNames = array_map(
            fn ($r) => strtolower($r instanceof Role ? $r->value : $r),
            $roles
        );

        return $this->roles->contains(function ($roleItem) use ($roleNames) {
            return in_array(strtolower($roleItem->name), $roleNames, true);
        });
    }

    public function digitalSign()
    {
        return $this->hasOne(DigitalSign::class);
    }

    public function prodis()
    {
        return $this->belongsToMany(Prodi::class, 'user_prodi')
            ->withPivot(['id', 'matakuliah_id', 'peran', 'periode_id', 'is_active'])
            ->withTimestamps();
    }

    /**
     * Check if user is an active coordinator for a given prodi (and optional matakuliah).
     */
    public function isKoordinatorForProdi(int $prodiId, string $jenis = 'KP', ?int $matakuliahId = null): bool
    {
        if (ProdiService::isActingAsAdmin($this)) {
            return true;
        }

        if ($matakuliahId !== null) {
            $hasSpecificForUser = UserProdi::where('user_id', $this->id)
                ->where('prodi_id', $prodiId)
                ->where('matakuliah_id', $matakuliahId)
                ->where('is_active', true)
                ->exists();

            if ($hasSpecificForUser) {
                return true;
            }

            $anySpecificForPair = UserProdi::where('prodi_id', $prodiId)
                ->where('matakuliah_id', $matakuliahId)
                ->where('is_active', true)
                ->exists();

            if ($anySpecificForPair) {
                return false;
            }
        }

        $managed = ProdiService::getManagedAssignmentsForType($this, $jenis);

        return in_array($prodiId, $managed['prodi_ids'], true);
    }

    /**
     * Get array of prodi IDs managed by this user.
     */
    public function getManagedProdiIds(string $peran = 'KOORDINATOR_KP'): array
    {
        if (ProdiService::isActingAsAdmin($this)) {
            return Prodi::pluck('id')->toArray();
        }

        if (str_starts_with(strtoupper($peran), 'KOORDINATOR_')) {
            $type = substr(strtoupper($peran), strlen('KOORDINATOR_'));
            $managed = ProdiService::getManagedAssignmentsForType($this, $type);
            if (! empty($managed['prodi_ids'])) {
                return $managed['prodi_ids'];
            }
        }

        return $this->prodis()
            ->wherePivot('peran', $peran)
            ->wherePivot('is_active', true)
            ->pluck('prodis.id')
            ->toArray();
    }

    public function registrasiMk()
    {
        return $this->hasMany(RegistrasiMk::class);
    }

    public function kelasKoordinator()
    {
        return $this->hasMany(Kelas::class, 'koordinator_id');
    }

    public function kelasDosen()
    {
        return $this->hasMany(Kelas::class, 'dosen_id');
    }

    public function pesertaKelas()
    {
        return $this->hasMany(PesertaKelas::class, 'mahasiswa_id');
    }

    public function anggotaKelompok()
    {
        return $this->hasMany(AnggotaKelompok::class, 'mahasiswa_id');
    }

    public function jadwalKoordinator()
    {
        return $this->hasMany(JadwalUjian::class, 'koordinator_id');
    }

    public function logbookMahasiswa()
    {
        return $this->hasMany(Logbook::class, 'mahasiswa_id');
    }

    public function logbookDosen()
    {
        return $this->hasMany(LogbookReview::class, 'dosen_id');
    }

    public function berkasVerified()
    {
        return $this->hasMany(BerkasUjian::class, 'verified_by');
    }

    public function seminar(){
        return $this->hasMany(Seminar::class,'mahasiswa_id');
    }

    protected static function booted()
    {
        static::deleting(function ($user) {
            if ($user->digitalSign) {
                $user->digitalSign->delete();
            }
        });
    }
}
