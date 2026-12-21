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

use Crest\Project\ClassName;

use function in_array;
use function strtolower;

/**
 * The changes from the old base to the next base (#50 to #53, #70): the
 * properties whose name changes, the getters and setters that change, and a
 * base with no getters.
 */
final class BaseChanges
{
    /**
     * @param BaseFile $old What make:model read from the old base
     */
    public function __construct(private readonly BaseFile $old)
    {
    }

    /**
     * The columns whose property name changes in the next base: column =>
     * [old, new], in the order of $next. The old name comes from
     * columnMap(), or, with no columnMap(), it is the column, when the class
     * declares it. A column that the old base does not have is new, not
     * renamed. Null when the base has a columnMap() that crest cannot read.
     *
     * @param array<string, string> $next The column and its property in the next base
     *
     * @return array<string, array{string, string}>|null
     */
    public function renamed(array $next): ?array
    {
        if (false === $this->old->readable) {
            return null;
        }

        $renamed = [];

        foreach ($next as $column => $name) {
            $column = (string) $column;
            $old    = $this->old($column);

            if (null !== $old && $old !== $name) {
                $renamed[$column] = [$old, $name];
            }
        }

        return $renamed;
    }

    /**
     * The columns whose getter and setter change in the next base (#70, spec
     * 3.5): column => [old <Name>, new <Name>], in the order of $next, or
     * [old <Name>, null] when the next base has no methods. A column is in it
     * only when the old base declares the getter of its old property. A
     * change of case only is not a change, because PHP ignores the case of a
     * method name. Null when the base has a columnMap() that crest cannot
     * read.
     *
     * @param array<string, string> $next The column and its property in the next base
     *
     * @return array<string, array{string, string|null}>|null
     */
    public function renamedMethods(array $next, bool $getSet): ?array
    {
        if (false === $this->old->readable) {
            return null;
        }

        $methods = [];

        foreach ($next as $column => $name) {
            $column = (string) $column;
            $old    = $this->old($column);

            if (null === $old || false === $this->declares('get' . ClassName::studly($old))) {
                continue;
            }

            $from = ClassName::studly($old);
            $to   = ClassName::studly($name);

            if (false === $getSet) {
                $methods[$column] = [$from, null];
            } elseif (strtolower($from) !== strtolower($to)) {
                $methods[$column] = [$from, $to];
            }
        }

        return $methods;
    }

    /**
     * True when the class declares properties and no getter for any of them
     * (#70, spec 3.5): a base that crest wrote with no models.getSet.
     */
    public function withoutAccessors(): bool
    {
        if ([] === $this->old->declared) {
            return false;
        }

        foreach ($this->old->declared as $property) {
            if (true === $this->declares('get' . ClassName::studly($property))) {
                return false;
            }
        }

        return true;
    }

    /**
     * True when the class declares the method, without regard to case.
     */
    private function declares(string $method): bool
    {
        return true === in_array(strtolower($method), $this->old->methods, true);
    }

    /**
     * The old property of a column: the name in columnMap(), or, with no
     * columnMap(), the column when the class declares it. Null for a column
     * that the old base does not have.
     */
    private function old(string $column): ?string
    {
        if (null === $this->old->map) {
            return true === in_array($column, $this->old->declared, true) ? $column : null;
        }

        return $this->old->map[$column] ?? null;
    }
}
