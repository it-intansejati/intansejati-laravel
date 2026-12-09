<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Second layer after validation: the file content must match its extension (08 §Proteksi attachment).
 * Executables and archives disguised under an allowed extension are rejected.
 */
final class RfqAttachmentInspector
{
    /**
     * @return array{extension: string, mime: string}|null null when the file is not acceptable
     */
    public static function inspect(UploadedFile $file): ?array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $types = config('rfq.attachments.types', []);
        $path = $file->getRealPath();

        if (! isset($types[$extension]) || $path === false || ! is_readable($path)) {
            return null;
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! in_array($mime, $types[$extension], true)) {
            return null;
        }

        $head = (string) file_get_contents($path, false, null, 0, 8);
        $contentMatches = match ($extension) {
            'pdf' => str_starts_with($head, '%PDF-'),
            'jpg', 'jpeg' => self::imageType($path) === IMAGETYPE_JPEG,
            'png' => self::imageType($path) === IMAGETYPE_PNG,
            'docx' => str_starts_with($head, "PK\x03\x04") && self::zipContains($path, 'word/document.xml'),
            'xlsx' => str_starts_with($head, "PK\x03\x04") && self::zipContains($path, 'xl/workbook.xml'),
            default => false,
        };

        return $contentMatches ? ['extension' => $extension === 'jpeg' ? 'jpg' : $extension, 'mime' => $mime] : null;
    }

    private static function imageType(string $path): ?int
    {
        $info = @getimagesize($path);

        return is_array($info) ? $info[2] : null;
    }

    /**
     * Office Open XML files are ZIP archives; look for the part that identifies the document type.
     */
    private static function zipContains(string $path, string $entry): bool
    {
        if (! class_exists(\ZipArchive::class)) {
            return false;
        }

        $zip = new \ZipArchive;
        if ($zip->open($path, \ZipArchive::RDONLY) !== true) {
            return false;
        }

        $found = $zip->locateName($entry) !== false;
        $zip->close();

        return $found;
    }
}
