<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * PHP drops a file bigger than php.ini's upload_max_filesize before Laravel
 * sees it, so validation would only say "no file selected". Spot that and say
 * what really happened.
 */
class ServerUploadLimit
{
    /** Bytes PHP accepts for one file (the smaller of the two ini limits). */
    public static function bytes(): int
    {
        return min(self::toBytes(ini_get('upload_max_filesize')), self::toBytes(ini_get('post_max_size')));
    }

    public static function label(): string
    {
        return round(self::bytes() / 1048576).' MB';
    }

    public static function rejectOversizedFiles(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $files = $request->files->get($field);

            foreach (is_array($files) ? $files : [$files] as $file) {
                if ($file && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    throw ValidationException::withMessages([
                        $field => '"'.$file->getClientOriginalName().'" is larger than this server accepts ('.self::label().' per file).',
                    ]);
                }

                if ($file && ! in_array($file->getError(), [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
                    throw ValidationException::withMessages([
                        $field => '"'.$file->getClientOriginalName().'" did not upload completely. Please try again.',
                    ]);
                }
            }
        }
    }

    private static function toBytes(string|false $value): int
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '-1' || $value === '0') {
            return PHP_INT_MAX;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
