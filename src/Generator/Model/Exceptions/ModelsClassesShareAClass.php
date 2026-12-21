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

use Crest\Generator\Model\Sentence;

use function count;
use function sprintf;

/**
 * Two lines of models.classes of crest.php give one class. PHP class
 * names are not case-sensitive, so the message names each class.
 */
final class ModelsClassesShareAClass extends Exception
{
    /**
     * @param list<string> $tables
     * @param list<string> $named
     */
    public function __construct(array $tables, array $named)
    {
        parent::__construct(1 === count($named)
            ? sprintf(
                'crest.php: models.classes: the tables %s give the same class %s',
                Sentence::join($tables),
                $named[0]
            )
            : sprintf(
                'crest.php: models.classes: the tables %s give the classes %s, which PHP sees as the same class',
                Sentence::join($tables),
                Sentence::join($named)
            ));
    }
}
