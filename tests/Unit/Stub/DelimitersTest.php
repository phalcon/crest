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

namespace Crest\Tests\Unit\Stub;

use Crest\Stub\Delimiters;
use PHPUnit\Framework\TestCase;

/**
 * The delimiters of the placeholders of a file (#85): a Volt view uses
 * `{{ }}` itself, so its stubs have `[[ name ]]`.
 */
final class DelimitersTest extends TestCase
{
    /**
     * @return iterable<string, array{string, array{string, string}}>
     */
    public static function files(): iterable
    {
        yield 'a Volt view' => ['themes/default/index.volt', ['[[ ', ' ]]']];
        yield 'a phtml view' => ['themes/default/index.phtml', ['{{ ', ' }}']];
        yield 'a class' => ['src/Controllers/IndexController.php', ['{{ ', ' }}']];
        yield 'a name that only has volt in it' => ['src/volt.php', ['{{ ', ' }}']];
    }

    /**
     * @dataProvider files
     *
     * @param array{string, string} $expected
     */
    public function testTheFileGivesTheDelimiters(string $file, array $expected): void
    {
        $this->assertSame($expected, Delimiters::of($file));
    }
}
