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

use Crest\Contracts\Generator\Model\ModelTypes;
use Crest\Generator\Model\Exceptions\AliasTwice;

use function array_values;
use function ksort;
use function max;
use function min;
use function sort;
use function sprintf;
use function strtolower;

/**
 * The checks of all the relations of a model (spec 3.3, 3.4): the aliases
 * that two relations share, and the attributes that the next base does not
 * have.
 *
 * @phpstan-import-type Draft from ModelTypes
 * @phpstan-import-type Relation from ModelTypes
 * @phpstan-import-type Stored from ModelTypes
 */
final class RelationChecks
{
    /**
     * Check 3 of spec 3.3: two or more relations with the same alias are all
     * skipped, so the result does not depend on the order of the database.
     * An alias of an attribute wins over an alias from the rules, and two
     * aliases of attributes that are the same stop crest (spec 3.4). Phalcon
     * finds an alias without regard to case, so the check does too. Then the
     * relations and the lines are sorted.
     *
     * @param list<Draft> $drafts
     * @param Stored      $stored The attributes in the base, by key
     *
     * @return array{list<Relation>, list<string>, list<string>} The relations, the skipped lines, and the dropped lines
     */
    public static function checked(array $drafts, array $stored, string $file): array
    {
        $count  = [];
        $listed = [];
        $seen   = [];

        foreach ($drafts as $draft) {
            $key        = $draft['relation']['key'];
            $seen[$key] = $key;

            if (null !== $draft['reason']) {
                continue;
            }

            $alias         = strtolower($draft['relation']['alias']);
            $count[$alias] = ($count[$alias] ?? 0) + 1;

            if (false === isset($stored[$key])) {
                continue;
            }

            if (true === isset($listed[$alias])) {
                throw new AliasTwice(
                    $file,
                    min($listed[$alias], $stored[$key]['line']),
                    max($listed[$alias], $stored[$key]['line']),
                    $draft['relation']['alias']
                );
            }

            $listed[$alias] = $stored[$key]['line'];
        }

        $relations = [];
        $skipped   = [];
        $written   = [];

        foreach ($drafts as $draft) {
            $alias  = $draft['relation']['alias'];
            $reason = $draft['reason'];

            // An alias of an attribute wins: crest skips only the relations
            // with an alias from the rules.
            if (
                null === $reason
                && false === isset($stored[$draft['relation']['key']])
                && 1 < $count[strtolower($alias)]
            ) {
                $reason = sprintf('two or more relations have the alias %s', $alias);
            }

            if (null === $reason) {
                // The alias is unique, so the key is unique. belongs-to
                // sorts before has-many: the two kinds start with different
                // letters, so they need no separator.
                $relations[$draft['relation']['kind'] . $alias] = $draft['relation'];
                $written[$draft['relation']['key']]             = $alias;

                continue;
            }

            $skipped[] = sprintf('Skipped the relation %s: %s', $draft['relation']['key'], $reason);
        }

        ksort($relations);
        sort($skipped);

        return [array_values($relations), $skipped, self::dropped($stored, $seen, $written)];
    }

    /**
     * One line for each attribute of the base that the next base does not
     * have (decision 8): the developer must know that the alias is gone.
     *
     * @param Stored                $stored  The attributes in the base, by key
     * @param array<string, string> $seen    The keys that the database gives
     * @param array<string, string> $written The keys of the relations in the next base
     *
     * @return list<string>
     */
    private static function dropped(array $stored, array $seen, array $written): array
    {
        $dropped = [];

        foreach ($stored as $key => $attribute) {
            if (true === isset($written[$key])) {
                continue;
            }

            $dropped[] = sprintf(
                "Dropped the alias %s of '%s': %s",
                $attribute['alias'],
                $key,
                true === isset($seen[$key]) ? 'crest skips the relation' : 'the database has no such key'
            );
        }

        sort($dropped);

        return $dropped;
    }
}
