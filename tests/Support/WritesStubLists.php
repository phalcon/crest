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

namespace Crest\Tests\Support;

use Crest\Catalog\Catalog;

use function file_put_contents;
use function var_export;

/**
 * Writes the stub lists of a scratch packaged stubs folder. The stub lookup
 * reads the list of the flavor, so a test that makes its own stubs folder
 * also writes its own lists.
 */
trait WritesStubLists
{
    /**
     * @param array<string, array<int|string, list<string>|string>> $lists flavor => entries (for example
     *                                                                     shared/model, or shared/register
     *                                                                     => [database, provider])
     */
    protected function writeStubLists(string $packagedRoot, array $lists): void
    {
        file_put_contents(
            $packagedRoot . '/' . Catalog::FILE,
            "<?php\n\nreturn " . var_export($lists, true) . ";\n"
        );
    }
}
