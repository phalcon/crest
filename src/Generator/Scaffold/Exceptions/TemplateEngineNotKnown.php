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

namespace Crest\Generator\Scaffold\Exceptions;

use function sprintf;

/**
 * The `templateEngine` of crest.php is not phtml or volt (#85).
 */
final class TemplateEngineNotKnown extends Exception
{
    public function __construct(string $engine)
    {
        parent::__construct(
            sprintf("unknown templateEngine '%s' in crest.php; expected phtml or volt", $engine)
        );
    }
}
