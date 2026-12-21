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

namespace Crest\Command\Guide;

use Crest\Contracts\Flavor\HasDataMapper;
use Crest\Database\Database;
use Crest\Database\TableList;
use Crest\Database\TableNames;
use Crest\Flavor\Flavors;
use Crest\Generator\Model\ModelNames;
use Crest\Project\Config;

use function sort;

use const SORT_STRING;

/**
 * The tables of the database of a project, for the questions of `guide`:
 * the `db` service of the project gives them, as it does for make:model and
 * make:repository. The list is sorted, and has no views.
 *
 * @internal Only `guide` uses it.
 */
final class ProjectTables
{
    /**
     * @return list<string>
     */
    public static function of(Config $config): array
    {
        $tables = Flavors::of($config->flavor()) instanceof HasDataMapper
            ? TableNames::of(Database::connection($config))
            : TableList::tables(Database::adapter($config), ModelNames::of($config->models())->schemaNames);

        sort($tables, SORT_STRING);

        return $tables;
    }
}
