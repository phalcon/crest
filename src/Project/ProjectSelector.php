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

/**
 * The directory and the config file that select a project, as the user gave
 * them: the global options --directory and --config.
 */
final class ProjectSelector
{
    /**
     * @param string|null $directory  Where the walk up starts. Null or empty
     *                                for the working directory.
     * @param string|null $configFile An explicit crest.php, instead of the
     *                                walk up. Null or empty for none.
     */
    public function __construct(
        public readonly ?string $directory = null,
        public readonly ?string $configFile = null
    ) {
    }
}
