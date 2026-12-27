<?php

// The Windows PHP we bundle is built without the "fileinfo" extension, which Laravel uses to find
// out what an uploaded file really is. This covers the file types the app accepts. It looks at the
// file's contents, never its name. Loaded by php.ini (auto_prepend_file) in the Windows app only.

if (! class_exists('finfo', false)) {
    defined('FILEINFO_NONE') || define('FILEINFO_NONE', 0);
    defined('FILEINFO_MIME_TYPE') || define('FILEINFO_MIME_TYPE', 16);
    defined('FILEINFO_MIME') || define('FILEINFO_MIME', 1040);
    defined('FILEINFO_EXTENSION') || define('FILEINFO_EXTENSION', 16777216);

    class finfo
    {
        public function __construct(int $flags = 0, ?string $magicDatabase = null) {}

        public function file(string $filename, int $flags = 0, $context = null): string|false
        {
            $start = @file_get_contents($filename, false, null, 0, 4096);

            // An Excel file is a zip with a workbook inside.
            if ($start !== false && str_starts_with($start, "PK\x03\x04")) {
                $zip = new ZipArchive;
                if ($zip->open($filename, ZipArchive::RDONLY) === true && $zip->locateName('xl/workbook.xml') !== false) {
                    return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                }
            }

            return $start === false ? false : $this->buffer($start);
        }

        public function buffer(string $string, int $flags = 0, $context = null): string|false
        {
            return match (true) {
                $string === '' => 'application/x-empty',
                str_starts_with($string, "\xFF\xD8\xFF") => 'image/jpeg',
                str_starts_with($string, "\x89PNG\r\n\x1A\n") => 'image/png',
                str_starts_with($string, 'GIF8') => 'image/gif',
                str_starts_with($string, 'RIFF') && substr($string, 8, 4) === 'WEBP' => 'image/webp',
                in_array(substr($string, 4, 8), ['ftypheic', 'ftypheix', 'ftypmif1', 'ftypmsf1'], true) => 'image/heic', // iPhone photos
                str_starts_with($string, "PK\x03\x04") => 'application/zip',
                str_starts_with($string, "\xD0\xCF\x11\xE0") => 'application/vnd.ms-excel',
                ! str_contains($string, "\0") => 'text/plain',
                default => 'application/octet-stream',
            };
        }
    }

    function finfo_open(int $flags = 0, ?string $magicDatabase = null): finfo|false
    {
        return new finfo($flags, $magicDatabase);
    }

    function finfo_file(finfo $finfo, string $filename, int $flags = 0, $context = null): string|false
    {
        return $finfo->file($filename, $flags, $context);
    }

    function finfo_buffer(finfo $finfo, string $string, int $flags = 0, $context = null): string|false
    {
        return $finfo->buffer($string, $flags, $context);
    }

    function finfo_close(finfo $finfo): bool
    {
        return true;
    }
}

// This PHP also lacks mb_split(), which Laravel uses to cut text at spaces.
if (! function_exists('mb_split')) {
    function mb_split(string $pattern, string $string, int $limit = -1): array|false
    {
        return preg_split('/'.str_replace('/', '\/', $pattern).'/u', $string, $limit);
    }
}
