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
 * `composer docs`: writes the flavor table of introduction.mdx and the
 * Command reference of commands.mdx, in the newest version folder of the
 * documentation site, from the command definitions.
 */

use Crest\Tests\Support\Docs\CommandReference;

$root = dirname(__DIR__, 3);

require $root . '/vendor/autoload.php';

$content = $root . '/docs/src/content';
$version = CommandReference::newestVersion($content);
$folder  = 'docs/src/content/docs-' . $version;
$updated = (new CommandReference($version))->write($root . '/' . $folder);

echo (true === $updated ? 'Updated ' . $folder : $folder . ' is up to date') . "\n";
