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

use function implode;
use function sprintf;

/**
 * The given template engine is not an engine of the flavor.
 */
final class UnknownTemplateEngine extends Exception
{
    /**
     * @param list<string> $names The engines of the flavor
     */
    public function __construct(string $engine, array $names)
    {
        parent::__construct(sprintf("unknown template engine '%s'; expected %s", $engine, implode(' or ', $names)));
    }
}
