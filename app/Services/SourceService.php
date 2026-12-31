<?php

namespace App\Services;

use App\Exceptions\SourceException;
use App\Models\Analysis;
use App\Models\Source;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Psr\Http\Message\ResponseInterface;
use ZipArchive;

class SourceService
{
    private const ALLOWED_EXTENSIONS = ['csv', 'xlsx'];

    private const ALLOWED_CONTENT_TYPES = [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/octet-stream',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
    ];

    private Client $http;

    public function __construct(Client $http)
    {
        $this->http = $http;
    }

    protected function maxRows(): int
    {
        return app()->bound('config') ? (int) config('adoublee.max_rows', 5000) : 5000;
    }

    protected function maxColumns(): int
    {
        return app()->bound('config') ? (int) config('adoublee.max_columns', 30) : 30;
    }

    protected function maxSizeBytes(): int
    {
        $kb = app()->bound('config') ? (int) config('adoublee.max_upload_size_kb', 5120) : 5120;

        return $kb * 1024;
    }

    protected function maxXlsxUncompressedBytes(): int
    {
        $mb = app()->bound('config') ? (int) config('adoublee.max_xlsx_uncompressed_mb', 100) : 100;

        return $mb * 1024 * 1024;
    }

    protected function fetchTimeoutSeconds(): int
    {
        return app()->bound('config') ? (int) config('adoublee.source_fetch_timeout_seconds', 10) : 10;
    }

    /**
     * Buat sumber dari berkas unggahan atau tautan.
     */
    public function store(User $user, array $data, ?UploadedFile $file): Source
    {
        if ($file) {
            return $this->createFromFile($user, $file);
        }

        $url = $data['source_url'] ?? null;
        if (! $url) {
            throw new \InvalidArgumentException('File atau source_url harus diisi.');
        }

        return $this->createFromLink($user, $url);
    }

    /**
     * Buat sumber dari berkas yang diunggah.
     */
    public function createFromFile(User $user, UploadedFile $file): Source
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new SourceException('Format tidak didukung. Hanya berkas .csv dan .xlsx yang diperbolehkan.', 'SOURCE_UNSUPPORTED');
        }

        if ($file->getSize() > $this->maxSizeBytes()) {
            $maxMb = max(1, (int) round($this->maxSizeBytes() / 1024 / 1024));
            throw new SourceException("Ukuran berkas maksimal {$maxMb} MB.", 'SOURCE_LIMIT');
        }

        $originalName = $file->getClientOriginalName();
        $safeName = $this->sanitizeFileName($originalName);
        $storagePath = 'sources/users/'.$user->id.'/'.$safeName;

        Storage::disk('private')->put($storagePath, file_get_contents($file->getRealPath()));

        $parsed = $this->parseFile(Storage::disk('private')->path($storagePath), $extension);

        return Source::create([
            'user_id' => $user->id,
            'type' => 'file',
            'name' => pathinfo($originalName, PATHINFO_FILENAME),
            'original_name' => $originalName,
            'storage_path' => $storagePath,
            'source_url' => null,
            'sheet_gid' => null,
            'columns' => $parsed['columns'],
            'row_count' => $parsed['row_count'],
            'status' => 'ready',
        ]);
    }

    /**
     * Buat sumber dari tautan publik.
     */
    public function createFromLink(User $user, string $sourceUrl): Source
    {
        if (! preg_match('/^https:\/\//i', $sourceUrl)) {
            throw new \InvalidArgumentException('Hanya tautan HTTPS yang diperbolehkan.');
        }

        $url = $sourceUrl;
        $sheetGid = null;

        if ($this->isGoogleSheetsUrl($sourceUrl)) {
            $parsed = $this->parseGoogleSheetsUrl($sourceUrl);
            $url = $parsed['exportUrl'];
            $sheetGid = $parsed['gid'] ?? null;
        }

        $contents = $this->fetchWithSsrfGuard($url);
        $extension = $this->detectExtensionFromUrl($sourceUrl, $contents);
        $tempPath = $this->writeTempFile($contents);

        try {
            $parsed = $this->parseFile($tempPath, $extension);
        } finally {
            @unlink($tempPath);
        }

        return Source::create([
            'user_id' => $user->id,
            'type' => 'link',
            'name' => $this->deriveLinkName($sourceUrl),
            'original_name' => null,
            'storage_path' => null,
            'source_url' => $sourceUrl,
            'sheet_gid' => $sheetGid,
            'columns' => $parsed['columns'],
            'row_count' => $parsed['row_count'],
            'status' => 'ready',
        ]);
    }

    /**
     * Ambil detail sumber beserta columns.
     */
    public function detail(Source $source): array
    {
        return [
            'id' => $source->id,
            'type' => $source->type,
            'name' => $source->name,
            'columns' => $source->columns,
            'row_count' => $source->row_count,
            'status' => $source->status,
        ];
    }

    /**
     * Ubah nama sumber.
     */
    public function rename(Source $source, string $name): void
    {
        $source->update(['name' => $name]);
    }

    /**
     * Hapus sumber. Lempar jika ada analisis antre atau diproses.
     *
     * @throws \RuntimeException
     */
    public function destroy(Source $source): void
    {
        $hasQueued = Analysis::where('source_id', $source->id)->queuedOrProcessing()->exists();
        if ($hasQueued) {
            throw new \RuntimeException('Tidak dapat menghapus sumber karena masih ada analisis dengan status antre atau diproses.');
        }

        if ($source->storage_path) {
            Storage::disk('private')->delete($source->storage_path);
        }

        $source->delete();
    }

    /**
     * Parsing berkas CSV/XLSX ke dalam columns dan row_count.
     */
    protected function parseFile(string $path, string $extension): array
    {
        $rows = $this->readRows($path, $extension);

        if (count($rows) < 2) {
            throw new SourceException('Berkas harus memiliki minimal satu baris header dan satu baris data.', 'VALIDATION_FAILED');
        }

        $columns = array_map(fn ($c) => (string) $c, $rows[0] ?? []);
        if (count($columns) > $this->maxColumns()) {
            throw new SourceException('Maksimal '.$this->maxColumns().' kolom. Ditemukan '.count($columns).' kolom.', 'SOURCE_LIMIT');
        }

        $dataRowCount = count($rows) - 1;

        return ['columns' => $columns, 'row_count' => $dataRowCount];
    }

    /**
     * Baca seluruh baris dari berkas CSV/XLSX (baris pertama adalah header).
     * Hentikan saat melebihi batas baris.
     *
     * @return array<int, array<int,string>>
     */
    public function readRows(string $path, string $extension): array
    {
        if ($extension === 'csv') {
            return $this->readRowsCsv($path);
        }

        return $this->readRowsXlsx($path);
    }

    protected function readRowsCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new \RuntimeException('Tidak dapat membuka berkas CSV.');
        }

        try {
            $rows = [];
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = array_map(fn ($c) => $c !== null ? (string) $c : '', $row);
                if (count($rows) > $this->maxRows() + 1) {
                    throw new SourceException('Maksimal '.$this->maxRows().' baris. Melebihi batas.', 'SOURCE_LIMIT');
                }
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    protected function readRowsXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Tidak dapat membuka berkas XLSX.');
        }

        try {
            $uncompressedSize = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (is_array($stat)) {
                    $uncompressedSize += (int) ($stat['size'] ?? 0);
                    if ($uncompressedSize > $this->maxXlsxUncompressedBytes()) {
                        $maxMb = max(1, (int) round($this->maxXlsxUncompressedBytes() / 1024 / 1024));
                        throw new SourceException("Ukuran isi XLSX tidak terkompresi maksimal {$maxMb} MB.", 'SOURCE_LIMIT');
                    }
                }
            }

            $sheetXml = $this->getFirstSheetXml($zip);
            $sharedStrings = $this->readSharedStrings($zip);

            $rows = [];
            if (preg_match_all('/<row[^>]*>(.*?)<\/row>/s', $sheetXml, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $cells = [];
                    $maxIndex = -1;
                    preg_match_all('/<c[^>]*r="([^"]+)"[^>]*>(.*?)<\/c>/s', $match[1], $cellMatches, PREG_SET_ORDER);
                    foreach ($cellMatches as $cell) {
                        $colIndex = $this->columnLetterToIndex($cell[1]);
                        $cells[$colIndex] = $this->cellValue($cell[0], $sharedStrings);
                        if ($colIndex > $maxIndex) {
                            $maxIndex = $colIndex;
                        }
                    }

                    $row = [];
                    for ($i = 0; $i <= $maxIndex; $i++) {
                        $row[] = $cells[$i] ?? '';
                    }
                    $rows[] = $row;
                    if (count($rows) > $this->maxRows() + 1) {
                        throw new SourceException('Maksimal '.$this->maxRows().' baris. Melebihi batas.', 'SOURCE_LIMIT');
                    }
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    protected function columnLetterToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Za-z]+)/', $cellRef, $m)) {
            return 0;
        }

        $letters = strtoupper($m[1]);
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * Ambil XML lembar kerja pertama dari paket XLSX.
     */
    protected function getFirstSheetXml(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml') ?: '';
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels') ?: '';

        $sheetId = null;
        if (preg_match('/<sheet[^>]*name="([^"]+)"[^>]*r:id="(rId\d+)"[^>]*>/i', $workbook, $m)) {
            $sheetId = $m[2];
        }

        $target = 'xl/worksheets/sheet1.xml';
        if ($sheetId && preg_match('/<Relationship[^>]*Id="'.$sheetId.'"[^>]*Target="([^"]+)"/i', $rels, $m)) {
            $target = 'xl/'.ltrim($m[1], '/');
        }

        return $zip->getFromName($target) ?: '';
    }

    protected function readSharedStrings(ZipArchive $zip): array
    {
        $content = $zip->getFromName('xl/sharedStrings.xml') ?: '';
        $strings = [];
        if (preg_match_all('/<si>(.*?)<\/si>/s', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                if (preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $match[1], $tMatches)) {
                    $combined = implode('', $tMatches[1]);
                    $strings[] = html_entity_decode($combined, ENT_QUOTES | ENT_XML1, 'UTF-8');
                } else {
                    $strings[] = '';
                }
            }
        }

        return $strings;
    }

    protected function cellValue(string $cellXml, array $sharedStrings): string
    {
        $type = 'inline';
        if (preg_match('/t="([^"]+)"/', $cellXml, $t)) {
            $type = $t[1];
        }

        if (preg_match('/<v>(.*?)<\/v>/s', $cellXml, $v)) {
            $value = $v[1];
            if ($type === 's') {
                $index = (int) $value;

                return $sharedStrings[$index] ?? '';
            }

            return $value;
        }

        if ($type === 'inlineStr' && preg_match_all('/<t[^>]*>(.*?)<\/t>/s', $cellXml, $tMatches)) {
            return html_entity_decode(implode('', $tMatches[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
        }

        return '';
    }

    /**
     * Unduh konten tautan dengan perlindungan SSRF.
     */
    public function fetchWithSsrfGuard(string $url): string
    {
        $maxSize = $this->maxSizeBytes();
        $maxMb = max(1, (int) round($maxSize / 1024 / 1024));
        $maxRedirects = 3;
        $currentUrl = $url;

        try {
            for ($hop = 0; $hop <= $maxRedirects; $hop++) {
                $this->ensureSsrfSafe($currentUrl);
                $this->ensureNotGoogleLoginUrl($currentUrl);

                $response = $this->http->request('GET', $currentUrl, [
                    'allow_redirects' => false,
                    'timeout' => $this->fetchTimeoutSeconds(),
                    'on_headers' => function (ResponseInterface $response) use ($currentUrl) {
                        $this->ensureSsrfSafe($currentUrl);
                        $this->enforceContentLength($response);
                    },
                ]);

                $status = $response->getStatusCode();
                if ($status >= 300 && $status < 400 && $response->hasHeader('Location')) {
                    if ($hop === $maxRedirects) {
                        throw new SourceException('Terlalu banyak redirect (maksimal 3).', 'SOURCE_NOT_PUBLIC');
                    }

                    $nextUrl = $response->getHeaderLine('Location');
                    $currentUrl = $this->resolveRedirectTarget($currentUrl, $nextUrl);
                    $this->ensureNotGoogleLoginUrl($currentUrl);

                    continue;
                }

                if ($status === 401 || $status === 403) {
                    throw new SourceException('Spreadsheet tidak publik. Ubah akses ke Siapa saja yang memiliki link.', 'SOURCE_NOT_PUBLIC');
                }

                $this->enforceAllowedContentType($response);

                $body = $response->getBody();
                $body->rewind();
                $readSoFar = 0;
                $data = '';
                while (! $body->eof()) {
                    $chunk = $body->read(8192);
                    $readSoFar += strlen($chunk);
                    if ($readSoFar > $maxSize) {
                        throw new SourceException("Ukuran respons melebihi {$maxMb} MB batas baca.", 'SOURCE_LIMIT');
                    }
                    $data .= $chunk;
                }

                $this->rejectHtmlBody($data);

                return $data;
            }

            throw new SourceException('Terlalu banyak redirect (maksimal 3).', 'SOURCE_NOT_PUBLIC');
        } catch (RequestException $e) {
            throw new SourceException('Gagal mengunduh tautan: '.$e->getMessage(), 'SOURCE_NOT_PUBLIC');
        }
    }

    protected function ensureNotGoogleLoginUrl(string $url): void
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === 'accounts.google.com' || str_ends_with($host, '.accounts.google.com')) {
            throw new SourceException('Spreadsheet tidak publik. Ubah akses ke Siapa saja yang memiliki link.', 'SOURCE_NOT_PUBLIC');
        }
    }

    protected function enforceAllowedContentType(ResponseInterface $response): void
    {
        $raw = trim($response->getHeaderLine('Content-Type'));
        if ($raw === '') {
            return;
        }

        $mime = strtolower(trim(explode(';', $raw, 2)[0]));
        if ($mime === 'text/html' || $mime === 'application/xhtml+xml') {
            throw new SourceException('Spreadsheet tidak publik. Ubah akses ke Siapa saja yang memiliki link.', 'SOURCE_NOT_PUBLIC');
        }

        if (! in_array($mime, self::ALLOWED_CONTENT_TYPES, true)) {
            throw new SourceException('Format tidak didukung.', 'SOURCE_UNSUPPORTED');
        }
    }

    protected function rejectHtmlBody(string $data): void
    {
        $prefix = strtolower(substr(ltrim($data), 0, 16));
        if (str_starts_with($prefix, '<!doctype') || str_starts_with($prefix, '<html')) {
            throw new SourceException('Spreadsheet tidak publik. Ubah akses ke Siapa saja yang memiliki link.', 'SOURCE_NOT_PUBLIC');
        }
    }

    protected function resolveRedirectTarget(string $base, string $target): string
    {
        if (parse_url($target, PHP_URL_SCHEME) === null) {
            $parts = parse_url($base);
            $scheme = $parts['scheme'] ?? 'https';
            $host = $parts['host'] ?? '';
            if (str_starts_with($target, '//')) {
                return $scheme.':'.$target;
            }
            $path = $parts['path'] ?? '/';
            $dir = dirname($path);

            return $scheme.'://'.$host.rtrim($dir, '/').'/'.ltrim($target, '/');
        }

        return $target;
    }

    public function ensureSsrfSafe(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme !== 'https') {
            throw new \RuntimeException('Skema HTTP tidak diperbolehkan (SSRF protection).');
        }

        $host = trim($parts['host'] ?? '', '[]');
        if ($host === '') {
            throw new \RuntimeException('Host tidak valid.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $ips = gethostbynamel($host);
            if ($ips === false || count($ips) === 0) {
                throw new \RuntimeException('Tidak dapat resolve host.');
            }
        }

        foreach ($ips as $ip) {
            if ($this->isBlockedIp($ip) || (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) && $this->isBlockedIpV6($ip))) {
                throw new \RuntimeException('Tujuan alamat IP pribadi/loopback tidak diperbolehkan (SSRF protection).');
            }
        }
    }

    protected function isBlockedIp(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        $ipLong = ip2long($ip);

        $blocks = [
            ['10.0.0.0', '10.255.255.255'],
            ['172.16.0.0', '172.31.255.255'],
            ['192.168.0.0', '192.168.255.255'],
            ['127.0.0.0', '127.255.255.255'],
            ['169.254.0.0', '169.254.255.255'],
            ['0.0.0.0', '0.255.255.255'],
            ['100.64.0.0', '100.127.255.255'],
            ['192.0.0.0', '192.0.0.255'],
            ['192.0.2.0', '192.0.2.255'],
            ['192.88.99.0', '192.88.99.255'],
            ['198.18.0.0', '198.19.255.255'],
            ['198.51.100.0', '198.51.100.255'],
            ['203.0.113.0', '203.0.113.255'],
            ['224.0.0.0', '239.255.255.255'],
            ['240.0.0.0', '255.255.255.255'],
        ];

        foreach ($blocks as [$start, $end]) {
            if ($ipLong >= ip2long($start) && $ipLong <= ip2long($end)) {
                return true;
            }
        }

        return false;
    }

    protected function isBlockedIpV6(string $ip): bool
    {
        $packed = @inet_pton(strtolower($ip));
        if ($packed === false || strlen($packed) !== 16) {
            return true;
        }

        // Unspecified (::) and loopback (::1)
        if ($packed === str_repeat("\x00", 16) || $packed === str_repeat("\x00", 15)."\x01") {
            return true;
        }

        // IPv4-mapped IPv6 (::ffff:0:0/96)
        if (str_starts_with($packed, str_repeat("\x00", 10)."\xff\xff")) {
            $ipv4 = inet_ntop(substr($packed, 12, 4));

            return $ipv4 === false || $this->isBlockedIp($ipv4);
        }

        $firstByte = ord($packed[0]);
        $secondByte = ord($packed[1]);

        // Unique local address (fc00::/7)
        if (($firstByte & 0xFE) === 0xFC) {
            return true;
        }

        // Link-local (fe80::/10)
        if ($firstByte === 0xFE && ($secondByte & 0xC0) === 0x80) {
            return true;
        }

        // Multicast (ff00::/8)
        return $firstByte === 0xFF;
    }

    protected function enforceContentLength(ResponseInterface $response): void
    {
        $length = $response->getHeaderLine('Content-Length');
        if ($length !== '' && (int) $length > $this->maxSizeBytes()) {
            $maxMb = max(1, (int) round($this->maxSizeBytes() / 1024 / 1024));
            throw new SourceException("Ukuran respons melebihi {$maxMb} MB.", 'SOURCE_LIMIT');
        }
    }

    public function resolveDownloadUrl(string $sourceUrl, ?string $sheetGid = null): string
    {
        if (! $this->isGoogleSheetsUrl($sourceUrl)) {
            return $sourceUrl;
        }

        $parsed = $this->parseGoogleSheetsUrl($sourceUrl);
        $exportUrl = $parsed['exportUrl'];
        if ($parsed['gid'] === null && $sheetGid !== null && $sheetGid !== '') {
            $exportUrl .= '&gid='.$sheetGid;
        }

        return $exportUrl;
    }

    protected function isGoogleSheetsUrl(string $url): bool
    {
        return str_contains($url, 'docs.google.com/spreadsheets');
    }

    protected function parseGoogleSheetsUrl(string $url): array
    {
        $gid = null;
        if (preg_match('/[?&]gid=(\d+)/', $url, $m)) {
            $gid = $m[1];
        } elseif (preg_match('/#gid=(\d+)/', $url, $m)) {
            $gid = $m[1];
        }

        if (! preg_match('/spreadsheets\/d\/([a-zA-Z0-9_-]+)/', $url, $m)) {
            throw new \InvalidArgumentException('ID Google Spreadsheet tidak dapat diekstrak dari URL.');
        }

        $spreadsheetId = $m[1];
        $exportUrl =
        'https://docs.google.com/spreadsheets/d/'.$spreadsheetId.'/export?format=csv';

        if ($gid !== null) {
            $exportUrl .= '&gid='.$gid;
        }

        return ['exportUrl' => $exportUrl, 'gid' => $gid];
    }

    public function detectExtensionFromUrl(string $url, string $contents): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === 'csv' || $ext === 'xlsx') {
            return $ext;
        }

        // Deteksi berdasarkan konten.
        if (substr($contents, 0, 2) === 'PK') {
            return 'xlsx';
        }

        return 'csv';
    }

    public function writeTempFile(string $contents, ?string $preferredDir = null): string
    {
        $useDir = $preferredDir ?? storage_path('app/private/tmp');
        if (! is_dir($useDir)) {
            @mkdir($useDir, 0755, true);
        }

        $fallbackDir = sys_get_temp_dir();
        if (! is_dir($useDir) || ! is_writable($useDir)) {
            $useDir = $fallbackDir;
        }

        $temp = @tempnam($useDir, 'adoublee_source_');
        if ($temp === false && $useDir !== $fallbackDir) {
            $temp = @tempnam($fallbackDir, 'adoublee_source_');
        }
        if ($temp === false) {
            throw new \RuntimeException('Gagal membuat berkas temp.');
        }

        if (file_put_contents($temp, $contents) === false) {
            @unlink($temp);
            throw new \RuntimeException('Gagal menulis berkas temp.');
        }

        return $temp;
    }

    protected function deriveLinkName(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '/';
        $name = basename($path);
        if ($name === '' || $name === '/') {
            $name = 'sumber-tautan';
        }

        return pathinfo($name, PATHINFO_FILENAME) ?: 'sumber-tautan';
    }

    protected function sanitizeFileName(string $name): string
    {
        $name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);

        return Str::random(12).'_'.$name;
    }
}
