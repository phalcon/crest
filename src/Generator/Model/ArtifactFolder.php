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

use Crest\Project\Config;

/**
 * The folder of a kind of class: a path of the project, or a folder of the
 * module (#55). make:model, make:controller and make:scaffold use it.
 */
final readonly class ArtifactFolder
{
    public function __construct(
        public Config $config,
        public ?ModuleLocation $module,
    ) {
    }

    /**
     * The folder and the namespace: the path of the key and its namespace,
     * or the folder of the part in the module. A path that no psr-4 entry
     * covers stops the command.
     *
     * @param string $key  A key of the paths of crest.php, e.g. form
     * @param string $part A folder of a module, e.g. ModuleLocation::FORMS
     *
     * @return array{string, string}
     */
    public function of(string $key, string $part): array
    {
        if (null === $this->module) {
            return [$this->config->path($key), $this->config->namespaceFor($key)];
        }

        return [$this->module->folder($part), $this->module->namespaceOf($part)];
    }

    /**
     * The folder only: the views have no namespace.
     */
    public function path(string $key, string $part): string
    {
        return null === $this->module ? $this->config->path($key) : $this->module->folder($part);
    }
}
