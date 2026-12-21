<?php

namespace App\Console\Commands;

use App\Services\FtpService;
use Exception;
use Illuminate\Console\Command;

class FtpImportCommand extends Command
{
    protected $signature = 'ftp:import 
                            {action=test : Action to perform: test, upload, download, list}
                            {file? : Source file path}
                            {target? : Target file/directory path}
                            {--host= : FTP server host}
                            {--port= : FTP server port}
                            {--username= : FTP username}
                            {--password= : FTP password}
                            {--ssl : Use SSL for FTP connection}';

    protected $description = 'Import, upload, download, or list files via FTP server';

    public function handle()
    {
        $action = strtolower($this->argument('action'));

        $config = [];
        if ($this->option('host')) $config['host'] = $this->option('host');
        if ($this->option('port')) $config['port'] = (int)$this->option('port');
        if ($this->option('username')) $config['username'] = $this->option('username');
        if ($this->option('password')) $config['password'] = $this->option('password');
        if ($this->option('ssl')) $config['ssl'] = true;

        $ftp = new FtpService($config);

        try {
            switch ($action) {
                case 'test':
                    $this->info("Testing connection to FTP server...");
                    if ($ftp->testConnection()) {
                        $this->info("FTP Connection Successful!");
                    } else {
                        $this->error("FTP Connection Failed.");
                        return 1;
                    }
                    break;

                case 'upload':
                    $localFile = $this->argument('file');
                    $remoteTarget = $this->argument('target') ?? ($localFile ? basename($localFile) : null);

                    if (!$localFile) {
                        $this->error("Please specify the local file path to upload. Usage: php artisan ftp:import upload <local_path> [remote_path]");
                        return 1;
                    }

                    $this->info("Uploading file {$localFile} to FTP {$remoteTarget}...");
                    $ftp->uploadFile($localFile, $remoteTarget);
                    $this->info("Upload successful!");
                    break;

                case 'download':
                    $remoteFile = $this->argument('file');
                    $localTarget = $this->argument('target') ?? ($remoteFile ? storage_path('app/' . basename($remoteFile)) : null);

                    if (!$remoteFile) {
                        $this->error("Please specify remote FTP file path to download. Usage: php artisan ftp:import download <remote_path> [local_path]");
                        return 1;
                    }

                    $this->info("Downloading FTP file {$remoteFile} to local {$localTarget}...");
                    $ftp->downloadFile($remoteFile, $localTarget);
                    $this->info("Download successful!");
                    break;

                case 'list':
                    $dir = $this->argument('file') ?? '.';
                    $this->info("Listing files in FTP directory '{$dir}':");
                    $files = $ftp->listFiles($dir);
                    if (empty($files)) {
                        $this->warn("No files found or directory is empty.");
                    } else {
                        foreach ($files as $f) {
                            $this->line(" - {$f}");
                        }
                    }
                    break;

                default:
                    $this->error("Unknown action: '{$action}'. Valid actions are: test, upload, download, list.");
                    return 1;
            }
        } catch (Exception $e) {
            $this->error("FTP Error: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
