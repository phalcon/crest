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

namespace Crest\Stub;

use Crest\Catalog\Locator;
use Crest\Stub\Exceptions\PlaceholderWithoutValue;
use Crest\Stub\Exceptions\StubNotFound;

use function file_get_contents;
use function preg_match_all;
use function preg_quote;
use function sprintf;
use function strtr;

/**
 * Loads a stub and substitutes placeholders. Plain string replacement,
 * deliberately not a template engine.
 *
 * The Locator finds the file of a stub: the list of the flavor names the
 * file, and a copy of the project wins (Crest\Catalog\Locator).
 *
 * The flavor is bound in the constructor: each lookup of one generator is
 * for the flavor of its project.
 */
final class Stub
{
    /**
     * The name prefix of the stubs that are not a whole file: a piece of
     * code that a generator puts into a file, or text that a command prints.
     */
    public const FRAGMENT_PREFIX = 'fragment-';

    /**
     * The name prefix of the stubs that `crest new` renders into a new
     * project. They are not artifact stubs, so stub:publish with no name
     * leaves them out.
     */
    public const PROJECT_PREFIX = 'project-';

    /**
     * The folder of the stubs that all flavors use, in the package and in the
     * project: a stub that is the same in each flavor, for example a crest
     * command.
     */
    public const SHARED = 'shared';

    /**
     * A placeholder: a name between two delimiters, by default `{{ ` and
     * ` }}`. A Volt view has `[[ ` and ` ]]` (#85).
     */
    private const PLACEHOLDER = '/%s\w+%s/';

    private string $flavor;

    private Locator $locator;

    /**
     * The Locator gets the roots as given. StubPaths removes a trailing slash
     * of a root.
     */
    public function __construct(string $packagedRoot, string $flavor, ?string $projectRoot = null)
    {
        $this->flavor  = $flavor;
        $this->locator = new Locator($packagedRoot, $flavor, $projectRoot);
    }

    /**
     * The folders of the package, in their order: the flavor folder, then the
     * shared folder. Only PackagedStubs uses this order, for stub:publish.
     *
     * @return list<string>
     */
    public static function folders(string $flavor): array
    {
        return [$flavor, self::SHARED];
    }

    public function flavor(): string
    {
        return $this->flavor;
    }

    /**
     * Whether the Locator finds the stub.
     */
    public function has(string $name): bool
    {
        return null !== $this->locator->find($name);
    }

    /**
     * Fails when a placeholder of the stub has no value. A published copy can
     * keep a placeholder that crest no longer sends, and the raw placeholder
     * must not go into the generated file.
     *
     * All the values go in with one strtr(), so crest never scans a value
     * that is already in the text: a value can have the text of a
     * placeholder, for example a column name of another table (#51).
     *
     * The view engine owns the form of the placeholders (#85): a Volt view
     * uses `{{ }}` itself, so its stubs have `[[ name ]]`, and the check
     * looks only for the form of the stub (Delimiters::of()).
     *
     * @param array<string, string> $replacements
     */
    public function render(string $name, array $replacements, string $open = '{{ ', string $close = ' }}'): string
    {
        $path     = $this->resolve($name);
        $template = (string) file_get_contents($path);
        $pairs    = [];

        foreach ($replacements as $key => $value) {
            $pairs[$open . $key . $close] = $value;
        }

        $pattern = sprintf(self::PLACEHOLDER, preg_quote($open, '/'), preg_quote($close, '/'));

        preg_match_all($pattern, $template, $matches);

        foreach ($matches[0] as $placeholder) {
            if (false === isset($pairs[$placeholder])) {
                throw new PlaceholderWithoutValue($path, $placeholder);
            }
        }

        return strtr($template, $pairs);
    }

    public function resolve(string $name): string
    {
        return $this->locator->find($name)
            ?? throw new StubNotFound($this->flavor, $name);
    }
}
