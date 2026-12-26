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

use Crest\Stub\Stub;

/**
 * What a template engine puts in a project, as DatabaseFiles does for a
 * database choice: the stub of ViewProvider, its lines in the front, and the
 * file that no stub renders. Each skeleton keeps its own view files and its
 * own seed.
 *
 * With the engine none (#83), the project has no views: no view provider and
 * no lines.
 *
 * With Volt (#85), Volt writes the compiled views into VOLT_CACHE. A
 * .gitignore in that folder keeps them out of git.
 */
final class ViewFiles
{
    /**
     * The folder of the compiled Volt views, relative to the project root.
     */
    public const VOLT_CACHE = 'var/cache/volt';

    public function __construct(private readonly string $engine)
    {
    }

    /**
     * The engine of the answers, or the default engine of the skeleton. A
     * flavor with no engines has no views.
     */
    public static function of(TemplateEngines $engines, Answers $answers): self
    {
        return new self($engines->select($answers->engine) ?? TemplateEngines::NONE);
    }

    public function engine(): string
    {
        return $this->engine;
    }

    /**
     * The files that no stub renders, path => contents. With Volt, the cache
     * folder gets a .gitignore that keeps the compiled views out of git, and
     * keeps the folder itself.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        if (TemplateEngines::VOLT !== $this->engine) {
            return [];
        }

        return [self::VOLT_CACHE . '/.gitignore' => "*\n!.gitignore\n"];
    }

    public function hasViews(): bool
    {
        return TemplateEngines::NONE !== $this->engine;
    }

    /**
     * The project stub of ViewProvider: project-<engine>-provider. Null for
     * none.
     */
    public function provider(): ?string
    {
        return true === $this->hasViews() ? $this->stub('provider') : null;
    }

    /**
     * The line of ViewProvider in providers() of the front. The Volt provider
     * also gets the cache folder. Empty for none.
     */
    public function providerLine(string $viewsPath): string
    {
        if (false === $this->hasViews()) {
            return '';
        }

        $cache = TemplateEngines::VOLT === $this->engine
            ? ", \$this->projectRoot . '/" . self::VOLT_CACHE . "'"
            : '';

        return "            new ViewProvider(\$this->projectRoot . '/" . $viewsPath . "'" . $cache . "),\n";
    }

    /**
     * The name of a project stub that depends on the engine: the engine name
     * after the prefix, project-<engine>-<part>.
     */
    public function stub(string $part): string
    {
        return Stub::PROJECT_PREFIX . $this->engine . '-' . $part;
    }

    /**
     * The use line of ViewProvider in the front. Empty for none.
     */
    public function useLine(string $namespace): string
    {
        return true === $this->hasViews() ? 'use ' . $namespace . "\\ViewProvider;\n" : '';
    }
}
