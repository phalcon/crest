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

namespace Crest\Generator\Model\Exceptions;

/**
 * models.classes of crest.php is not an array.
 */
final class ModelsClassesNotAnArray extends Exception
{
    public function __construct()
    {
        parent::__construct('crest.php: models.classes must be an array of table => class');
    }
}
