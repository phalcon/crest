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

namespace Crest\Command\Exceptions;

/**
 * --flavor was given for a stub of a project. In a project, crest.php gives
 * the flavor.
 */
final class FlavorOnlyForProjectStubs extends Exception
{
    public function __construct()
    {
        parent::__construct('--flavor is only for a project stub; in a project, the flavor comes from crest.php');
    }
}
