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

use function count;
use function sprintf;

/**
 * The lines of make:model (#50 to #53, #70): the lines of a base, and the
 * summary of --all. The command prints them.
 */
final class ModelReport
{
    private const NO_KEYS = 'No relations for %s: the table has no foreign keys, and no foreign keys point to it. '
        . 'Relations come only from foreign keys.';

    /**
     * The lines about the getters and the setters of the base (#70, spec
     * 3.5): Renamed or Removed for each column, in the order of the table,
     * then the Note when the public properties of the old base are protected
     * now.
     *
     * @param array<string, string> $final The column name and its property
     *
     * @return list<string>
     */
    public static function accessors(BaseChanges $changes, array $final, bool $getSet, string $baseFile): array
    {
        $lines = [];

        foreach ($changes->renamedMethods($final, $getSet) ?? [] as [$old, $new]) {
            $lines[] = null === $new
                ? sprintf('Removed get%1$s() and set%1$s(): change the code that uses them', $old)
                : sprintf(
                    'Renamed get%1$s() and set%1$s() to get%2$s() and set%2$s(): change the code that uses them',
                    $old,
                    $new
                );
        }

        if (true === $getSet && true === $changes->withoutAccessors()) {
            $lines[] = sprintf(
                'Note: the properties of %s are protected now; code outside the model goes through the getters '
                . 'and setters',
                $baseFile
            );
        }

        return $lines;
    }

    /**
     * The lines of the base, between the write of the base and the write of
     * the model, in this order: the renamed properties, the getters and the
     * setters, the dropped attributes, the skipped relations, the dropped
     * aliases, the line for a table with no keys, and the tables to run
     * again.
     *
     * @return list<string>
     */
    public static function baseLines(ModelPlan $plan): array
    {
        $relations = $plan->relations;
        $lines     = [];

        // A property with another name breaks the code that uses it, so
        // crest says so (decision 6).
        if (null === $plan->renamed) {
            $lines[] = sprintf(
                'Note: crest cannot read columnMap() of %s, so it cannot list the renamed properties',
                $plan->baseFile
            );
        }

        foreach ($plan->renamed ?? [] as [$old, $new]) {
            $lines[] = sprintf('Renamed $%s to $%s: change the code that uses it', $old, $new);
        }

        // The getters and the setters that change, and the Note for public
        // properties that are protected now (#70, spec 3.5). A relation that
        // crest cannot write is not in the base: the developer can give it
        // an alias with an attribute, or add it in the model. An attribute
        // that the next base does not have is dropped, and the developer
        // must know that its alias is gone.
        $lines = [...$lines, ...$plan->accessors, ...$plan->dropped, ...$relations->skipped, ...$relations->dropped];

        // Each key gives a relation or a skipped line, so no relations and no
        // skipped lines means no keys. crest reads relations only from
        // foreign keys, and this line tells the user so.
        if ([] === $relations->relations && [] === $relations->skipped) {
            $lines[] = sprintf(self::NO_KEYS, $plan->table);
        }

        if ([] !== $plan->run) {
            $lines[] = sprintf(
                'Run %s for %s too: %s relations use the property names of %s',
                $plan->command,
                Sentence::join($plan->run),
                1 === count($plan->run) ? 'its' : 'their',
                $plan->table
            );
        }

        return $lines;
    }

    /**
     * The end of --all: an empty line, the counts of the model files, then
     * each failed table with its reason. The output of a large database
     * scrolls, so the reasons come again here.
     *
     * @param array<string, string> $failed The table and the reason, in the order of the tables
     *
     * @return list<string>
     */
    public static function summary(int $tables, int $created, array $failed): array
    {
        $lines = [
            '',
            sprintf(
                '%d %s: %d %s created, %d kept, %d failed.',
                $tables,
                1 === $tables ? 'table' : 'tables',
                $created,
                1 === $created ? 'model' : 'models',
                $tables - $created - count($failed),
                count($failed)
            ),
        ];

        if ([] === $failed) {
            return $lines;
        }

        $lines[] = 'Failed tables:';

        foreach ($failed as $table => $reason) {
            $lines[] = sprintf('  %s: %s', $table, $reason);
        }

        return $lines;
    }
}
