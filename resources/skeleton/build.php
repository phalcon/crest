<?php

/**
 * This file is part of the Phalcon Crest.
 *
 * (c) Phalcon Team <team@phalcon.io>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

/**
 * Makes the skeleton of a flavor for `composer create-project` (#31, #185):
 *
 *     php resources/skeleton/build.php <mvc|adr|cli> <directory>
 *
 * The skeleton is the output of the `crest new` of this checkout, in
 * <directory>/crest-skeleton-<flavor>. It gets the keys of a package in
 * composer.json, and crest-skeleton.php, which sets the values of the new
 * project after `composer create-project`. The release workflow runs this
 * script. Nobody edits a skeleton by hand.
 */

$labels = ['adr' => 'ADR', 'cli' => 'CLI', 'mvc' => 'MVC'];

if (3 !== count($argv)) {
    fwrite(STDERR, 'usage: build.php <mvc|adr|cli> <directory>' . PHP_EOL);
    exit(1);
}

[, $flavor, $directory] = $argv;

if (false === isset($labels[$flavor])) {
    fwrite(STDERR, 'build.php: the flavor must be mvc, adr or cli' . PHP_EOL);
    exit(1);
}

$name    = 'crest-skeleton-' . $flavor;
$process = proc_open(
    [
        PHP_BINARY,
        dirname(__DIR__, 2) . '/bin/crest',
        'new',
        $name,
        '--flavor=' . $flavor,
        '--phalcon=v6',
        '--php=8.2',
        '--no-interaction',
        '--directory=' . $directory,
    ],
    [0 => STDIN, 1 => STDOUT, 2 => STDERR],
    $pipes
);

if (false === $process) {
    fwrite(STDERR, 'build.php: could not start crest new' . PHP_EOL);
    exit(1);
}

$status = proc_close($process);

if (0 !== $status) {
    exit($status);
}

$skeleton = $directory . '/' . $name;
$file     = $skeleton . '/composer.json';
$composer = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

if (false === is_array($composer)) {
    fwrite(STDERR, 'build.php: ' . $file . ' is not a JSON object' . PHP_EOL);
    exit(1);
}

// The keys of a package come first, as composer init writes them. The new
// project does not keep them: crest-skeleton.php removes them.
$composer = [
    'name'        => 'phalcon/' . $name,
    'description' => 'A Phalcon ' . $labels[$flavor] . ' project, made by crest new.',
    'license'     => 'BSD-3-Clause',
    ...$composer,
    'scripts'     => ['post-create-project-cmd' => ['@php crest-skeleton.php']],
];

file_put_contents(
    $file,
    json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
    . "\n"
);
copy(__DIR__ . '/crest-skeleton.php', $skeleton . '/crest-skeleton.php');
