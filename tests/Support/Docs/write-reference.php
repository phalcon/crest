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
 * `composer docs`: writes the Command reference and the flavor table of
 * docs/index.md from the command definitions.
 */

use Crest\Tests\Support\Docs\CommandReference;

$root = dirname(__DIR__, 3);

require $root . '/vendor/autoload.php';

$updated = (new CommandReference())->write($root . '/docs/index.md');

echo (true === $updated ? 'Updated docs/index.md' : 'docs/index.md is up to date') . "\n";
