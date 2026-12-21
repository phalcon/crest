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

namespace Crest\Generator\Model;

use Crest\Generator\Model\Exceptions\PropertyColumnTwice;
use Crest\Generator\Model\Exceptions\PropertyWithoutColumn;
use Crest\Generator\Model\Exceptions\PropertyWithoutName;

use function explode;
use function strrpos;
use function substr;
use function trim;

/**
 * The value of the --property option of make:model (#53, spec 3.1).
 */
final class PropertyOption
{
    /**
     * The names of --property: column => name (spec 3.1). Each item is split
     * at its last `=`, and the spaces at the start and the end of each part
     * go, as for --exclude.
     *
     * @return array<string, string>
     */
    public static function parse(string $value): array
    {
        $given = [];

        foreach (explode(',', $value) as $item) {
            $at     = strrpos($item, '=');
            $column = trim(false === $at ? $item : substr($item, 0, $at));
            $name   = false === $at ? '' : trim(substr($item, $at + 1));

            if ('' === $column) {
                throw new PropertyWithoutColumn();
            }

            if ('' === $name) {
                throw new PropertyWithoutName($column);
            }

            if (true === isset($given[$column])) {
                throw new PropertyColumnTwice($column);
            }

            $given[$column] = $name;
        }

        return $given;
    }
}
