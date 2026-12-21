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
 * Sets the values of a new project after `composer create-project` of a
 * crest skeleton (#31). Composer runs it in the project root, with the PHP of
 * the host, after the install (post-create-project-cmd).
 *
 * The result is the project of `crest new <folder name>`, with the PHP of the
 * host in the Dockerfile (the host installed vendor/) and the host user in
 * .env. The script then deletes itself. It uses no package, so it runs also
 * when the install failed in part.
 */

$root = (string) getcwd();
$name = basename($root);
$fail = static function (string $message, int $status = 1): never {
    fwrite(STDERR, 'crest-skeleton.php: ' . $message . PHP_EOL);
    exit($status);
};

// The rule of `crest new` (ProjectName::PATTERN). The name is also the docker
// container prefix.
if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*\z/', $name)) {
    $fail(
        "'" . $name . "' is not a valid project name: use letters, digits, '-' and '_', with a letter or digit first;"
        . " rename the folder, then run 'php crest-skeleton.php' in it"
    );
}

$read = static function (string $file): array {
    $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

    return is_array($data) ? $data : [];
};

$composerFile = $root . '/composer.json';
$package      = $read($composerFile)['name'] ?? null;

if (false === is_string($package)) {
    $fail('composer.json has no package name');
}

// The name of the skeleton is in the files where `crest new` writes the
// project name. Not in vendor/ and composer.lock: composer wrote them.
$old  = basename($package);
$skip = [];
foreach (['.git', 'composer.lock', 'crest-skeleton.php', 'vendor'] as $path) {
    $skip[] = $root . DIRECTORY_SEPARATOR . $path;
}

if ($old !== $name) {
    $files = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $entry): bool => false === in_array($entry->getPathname(), $skip, true)
        )
    );

    foreach ($files as $entry) {
        if (false === $entry instanceof SplFileInfo || false === $entry->isFile()) {
            continue;
        }

        $text = (string) file_get_contents($entry->getPathname());

        if (true === str_contains($text, $old)) {
            file_put_contents($entry->getPathname(), str_replace($old, $name, $text));
        }
    }
}

// The keys of the package: the new project does not have them, as with
// `crest new`.
$composer = $read($composerFile);
unset($composer['name'], $composer['description'], $composer['license'], $composer['scripts']);
file_put_contents(
    $composerFile,
    json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
    . "\n"
);

$replace = static function (string $file, string $pattern, string $line): void {
    if (true === is_file($file)) {
        file_put_contents($file, (string) preg_replace($pattern, $line, (string) file_get_contents($file)));
    }
};

// The container runs the PHP that installed vendor/.
$replace(
    $root . '/resources/docker/Dockerfile',
    '/^ARG PHP_VERSION=.*$/m',
    'ARG PHP_VERSION=' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION
);

// The files that the container writes belong to the host user, as with
// setup.sh. Rootless docker maps root in the container to that user.
if (true === function_exists('posix_getuid') && true === function_exists('posix_getgid')) {
    $uid     = posix_getuid();
    $gid     = posix_getgid();
    $options = shell_exec("docker info --format '{{.SecurityOptions}}' 2>/dev/null");

    if (true === is_string($options) && true === str_contains($options, 'rootless')) {
        $uid = 0;
        $gid = 0;
    }

    $replace($root . '/.env', '/^UID=.*$/m', 'UID=' . $uid);
    $replace($root . '/.env', '/^GID=.*$/m', 'GID=' . $gid);
}

// A zip from GitHub can lose the execute bit of the launcher.
if (true === is_file($root . '/crest')) {
    chmod($root . '/crest', 0o755);
}

// Before the lock step: when it fails, the project has all its values, and
// no half-run script stays.
unlink(__FILE__);

// The name of composer.json is in the content hash of composer.lock. With
// `create-project --no-install`, there is no composer.lock.
// `--lock` keeps the versions. `--no-install` keeps the vendor/ of the
// create-project of the user (`--no-dev` too). `--ignore-platform-reqs`: the
// create-project checked the host, or the user told it not to.
if (true === is_file($root . '/composer.lock')) {
    $composerBinary = getenv('COMPOSER_BINARY');
    $update         = ['update', '--lock', '--no-install', '--ignore-platform-reqs'];
    $command        = 'composer ' . implode(' ', $update);

    if (false === $composerBinary || '' === $composerBinary) {
        echo 'Run: ', $command, PHP_EOL;
    } else {
        $process = proc_open(
            [PHP_BINARY, $composerBinary, ...$update, '--no-interaction'],
            [0 => STDIN, 1 => STDOUT, 2 => STDERR],
            $pipes
        );
        $status  = false === $process ? 1 : proc_close($process);

        if (0 !== $status) {
            $fail("'" . $command . "' failed; run it in " . $name, $status);
        }
    }
}

echo 'Next: cd ', $name, ' && ./crest up', PHP_EOL;
