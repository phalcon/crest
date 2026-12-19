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

namespace Crest\Tests\Unit\Command\Guide;

use Crest\Command\Guide\Program;
use PHPUnit\Framework\TestCase;

final class ProgramTest extends TestCase
{
    /**
     * @return iterable<string, array{false|string, false|string, string, string}>
     */
    public static function names(): iterable
    {
        yield 'a hand-off of a global crest' => ['1', '/home/me/app', 'vendor/bin/crest', 'crest'];
        yield 'the launcher' => [false, '/home/me/app', 'vendor/bin/crest', './crest'];
        yield 'a relative path' => [false, false, 'vendor/bin/crest', 'vendor/bin/crest'];
        yield 'a global crest on the PATH' => [false, false, '/home/me/.config/composer/vendor/bin/crest', 'crest'];
        yield 'a Windows path' => [
            false,
            false,
            'C:\\Users\\me\\AppData\\Roaming\\Composer\\vendor\\bin\\crest',
            'crest',
        ];
        yield 'a Windows path with slashes' => [false, false, 'C:/tools/crest', 'crest'];
        yield 'a Windows network path' => [false, false, '\\\\server\\tools\\crest', 'crest'];
        yield 'empty variables' => ['', '', 'bin/crest', 'bin/crest'];
        yield 'no name' => [false, false, '', 'crest'];
    }

    /**
     * @dataProvider names
     */
    public function testTheName(false | string $handOff, false | string $hostRoot, string $typed, string $name): void
    {
        $this->assertSame($name, Program::name($handOff, $hostRoot, $typed));
    }
}
