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

namespace Crest\Project\Exceptions;

/**
 * The `runtime` key of crest.php is not an array.
 */
final class RuntimeNotAnArray extends Exception
{
    public function __construct()
    {
        parent::__construct("'runtime' must be an array, e.g. ['type' => 'docker', 'service' => 'app']");
    }
}
