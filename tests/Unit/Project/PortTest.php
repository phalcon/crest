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

namespace Crest\Tests\Unit\Project;

use Crest\Project\Exceptions\NotAPort;
use Crest\Project\Port;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function putenv;

/**
 * The port of serve: --port, then APP_PORT in the environment, then APP_PORT
 * in .env, then the default port.
 */
final class PortTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('port');
        putenv('APP_PORT');
    }

    protected function tearDown(): void
    {
        putenv('APP_PORT');
        $this->removeScratchDirectory();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notPorts(): iterable
    {
        yield 'zero' => ['0'];
        yield 'too large' => ['65536'];
        yield 'a space after the digits' => ['80 '];
        yield 'not digits' => ['8o'];
    }

    public function testAFileWithoutThePortLineGivesTheDefaultPort(): void
    {
        file_put_contents($this->root . '/.env', "WEB_PORT=9000\n");

        $this->assertSame(8080, Port::of(null, $this->root));
    }

    public function testAnEmptyEnvironmentValueReadsAsAbsent(): void
    {
        putenv('APP_PORT=');
        file_put_contents($this->root . '/.env', "APP_PORT=9200\n");

        $this->assertSame(9200, Port::of(null, $this->root));
    }

    public function testAnExportLineWithQuotesAndACommentIsRead(): void
    {
        file_put_contents($this->root . '/.env', "export APP_PORT=\"9300\" # web\n");

        $this->assertSame(9300, Port::of(null, $this->root));
    }

    public function testEachSourceNamesItselfInTheError(): void
    {
        file_put_contents($this->root . '/.env', "APP_PORT=abc\n");

        $this->assertSame(
            "'abc' is not a port (APP_PORT in " . $this->root . "/.env); expected an integer from 1 to 65535",
            $this->error(null)
        );

        putenv('APP_PORT=xyz');

        $this->assertSame(
            "'xyz' is not a port (APP_PORT in the environment); expected an integer from 1 to 65535",
            $this->error(null)
        );
        $this->assertSame("'x' is not a port; expected an integer from 1 to 65535", $this->error('x'));
    }

    public function testNoSourceGivesTheDefaultPort(): void
    {
        $this->assertSame(8080, Port::of(null, $this->root));
    }

    public function testTheBoundsAndLeadingZerosAreAccepted(): void
    {
        $this->assertSame(1, Port::of('1', $this->root));
        $this->assertSame(65535, Port::of('65535', $this->root));
        $this->assertSame(80, Port::of('0080', $this->root));
    }

    public function testTheEnvironmentComesBeforeTheFile(): void
    {
        putenv('APP_PORT=9100');
        file_put_contents($this->root . '/.env', "APP_PORT=9200\n");

        $this->assertSame(9100, Port::of(null, $this->root));
    }

    public function testTheLastLineOfTheFileWins(): void
    {
        file_put_contents($this->root . '/.env', "APP_PORT=9001\nAPP_PORT=9002\n");

        $this->assertSame(9002, Port::of(null, $this->root));
    }

    public function testTheOptionComesFirst(): void
    {
        putenv('APP_PORT=9100');
        file_put_contents($this->root . '/.env', "APP_PORT=9200\n");

        $this->assertSame(9000, Port::of('9000', $this->root));
    }

    /**
     * @dataProvider notPorts
     */
    public function testZeroAndTooLargeAndNotDigitsStop(string $value): void
    {
        $this->expectException(NotAPort::class);
        $this->expectExceptionMessage("'" . $value . "' is not a port; expected an integer from 1 to 65535");

        Port::of($value, $this->root);
    }

    /**
     * The text of the error that Port::of() gives.
     */
    private function error(?string $option): string
    {
        try {
            Port::of($option, $this->root);
        } catch (NotAPort $error) {
            return $error->getMessage();
        }

        $this->fail('Port::of() did not stop');
    }
}
