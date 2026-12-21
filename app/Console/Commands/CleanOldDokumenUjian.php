<?php

namespace App\Console\Commands;

use App\Models\DokumenUjian;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanOldDokumenUjian extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:clean-old-dokumen {--days=60 : Days threshold for unverified drafts} {--deleted-days=30 : Days threshold for soft-deleted items}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up old unverified document drafts and soft-deleted records from storage and database.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $daysThreshold = (int) $this->option('days');
        $deletedDaysThreshold = (int) $this->option('deleted-days');

        $diskName = config('filesystems.default', 'public');
        $disk = Storage::disk($diskName);

        $this->info("Starting cleanup routine on disk [{$diskName}]...");

        $cleanedCount = 0;
        $freedFilesCount = 0;

        // 1. Clean unverified drafts older than threshold
        $unverifiedCutoff = Carbon::now()->subDays($daysThreshold);
        $oldDrafts = DokumenUjian::where('verify', 0)
            ->where('verify_publish', 0)
            ->where('updated_at', '<', $unverifiedCutoff)
            ->get();

        foreach ($oldDrafts as $doc) {
            foreach (['file_pdf', 'lembar_pengesahan', 'file_doc'] as $field) {
                if (! empty($doc->{$field}) && $disk->exists($doc->{$field})) {
                    $disk->delete($doc->{$field});
                    $freedFilesCount++;
                }
            }
            $doc->forceDelete();
            $cleanedCount++;
        }

        // 2. Clean soft-deleted records older than deletedCutoff
        $deletedCutoff = Carbon::now()->subDays($deletedDaysThreshold);
        $trashedDocs = DokumenUjian::onlyTrashed()
            ->where('deleted_at', '<', $deletedCutoff)
            ->get();

        foreach ($trashedDocs as $doc) {
            foreach (['file_pdf', 'lembar_pengesahan', 'file_doc'] as $field) {
                if (! empty($doc->{$field}) && $disk->exists($doc->{$field})) {
                    $disk->delete($doc->{$field});
                    $freedFilesCount++;
                }
            }
            $doc->forceDelete();
            $cleanedCount++;
        }

        $message = "Auto Cleanup Completed: {$cleanedCount} records permanently deleted, {$freedFilesCount} storage files removed.";
        $this->info($message);
        Log::info($message);

        return Command::SUCCESS;
    }
}
