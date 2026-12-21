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

use Crest\Console\Input;
use Crest\Creation\Exceptions\NotAProjectName;

use function getcwd;
use function preg_match;
use function rtrim;

/**
 * The name of a new project, and the folder that it goes into.
 */
final class ProjectName
{
    /**
     * The error for a name that PATTERN refuses (a sprintf format: the name).
     */
    public const ERROR = "'%s' is not a usable project name; expected letters, digits, '-' and '_', "
        . 'starting with a letter or digit';

    /**
     * A project name: letters, digits, '-' and '_', with a letter or digit
     * first. It is a directory name, not a path. It is also the docker
     * container prefix, which must start with a letter or digit. `crest guide`
     * checks a name with the same rule.
     */
    public const PATTERN = '/^[A-Za-z0-9][A-Za-z0-9_-]*\z/';

    /**
     * A name, not a path: `crest new ../elsewhere` must not write outside the
     * directory it runs in.
     */
    public static function check(string $name): string
    {
        if (0 === preg_match(self::PATTERN, $name)) {
            throw new NotAProjectName($name);
        }

        return $name;
    }

    /**
     * The directory that the project goes into.
     *
     * --directory is the global project-root option. This command has no
     * project yet, so for it the option names where the project goes.
     *
     * The project stub overrides are also read from here. stub:publish calls
     * this method, so that it writes the overrides where this command reads
     * them.
     *
     * An empty value reads as absent, as optionString() reads every other
     * option. Otherwise `--directory="$DIR"` with an unset variable puts the
     * project in the filesystem root.
     */
    public static function parent(Input $input): string
    {
        $directory = $input->optionString('directory');

        return rtrim('' === $directory ? (string) getcwd() : $directory, '/');
    }
}
