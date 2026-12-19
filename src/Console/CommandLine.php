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

use function array_map;
use function implode;
use function preg_match;
use function preg_replace;
use function str_contains;
use function str_replace;

use const PHP_OS_FAMILY;

/**
 * One command line to show to a user, so that a copy of it runs in a shell:
 * the program, the command and the tokens, with quotes where the shell would
 * change a token.
 *
 * POSIX shells get single quotes. Windows gets double quotes, the form that
 * cmd and PowerShell both read; the backslashes at the end of a token are
 * doubled, so that the closing quote stays a quote. A Windows token with a
 * double quote cannot be quoted for both: isExact() tells the caller to add a
 * note.
 */
final class CommandLine
{
    /**
     * The characters that a POSIX shell does not change. zsh changes a word
     * that starts with `=`.
     */
    private const POSIX_SAFE = '/\A[A-Za-z0-9_.\/:,@%+-][A-Za-z0-9_.\/:=,@%+-]*\z/';

    /**
     * A token `--<name>=<value>`: only the value gets quotes.
     */
    private const VALUE = '/\A(--[A-Za-z0-9][A-Za-z0-9-]*=)(.*)\z/s';

    /**
     * The characters that cmd and PowerShell do not change. PowerShell gives
     * `,` and `@` a meaning.
     */
    private const WINDOWS_SAFE = '/\A[A-Za-z0-9_.\/:=%+-]+\z/';

    public function __construct(private readonly bool $windows = PHP_OS_FAMILY === 'Windows')
    {
    }

    /**
     * The program, the command and each token, separated by one space.
     *
     * @param list<string> $tokens
     */
    public function format(string $program, string $command, array $tokens): string
    {
        return implode(' ', array_map($this->token(...), [$program, $command, ...$tokens]));
    }

    /**
     * True when a copy of the line gives back each token exactly. Only a
     * Windows token with a double quote does not.
     *
     * @param list<string> $tokens
     */
    public function isExact(array $tokens): bool
    {
        if (false === $this->windows) {
            return true;
        }

        foreach ($tokens as $token) {
            if (true === str_contains($token, '"')) {
                return false;
            }
        }

        return true;
    }

    private function quote(string $value): string
    {
        if (1 === preg_match(true === $this->windows ? self::WINDOWS_SAFE : self::POSIX_SAFE, $value)) {
            return $value;
        }

        return true === $this->windows
            ? '"' . preg_replace('/\\\\+\z/', '$0$0', str_replace('"', '\\"', $value)) . '"'
            : "'" . str_replace("'", "'\\''", $value) . "'";
    }

    private function token(string $token): string
    {
        if (1 === preg_match(self::VALUE, $token, $parts)) {
            return $parts[1] . $this->quote($parts[2]);
        }

        return $this->quote($token);
    }
}
