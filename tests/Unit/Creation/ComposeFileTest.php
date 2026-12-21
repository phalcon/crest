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

namespace Crest\Tests\Unit\Creation;

use Crest\Creation\ComposeFile;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;

/**
 * The compose file of a project root, and the runtime that `crest init`
 * proposes from it.
 */
final class ComposeFileTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('compose-file');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function composeFiles(): iterable
    {
        yield 'compose.yaml' => ['compose.yaml'];
        yield 'compose.yml' => ['compose.yml'];
        yield 'docker-compose.yaml' => ['docker-compose.yaml'];
        yield 'docker-compose.yml' => ['docker-compose.yml'];
    }

    public function testACommentAfterTheServicesKeyIsRead(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "services: # the project\n  web:\n");

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    public function testACommentInTheBlockIsNotAService(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "services:\n  # the web: service\n  app:\n");

        $this->assertSame('app', ComposeFile::runtime($this->root)->service);
    }

    public function testAComposeFileWithoutAnAppServiceUsesTheFirstService(): void
    {
        file_put_contents(
            $this->root . '/docker-compose.yml',
            "services:\n  web:\n    image: php\n  db:\n    image: mysql\n"
        );

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    public function testAComposeFileWithoutServicesUsesApp(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "volumes:\n  data:\n");

        $runtime = ComposeFile::runtime($this->root);

        $this->assertTrue($runtime->isDocker());
        $this->assertSame('app', $runtime->service);
    }

    public function testAFourSpaceIndentIsRead(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "services:\n    web:\n        image: php\n");

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    public function testAKeyThatEndsInServicesIsNotTheBlock(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "x-services:\n  app:\nservices:\n  web:\n");

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    public function testAppWinsWhenItIsNotTheFirstService(): void
    {
        file_put_contents(
            $this->root . '/docker-compose.yml',
            "services:\n  db:\n    image: mysql\n  app:\n    build: .\n"
        );

        $this->assertSame('app', ComposeFile::runtime($this->root)->service);
    }

    public function testATopLevelKeyAfterTheServicesEndsTheBlock(): void
    {
        file_put_contents(
            $this->root . '/docker-compose.yml',
            "services:\n  web:\n    image: php\n# a comment\nvolumes:\n  app:\n"
        );

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    public function testAVersionLineBeforeTheServicesIsRead(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "version: '3.8'\nservices:\n  web:\n");

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    /**
     * @dataProvider composeFiles
     */
    public function testEveryComposeFileNameIsFound(string $name): void
    {
        file_put_contents($this->root . '/' . $name, "services:\n  app:\n");

        $this->assertTrue(ComposeFile::runtime($this->root)->isDocker());
    }

    public function testLinesBeforeTheServicesBlockAreNotServices(): void
    {
        file_put_contents($this->root . '/docker-compose.yml', "# header\n  app:\nservices:\n  web:\n");

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }

    public function testNoComposeFileIsTheHost(): void
    {
        $this->assertFalse(ComposeFile::runtime($this->root)->isDocker());
    }

    public function testTheNestedKeysOfAServiceAreNotServices(): void
    {
        // `app` here is a key of the web service, not a service.
        file_put_contents(
            $this->root . '/docker-compose.yml',
            "services:\n  web:\n    environment:\n      app: x\n"
        );

        $this->assertSame('web', ComposeFile::runtime($this->root)->service);
    }
}
