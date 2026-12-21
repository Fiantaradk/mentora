<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class FtpService
{
    protected string $host;
    protected int $port;
    protected string $username;
    protected string $password;
    protected bool $passive;
    protected bool $ssl;
    protected int $timeout;
    protected bool $useNativeFtp;

    public function __construct(array $config = [])
    {
        $this->host = $config['host'] ?? config('filesystems.disks.ftp.host', env('FTP_HOST', '127.0.0.1'));
        $this->port = (int) ($config['port'] ?? config('filesystems.disks.ftp.port', env('FTP_PORT', 21)));
        $this->username = $config['username'] ?? config('filesystems.disks.ftp.username', env('FTP_USERNAME', 'anonymous'));
        $this->password = $config['password'] ?? config('filesystems.disks.ftp.password', env('FTP_PASSWORD', ''));
        $this->passive = (bool) ($config['passive'] ?? config('filesystems.disks.ftp.passive', env('FTP_PASSIVE', true)));
        $this->ssl = (bool) ($config['ssl'] ?? config('filesystems.disks.ftp.ssl', env('FTP_SSL', false)));
        $this->timeout = (int) ($config['timeout'] ?? config('filesystems.disks.ftp.timeout', env('FTP_TIMEOUT', 30)));

        $this->useNativeFtp = function_exists('ftp_connect');
    }

    /**
     * Test FTP Connection.
     *
     * @return bool
     */
    public function testConnection(): bool
    {
        if ($this->useNativeFtp) {
            try {
                $conn = $this->connectNative();
                \ftp_close($conn);
                return true;
            } catch (Exception $e) {
                Log::error("Native FTP Connection Error: " . $e->getMessage());
                return false;
            }
        }

        // cURL Fallback for test connection
        $ch = curl_init();
        $scheme = $this->ssl ? 'ftps' : 'ftp';
        $url = "{$scheme}://{$this->host}:{$this->port}/";

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$this->username}:{$this->password}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FTPLISTONLY => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FTP_USE_EPSV => $this->passive,
        ]);

        $output = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($errno !== 0) {
            Log::error("cURL FTP Connection Error ({$errno}): {$error}");
            return false;
        }

        return true;
    }

    /**
     * Upload a local file to FTP server.
     *
     * @param string $localPath Absolute or relative local file path.
     * @param string $remotePath Remote file path on FTP server.
     * @return bool
     * @throws Exception
     */
    public function uploadFile(string $localPath, string $remotePath): bool
    {
        if (!file_exists($localPath)) {
            throw new Exception("Local file does not exist: {$localPath}");
        }

        if ($this->useNativeFtp) {
            return $this->uploadFileNative($localPath, $remotePath);
        }

        return $this->uploadFileCurl($localPath, $remotePath);
    }

    /**
     * Download a file from FTP server to local path.
     *
     * @param string $remotePath Remote file path on FTP.
     * @param string $localPath Destination path on local system.
     * @return bool
     * @throws Exception
     */
    public function downloadFile(string $remotePath, string $localPath): bool
    {
        $localDir = dirname($localPath);
        if (!is_dir($localDir)) {
            mkdir($localDir, 0755, true);
        }

        if ($this->useNativeFtp) {
            return $this->downloadFileNative($remotePath, $localPath);
        }

        return $this->downloadFileCurl($remotePath, $localPath);
    }

    /**
     * List files in a remote FTP directory.
     *
     * @param string $directory Remote directory path.
     * @return array
     */
    public function listFiles(string $directory = '.'): array
    {
        if ($this->useNativeFtp) {
            try {
                $conn = $this->connectNative();
                $files = @\ftp_nlist($conn, $directory);
                \ftp_close($conn);
                return $files !== false ? $files : [];
            } catch (Exception $e) {
                return [];
            }
        }

        return $this->listFilesCurl($directory);
    }

    /**
     * Recursively scan local project and upload files to FTP server.
     */
    public function uploadDirectoryRecursive(
        string $localDir,
        string $remoteDir,
        array $excludePatterns = [],
        ?callable $progressCallback = null,
        bool $dryRun = false
    ): array {
        $localDir = rtrim(str_replace('\\', '/', realpath($localDir)), '/');
        $remoteDir = '/' . trim(str_replace('\\', '/', $remoteDir), '/');

        if (!is_dir($localDir)) {
            throw new Exception("Local directory does not exist: {$localDir}");
        }

        // Collect all valid files
        $allFiles = [];
        $dirIterator = new \RecursiveDirectoryIterator($localDir, \RecursiveDirectoryIterator::SKIP_DOTS);
        $iterator = new \RecursiveIteratorIterator($dirIterator, \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($iterator as $item) {
            $pathname = str_replace('\\', '/', $item->getPathname());
            $relativePath = ltrim(substr($pathname, strlen($localDir)), '/');

            if ($this->shouldExclude($relativePath, $excludePatterns)) {
                continue;
            }

            if ($item->isFile()) {
                $allFiles[] = [
                    'local' => $pathname,
                    'relative' => $relativePath,
                    'remote' => rtrim($remoteDir, '/') . '/' . $relativePath,
                    'size' => $item->getSize(),
                ];
            }
        }

        if ($dryRun) {
            return [
                'total' => count($allFiles),
                'files' => $allFiles,
                'dry_run' => true,
            ];
        }

        $uploaded = 0;
        $total = count($allFiles);

        foreach ($allFiles as $index => $file) {
            $success = false;
            try {
                $success = $this->uploadFile($file['local'], $file['remote']);
            } catch (Exception $e) {
                Log::warning("FTP Upload failed for {$file['relative']}: " . $e->getMessage());
            }

            if ($success) {
                $uploaded++;
            }

            if (is_callable($progressCallback)) {
                $progressCallback($file['relative'], $index + 1, $total, $success);
            }
        }

        return [
            'total' => $total,
            'uploaded' => $uploaded,
            'files' => $allFiles,
            'dry_run' => false,
        ];
    }

    // --- cURL FTP Engine ---

    protected function uploadFileCurl(string $localPath, string $remotePath): bool
    {
        $fp = fopen($localPath, 'r');
        if (!$fp) {
            throw new Exception("Cannot open local file for reading: {$localPath}");
        }

        $ch = curl_init();
        $scheme = $this->ssl ? 'ftps' : 'ftp';
        $url = "{$scheme}://{$this->host}:{$this->port}/" . ltrim(str_replace('\\', '/', $remotePath), '/');

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$this->username}:{$this->password}",
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $fp,
            CURLOPT_INFILESIZE => filesize($localPath),
            CURLOPT_FTP_CREATE_MISSING_DIRS => 1, // Auto-create missing remote folders!
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FTP_USE_EPSV => $this->passive,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($errno !== 0) {
            throw new Exception("cURL FTP Upload Error ({$errno}): {$error}");
        }

        return true;
    }

    protected function downloadFileCurl(string $remotePath, string $localPath): bool
    {
        $fp = fopen($localPath, 'w+');
        if (!$fp) {
            throw new Exception("Cannot open local destination file for writing: {$localPath}");
        }

        $ch = curl_init();
        $scheme = $this->ssl ? 'ftps' : 'ftp';
        $url = "{$scheme}://{$this->host}:{$this->port}/" . ltrim(str_replace('\\', '/', $remotePath), '/');

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$this->username}:{$this->password}",
            CURLOPT_FILE => $fp,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FTP_USE_EPSV => $this->passive,
        ]);

        curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($errno !== 0) {
            throw new Exception("cURL FTP Download Error ({$errno}): {$error}");
        }

        return true;
    }

    protected function listFilesCurl(string $directory): array
    {
        $ch = curl_init();
        $scheme = $this->ssl ? 'ftps' : 'ftp';
        $dir = rtrim(str_replace('\\', '/', $directory), '/') . '/';
        $url = "{$scheme}://{$this->host}:{$this->port}/" . ltrim($dir, '/');

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_USERPWD => "{$this->username}:{$this->password}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FTPLISTONLY => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FTP_USE_EPSV => $this->passive,
        ]);

        $output = curl_exec($ch);
        curl_close($ch);

        if ($output === false || $output === null) {
            return [];
        }

        $lines = array_filter(array_map('trim', explode("\n", str_replace("\r", "", $output))));
        return array_values($lines);
    }

    // --- Native FTP Engine ---

    protected function connectNative()
    {
        if (!function_exists('ftp_connect')) {
            throw new Exception("Native FTP extension is not installed/enabled in php.ini");
        }

        $conn = $this->ssl && function_exists('ftp_ssl_connect')
            ? @\ftp_ssl_connect($this->host, $this->port, $this->timeout)
            : @\ftp_connect($this->host, $this->port, $this->timeout);

        if (!$conn) {
            throw new Exception("Unable to connect to FTP server: {$this->host}:{$this->port}");
        }

        if (!@\ftp_login($conn, $this->username, $this->password)) {
            \ftp_close($conn);
            throw new Exception("FTP Authentication failed for user: {$this->username}");
        }

        @\ftp_pasv($conn, $this->passive);

        return $conn;
    }

    protected function uploadFileNative(string $localPath, string $remotePath): bool
    {
        $conn = $this->connectNative();
        $dir = dirname($remotePath);
        if ($dir !== '.' && $dir !== '/' && $dir !== '') {
            $this->makeRemoteDirNative($conn, $dir);
        }

        $success = @\ftp_put($conn, $remotePath, $localPath, FTP_BINARY);
        \ftp_close($conn);

        if (!$success) {
            throw new Exception("Failed to upload file {$localPath} to FTP path {$remotePath}");
        }

        return true;
    }

    protected function downloadFileNative(string $remotePath, string $localPath): bool
    {
        $conn = $this->connectNative();
        $success = @\ftp_get($conn, $localPath, $remotePath, FTP_BINARY);
        \ftp_close($conn);

        if (!$success) {
            throw new Exception("Failed to download file from FTP path {$remotePath}");
        }

        return true;
    }

    protected function makeRemoteDirNative($conn, string $dir): void
    {
        $parts = explode('/', trim(str_replace('\\', '/', $dir), '/'));
        $current = '';

        foreach ($parts as $part) {
            if (empty($part)) continue;
            $current .= '/' . $part;
            @\ftp_mkdir($conn, $current);
        }
    }

    protected function shouldExclude(string $relativePath, array $excludePatterns): bool
    {
        $parts = explode('/', $relativePath);

        foreach ($excludePatterns as $pattern) {
            $pattern = trim(str_replace('\\', '/', $pattern), '/');

            if (in_array($pattern, $parts)) {
                return true;
            }

            if (str_starts_with($relativePath, $pattern)) {
                return true;
            }

            if (fnmatch($pattern, $relativePath) || fnmatch($pattern, basename($relativePath))) {
                return true;
            }
        }

        return false;
    }
}
