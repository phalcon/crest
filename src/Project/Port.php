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

namespace Crest\Project;

use Crest\Project\Exceptions\NotAPort;

use function count;
use function file_get_contents;
use function getenv;
use function is_file;
use function preg_match;
use function preg_match_all;
use function sprintf;

/**
 * The port of the built-in server of PHP. docker compose uses the same
 * order of sources, so that serve and up use the same port.
 */
final class Port
{
    public const MAX = 65535;

    /**
     * A port line of .env (Layout::PORT_VARIABLE), as docker compose reads
     * it: an optional `export`, then '=' or ':'. Spaces around the name, the
     * separator and the value are ignored. A quoted value ends at its quote.
     * An unquoted value ends before ' #'. A ' #' comment after the value is
     * ignored.
     */
    private const LINE = '/^\h*(?:export\h+)?' . Layout::PORT_VARIABLE
        . '\h*[=:]\h*(?|"([^"]*)"|\'([^\']*)\'|(.*?))\h*(?: #.*)?\r?$/m';

    /**
     * --port, if the user gave it. If not, APP_PORT from the environment,
     * then APP_PORT from .env, then Layout::PORT. An empty APP_PORT reads as
     * absent, as ${APP_PORT:-8080} in docker-compose.yml reads it.
     *
     * @throws NotAPort
     */
    public static function of(?string $option, string $root): int
    {
        if (null !== $option) {
            return self::number($option, '');
        }

        $variable = (string) getenv(Layout::PORT_VARIABLE);

        if ('' !== $variable) {
            return self::number($variable, sprintf(' (%s in the environment)', Layout::PORT_VARIABLE));
        }

        return self::fromFile($root . '/' . Layout::ENV_FILE);
    }

    /**
     * The APP_PORT value in the .env file. Empty if there is no file or no
     * APP_PORT line. The last line wins, as in docker compose.
     */
    private static function envValue(string $file): string
    {
        if (
            true === is_file($file)
            && 0 < preg_match_all(self::LINE, (string) file_get_contents($file), $matches)
        ) {
            $values = $matches[1];

            return $values[count($values) - 1];
        }

        return '';
    }

    /**
     * The port in the .env file, or Layout::PORT when the file gives none.
     */
    private static function fromFile(string $file): int
    {
        $value = self::envValue($file);

        if ('' !== $value) {
            return self::number($value, sprintf(' (%s in %s)', Layout::PORT_VARIABLE, $file));
        }

        return Layout::PORT;
    }

    /**
     * Digits only, from 1 to MAX. The pattern ends with \z, not $, because $
     * also accepts a trailing newline. The int goes into the argv, so 0080
     * gives 80. The source tells the user where the value came from. It is
     * empty for --port.
     */
    private static function number(string $value, string $source): int
    {
        $port = (int) $value;

        if (0 === preg_match('/^\d+\z/', $value) || $port < 1 || $port > self::MAX) {
            throw new NotAPort($value, $source);
        }

        return $port;
    }
}
