<?php

use Tests\TestCase;

if (! class_exists(TestCase::class)) {
    require_once __DIR__.'/TestCase.php';
}

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/** Crea un directorio temporal aislado para una prueba. */
function makeTempDir(string $prefix = 'mk4u_cache_'): string
{
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.bin2hex(random_bytes(6));
    mkdir($dir, 0777, true);

    return $dir;
}

/** Elimina recursivamente un directorio temporal. */
function purgeTempDir(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $path = $dir.DIRECTORY_SEPARATOR.$entry;
        if (is_dir($path)) {
            purgeTempDir($path);
            rmdir($path);
        } else {
            unlink($path);
        }
    }

    rmdir($dir);
}
