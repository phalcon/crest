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

namespace Crest\Tests\Unit\Generator\Model;

use Crest\Database\ForeignKeys;
use Crest\Generator\Model\BaseFileParser;
use Crest\Generator\Model\ModelContext;
use Crest\Generator\Model\ModelNames;
use Crest\Generator\Model\ModelReader;
use Crest\Paths;
use Crest\Stub\Exceptions\FileNotRead;
use Crest\Stub\Stub;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function chmod;
use function file_put_contents;
use function is_readable;
use function mkdir;

final class ModelReaderTest extends TestCase
{
    use ScratchDirectory;

    protected function setUp(): void
    {
        $this->makeScratchDirectory('model-reader');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    public function testBasesKeepTheErrorOfABaseThatCannotBeRead(): void
    {
        mkdir($this->root . '/Base');
        $file = $this->root . '/Base/CustomersBase.php';
        file_put_contents($file, "<?php\n");
        chmod($file, 0o000);

        // root can read a file with mode 000, so the test proves nothing then.
        if (true === is_readable($file)) {
            chmod($file, 0o644);
            $this->markTestSkipped('this user can read a file with mode 000');
        }

        [, $bases] = ModelReader::bases(ModelNames::of([]), ['customers'], $this->root);

        chmod($file, 0o644);

        $this->assertInstanceOf(FileNotRead::class, $bases['customers']);
        $this->assertSame('could not read ' . $file, $bases['customers']->getMessage());
    }

    public function testBasesSkipATableThatSharesItsClass(): void
    {
        // audit.users and billing.users give the class Users: neither has a
        // base.
        $names = ModelNames::of(['schema' => ['public', 'audit', 'billing']])
            ->withTables(['audit.users', 'billing.users']);

        [, $bases] = ModelReader::bases($names, ['audit.users'], $this->root);

        $this->assertSame([], $bases);
    }

    public function testTheOldFilesSkipATableThatSharesItsClass(): void
    {
        // The search for the old files reads the class of each table of the
        // keys. audit.users and billing.users give one class, so neither
        // gives a class here.
        $names   = ModelNames::of(['schema' => ['public', 'audit', 'billing']])
            ->withTables(['audit.users', 'billing.users', 'receipts']);
        $keys    = new ForeignKeys(['audit.users' => [], 'billing.users' => [], 'receipts' => []]);
        $context = new ModelContext($names, $keys, $this->root, 'App\\Models', 'crest make:model', ['receipts']);
        $reader  = new ModelReader(new Stub(Paths::stubs(), 'mvc', $this->root));

        $plan = $reader->read(
            $context,
            'receipts',
            'Receipts',
            BaseFileParser::read($this->root . '/Base/ReceiptsBase.php'),
            ['id' => 'int'],
            ['id' => 'id']
        );

        $this->assertSame('Receipts', $plan->class);
        $this->assertNull($plan->note);
    }
}
