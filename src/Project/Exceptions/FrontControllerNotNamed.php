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
 * The command needs the project container, and crest.php names no front
 * controller.
 */
final class FrontControllerNotNamed extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'this command needs the project container; name the front controller '
            . "in crest.php, e.g. 'bootstrap' => App\\Front\\ApiFront::class"
        );
    }
}
