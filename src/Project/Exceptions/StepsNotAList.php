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
 * The `new` key of crest.php is not a list of commands.
 */
final class StepsNotAList extends Exception
{
    public function __construct()
    {
        parent::__construct("'new' in crest.php must be a list of commands, e.g. [['composer', 'install']]");
    }
}
