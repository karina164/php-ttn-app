<?php

declare(strict_types=1);

/**
 * src/ lives in the same directory as this file.
 * bootstrap.php is always deployed inside src/.
 */
function app_src_path(string $file = ''): string
{
    $base = __DIR__;

    return $file === '' ? $base : $base . '/' . $file;
}
