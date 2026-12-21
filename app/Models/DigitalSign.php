<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Override;

class DigitalSign extends Model
{
    public $timestamps = false;

    protected $table = 'digital_sign';

    protected $fillable = [
        'user_id',
        'signature',
    ];

    protected $appends = [
        'signature_url',
    ];

    public function getSignatureUrlAttribute(): ?string
    {
        return \App\Services\StorageService::url($this->signature);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    #[Override]
    protected static function booted()
    {
        $diskName = config('filesystems.default', 'public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk($diskName);

        // Event ini dipanggil sebelum record DigitalSign dihapus
        static::deleting(function ($digitalSign) use ($disk) {
            if ($digitalSign->signature && $disk->exists($digitalSign->signature)) {
                $disk->delete($digitalSign->signature);
            }
        });

        // Event ini dipanggil sebelum record DigitalSign diperbarui (update gambar)
        static::updating(function ($digitalSign) use ($disk) {
            if ($digitalSign->isDirty('signature')) {
                $oldSignature = $digitalSign->getOriginal('signature');
                if ($oldSignature && $disk->exists($oldSignature)) {
                    $disk->delete($oldSignature);
                }
            }
        });
    }
}
