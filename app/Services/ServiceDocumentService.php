<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\ServiceRequestDocument;
use finfo;
use Throwable;

final class ServiceDocumentService
{
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_FILES = 5;
    private const RELATIVE_DIR = 'storage/service-requests';

    private const ALLOWED = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/csv' => 'csv',
    ];

    /**
     * @param array<string, mixed> $files $_FILES entry for `documents[]`
     * @return array{ok: bool, saved: int, errors: array<int, string>}
     */
    public static function store(int $requestId, int $userId, string $role, array $files): array
    {
        $normalized = self::normalize($files);
        if ($normalized === []) {
            return ['ok' => false, 'saved' => 0, 'errors' => ['Choose at least one document to upload.']];
        }

        $directory = APP_ROOT . '/' . self::RELATIVE_DIR;
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['ok' => false, 'saved' => 0, 'errors' => ['Document storage is not available. Contact the firm by email.']];
        }

        $saved = 0;
        $errors = [];
        foreach (array_slice($normalized, 0, self::MAX_FILES) as $file) {
            $error = self::validate($file);
            if ($error !== null) {
                $errors[] = $error;
                continue;
            }

            $tmp = (string) $file['tmp_name'];
            $original = self::cleanName((string) $file['name']);
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
            $extension = self::ALLOWED[$mime] ?? null;
            if ($extension === null) {
                $errors[] = $original . ': use a PDF, Word, Excel, PNG, JPG, TXT or CSV file.';
                continue;
            }

            $stored = 'sr' . $requestId . '-' . bin2hex(random_bytes(12)) . '.' . $extension;
            $target = $directory . '/' . $stored;
            if (!@move_uploaded_file($tmp, $target)) {
                $errors[] = $original . ': the file could not be saved. Please try again.';
                continue;
            }
            @chmod($target, 0644);

            try {
                ServiceRequestDocument::create(
                    $requestId,
                    $userId,
                    $role,
                    $original,
                    $stored,
                    $mime,
                    (int) $file['size']
                );
                $saved++;
            } catch (Throwable $exception) {
                @unlink($target);
                error_log('Request document save failed: ' . $exception->getMessage());
                $errors[] = $original . ': the document could not be recorded.';
            }
        }

        if (count($normalized) > self::MAX_FILES) {
            $errors[] = 'Only the first ' . self::MAX_FILES . ' documents were processed.';
        }

        return ['ok' => $saved > 0, 'saved' => $saved, 'errors' => $errors];
    }

    public static function absolutePath(string $storedName): ?string
    {
        if (preg_match('/^sr\d+-[a-f0-9]{24}\.[a-z0-9]{2,5}$/', $storedName) !== 1) {
            return null;
        }
        $directory = realpath(APP_ROOT . '/' . self::RELATIVE_DIR);
        $file = realpath(APP_ROOT . '/' . self::RELATIVE_DIR . '/' . $storedName);
        if ($directory === false || $file === false || !is_file($file)) {
            return null;
        }
        return str_starts_with($file, $directory . DIRECTORY_SEPARATOR) ? $file : null;
    }

    /**
     * @param array<string, mixed> $file
     * @return array<int, array<string, mixed>>
     */
    private static function normalize(array $file): array
    {
        if (!isset($file['name'])) {
            return [];
        }
        if (!is_array($file['name'])) {
            return [['name' => $file['name'], 'type' => $file['type'] ?? '', 'tmp_name' => $file['tmp_name'] ?? '', 'error' => $file['error'] ?? UPLOAD_ERR_NO_FILE, 'size' => $file['size'] ?? 0]];
        }

        $files = [];
        foreach ($file['name'] as $index => $name) {
            if ((int) ($file['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $name,
                'type' => $file['type'][$index] ?? '',
                'tmp_name' => $file['tmp_name'][$index] ?? '',
                'error' => $file['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $file['size'][$index] ?? 0,
            ];
        }
        return $files;
    }

    /**
     * @param array<string, mixed> $file
     */
    private static function validate(array $file): ?string
    {
        $name = self::cleanName((string) ($file['name'] ?? 'Document'));
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $name . ': the file is too large. Use a file up to 10 MB.',
                UPLOAD_ERR_PARTIAL => $name . ': the upload was interrupted. Please try again.',
                default => $name . ': the file could not be uploaded.',
            };
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return $name . ': the upload could not be verified.';
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return $name . ': the file is empty.';
        }
        if ($size > self::MAX_BYTES) {
            return $name . ': the file is too large. Use a file up to 10 MB.';
        }
        return null;
    }

    private static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?? 'Document';
        return mb_substr(trim($name), 0, 180) ?: 'Document';
    }
}
