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

use Crest\Console\Exceptions\Exception;

use function file_get_contents;
use function sprintf;
use function str_contains;

/**
 * The check of a published stub. A copy that a project published before a
 * new placeholder does not have it, and Stub::render() drops a value that
 * has no placeholder (#53). make:model and new stop before they write.
 */
final class PlaceholderCheck
{
    /**
     * @param bool $flavorOption True when the stub:publish line of the error
     *                           needs --flavor: `new` runs outside a project,
     *                           so crest.php does not give the flavor.
     */
    public function __construct(
        private readonly Stub $stub,
        private readonly bool $flavorOption = false,
    ) {
    }

    /**
     * Fails when the stub that crest uses does not have the placeholder.
     */
    public function check(string $name, string $placeholder): void
    {
        if (true === $this->has($name, $placeholder)) {
            return;
        }

        throw new Exception(
            sprintf(
                'the published stub %s has no {{ %s }}; publish it again with crest stub:publish %s%s --force, '
                . 'and make your changes in it again',
                $this->stub->resolve($name),
                $placeholder,
                $name,
                true === $this->flavorOption ? ' --flavor=' . $this->stub->flavor() : ''
            )
        );
    }

    /**
     * Whether the stub that crest uses has the placeholder.
     */
    public function has(string $name, string $placeholder): bool
    {
        return str_contains((string) file_get_contents($this->stub->resolve($name)), '{{ ' . $placeholder . ' }}');
    }
}
