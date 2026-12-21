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

namespace Crest\Creation\Exceptions;

use function sprintf;

/**
 * `crest new` cannot read the `new` key of the crest.php that it wrote. The
 * error names the stub that it used.
 */
final class StepsNotRead extends Exception
{
    public function __construct(string $shown, string $file, string $message, string $stub)
    {
        parent::__construct(
            sprintf(
                '%s/%s: %s; the files in %s/ stay; fix %s and run new again with --force',
                $shown,
                $file,
                $message,
                $shown,
                $stub
            )
        );
    }
}
