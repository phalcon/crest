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

namespace Crest\Creation;

use Crest\Creation\Exceptions\ServiceNameTaken;
use Crest\Creation\Exceptions\UnknownDatabase;
use Crest\Project\Runtime;

use function array_column;
use function array_diff;

/**
 * The database of a project from `crest new --database` (#54): what each
 * choice puts in the project. A server database (mysql, mariadb, pgsql) gets
 * a docker compose service, a PDO extension and connection values. sqlite is
 * a file in the project, with no service. none adds nothing: each value is
 * empty, and the files are the same as without the option.
 *
 * The name is not Database: Crest\Database\Database is the connection of
 * make:model.
 */
enum DatabaseChoice: string
{
    case MARIADB = 'mariadb';
    case MYSQL   = 'mysql';
    case NONE    = 'none';
    case PGSQL   = 'pgsql';
    case SQLITE  = 'sqlite';

    /**
     * The docker compose service of a server database. It is also the value
     * of DB_HOST in .env: compose gives each service a host name.
     */
    public const SERVICE = 'database';

    /**
     * The SQLite database, relative to the project root.
     */
    public const SQLITE_FILE = 'storage/database.sqlite';

    /**
     * The choices, in the order of the question: none first, because it is
     * the default, then the other cases in their order. php-cs-fixer keeps
     * the cases in alphabetical order.
     *
     * @return non-empty-list<string>
     */
    public static function names(): array
    {
        $names = array_diff(array_column(self::cases(), 'value'), [self::NONE->value]);

        return [self::NONE->value, ...$names];
    }

    /**
     * The choice of a given value. The rules of the command give it as the
     * list spells it.
     */
    public static function select(string $given): self
    {
        return self::tryFrom($given)
            ?? throw new UnknownDatabase($given);
    }

    /**
     * The app service cannot have the name of the database service: compose
     * would have one service for two. The host runtime always has app, so
     * only a docker answer can fail. `new`, `init` and make:database check it
     * before the first write.
     */
    public function checkService(Runtime $runtime): void
    {
        if (false === $this->hasService() || self::SERVICE !== $runtime->service) {
            return;
        }

        throw new ServiceNameTaken();
    }

    public function hasService(): bool
    {
        return match ($this) {
            self::MARIADB, self::MYSQL, self::PGSQL => true,
            self::NONE, self::SQLITE                => false,
        };
    }
}
