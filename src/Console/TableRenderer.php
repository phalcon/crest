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

namespace Crest\Console;

use function array_slice;
use function implode;
use function max;
use function mb_strlen;
use function rtrim;
use function str_pad;

/**
 * The layout of a table: each cell padded to the widest cell of its column.
 *
 * @internal Only the tool itself uses it. A command calls Output::table().
 */
final class TableRenderer
{
    /**
     * The lines of a table. The cells show as they are: the caller makes
     * the changes of the text first, so that the widths are the widths of
     * the text that shows. The columns have two spaces between them, and a
     * line has no spaces at its end.
     *
     * @param non-empty-list<list<string>> $table       The header row, then
     *                                                  the rows.
     * @param bool                         $withHeaders False aligns the
     *                                                  columns to the header
     *                                                  row, but does not
     *                                                  show it.
     *
     * @return list<string>
     */
    public static function lines(array $table, bool $withHeaders): array
    {
        $widths = [];
        foreach ($table as $row) {
            foreach ($row as $index => $cell) {
                $widths[$index] = max($widths[$index] ?? 0, mb_strlen($cell));
            }
        }

        $printable = true === $withHeaders ? $table : array_slice($table, 1);

        $lines = [];
        foreach ($printable as $row) {
            $cells = [];
            foreach ($row as $index => $cell) {
                $cells[] = str_pad($cell, $widths[$index]);
            }

            $lines[] = rtrim(implode('  ', $cells));
        }

        return $lines;
    }
}
