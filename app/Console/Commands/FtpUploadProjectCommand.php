<?php

namespace App\Console\Commands;

use App\Services\FtpService;
use Exception;
use Illuminate\Console\Command;

class FtpUploadProjectCommand extends Command
{
    protected $signature = 'ftp:upload-project 
                            {--remote-dir=/ : Target remote directory on FTP server (e.g. / or /public_html)}
                            {--include-vendor : Include vendor directory}
                            {--include-env : Include .env file}
                            {--dry-run : Preview files to be uploaded without uploading}
                            {--host= : FTP server host}
                            {--port= : FTP server port}
                            {--username= : FTP username}
                            {--password= : FTP password}
                            {--ssl : Use SSL connection}';

    protected $description = 'Upload all relevant project files and directories to FTP server';

    public function handle()
    {
        $this->info("=== FTP Project Upload Tool ===");

        $remoteDir = $this->option('remote-dir') ?? '/';
        $dryRun = (bool) $this->option('dry-run');
        $includeVendor = (bool) $this->option('include-vendor');
        $includeEnv = (bool) $this->option('include-env');

        // Build default exclusions
        $excludePatterns = [
            'node_modules',
            '.git',
            '.github',
            '.vscode',
            '.idea',
            'storage/framework/cache/*',
            'storage/framework/sessions/*',
            'storage/framework/views/*',
            'storage/logs/*',
            '.antigravityignore',
            '.gemini',
            'brain',
            '*.log',
            '*.tmp',
            '*.bak'
        ];

        if (!$includeVendor) {
            $excludePatterns[] = 'vendor';
        }

        if (!$includeEnv) {
            $excludePatterns[] = '.env';
        }

        $config = [];
        if ($this->option('host')) $config['host'] = $this->option('host');
        if ($this->option('port')) $config['port'] = (int)$this->option('port');
        if ($this->option('username')) $config['username'] = $this->option('username');
        if ($this->option('password')) $config['password'] = $this->option('password');
        if ($this->option('ssl')) $config['ssl'] = true;

        $localProjectDir = base_path();
        $this->line("Local Project: <comment>{$localProjectDir}</comment>");
        $this->line("Remote Directory: <comment>{$remoteDir}</comment>");
        $this->line("Include Vendor: <comment>" . ($includeVendor ? 'YES' : 'NO (recommended if SSH available)') . "</comment>");
        $this->line("Include .env: <comment>" . ($includeEnv ? 'YES' : 'NO (security default)') . "</comment>");

        $ftp = new FtpService($config);

        if (!$dryRun) {
            $this->info("Testing connection to FTP server...");
            if (!$ftp->testConnection()) {
                $this->error("Failed to connect to FTP server. Check credentials in .env or CLI options.");
                return 1;
            }
            $this->info("FTP Connection Successful!\n");
        }

        $this->info("Scanning local project files...");
        $startTime = microtime(true);

        try {
            $result = $ftp->uploadDirectoryRecursive(
                $localProjectDir,
                $remoteDir,
                $excludePatterns,
                function ($file, $index, $total, $success) {
                    $status = $success ? '<info>OK</info>' : '<error>FAIL</error>';
                    $this->line(" [{$index}/{$total}] Uploading {$file} ... {$status}");
                },
                $dryRun
            );
        } catch (Exception $e) {
            $this->error("Error: " . $e->getMessage());
            return 1;
        }

        $duration = round(microtime(true) - $startTime, 2);

        $this->newLine();
        if ($dryRun) {
            $this->info("=== DRY RUN PREVIEW (Simulasi Upload) ===");
            $this->info("Total files to upload: {$result['total']}");
            $this->line("Daftar 15 sampel file yang akan diunggah:");
            $samples = array_slice($result['files'], 0, 15);
            foreach ($samples as $s) {
                $this->line(" - {$s['relative']} -> {$s['remote']} (" . round($s['size'] / 1024, 1) . " KB)");
            }
            if (count($result['files']) > 15) {
                $this->line(" ... dan " . (count($result['files']) - 15) . " file lainnya.");
            }
            $this->info("\nJalankan tanpa `--dry-run` untuk benar-benar mengunggah ke FTP server.");
        } else {
            $this->info("=== UPLOAD SELESAI ===");
            $this->info("Total File: {$result['total']}");
            $this->info("Berhasil Diunggah: {$result['uploaded']}");
            $this->info("Waktu Pengunggahan: {$duration} detik");
        }

        return 0;
    }
}
