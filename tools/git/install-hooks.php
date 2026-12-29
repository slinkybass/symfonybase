<?php

/**
 * Copies the VERSION pre-commit hook into .git/hooks when this is a git checkout.
 *
 * Marker: symfonybase-base-version
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$gitDir = $root.'/.git';
if (is_file($gitDir)) {
    $pointer = trim((string) file_get_contents($gitDir));
    if (str_starts_with($pointer, 'gitdir:')) {
        $gitDir = trim(substr($pointer, 7));
        if (!str_starts_with($gitDir, '/')) {
            $gitDir = $root.'/'.$gitDir;
        }
    }
}
if (!is_dir($gitDir)) {
    exit(0);
}

$source = $root.'/tools/git/pre-commit';
$target = $gitDir.'/hooks/pre-commit';
if (!is_readable($source)) {
    fwrite(STDERR, "Missing tools/git/pre-commit\n");
    exit(1);
}

if (is_file($target)) {
    $existing = (string) file_get_contents($target);
    if (!str_contains($existing, 'symfonybase-base-version') && !is_link($target)) {
        fwrite(STDERR, "Skipping git hook install: .git/hooks/pre-commit already exists.\n");
        exit(0);
    }
}

if (!is_dir($gitDir.'/hooks') && !mkdir($gitDir.'/hooks', 0775, true) && !is_dir($gitDir.'/hooks')) {
    fwrite(STDERR, "Cannot create .git/hooks\n");
    exit(1);
}

if (!copy($source, $target)) {
    fwrite(STDERR, "Cannot install .git/hooks/pre-commit\n");
    exit(1);
}
chmod($target, 0755);
