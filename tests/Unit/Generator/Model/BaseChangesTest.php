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

use Crest\Generator\Model\BaseChanges;
use Crest\Generator\Model\BaseFileParser;
use Crest\Stub\ArtifactWriter;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function file_put_contents;

/**
 * The changes from the old base to the next base (#50 to #53, #70): the
 * Renamed lines and the getters and setters. Each test writes its base into a
 * scratch folder.
 */
final class BaseChangesTest extends TestCase
{
    use ScratchDirectory;

    /**
     * The getter and the setter of first_name, as make:model writes them with
     * models.getSet (#70).
     */
    private const METHODS = "    public function getFirstName(): ?string\n    {\n"
        . "        return \$this->first_name;\n    }\n\n"
        . "    public function setFirstName(?string \$value): static\n    {\n        \$this->first_name = \$value;\n\n"
        . "        return \$this;\n    }\n";

    protected function setUp(): void
    {
        $this->makeScratchDirectory('base-changes');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * The forms of the body of columnMap() that crest cannot read.
     *
     * @return iterable<string, array{string}>
     */
    public static function columnMapsThatCrestCannotRead(): iterable
    {
        $method = static fn (string $body): string => "    public function columnMap(): array\n    {\n"
            . $body . "    }\n";

        yield 'array()' => [$method("        return array('id' => 'code');\n")];
        yield 'a statement before the return' => [
            $method("        \$map = ['id' => 'code'];\n\n        return \$map;\n"),
        ];
        yield 'a statement after the return' => [$method("        return ['id' => 'code'];\n        echo 1;\n")];
        yield 'a value that is not a plain string' => [$method("        return ['id' => self::CODE];\n")];
        yield 'a key that is not a plain string' => [$method("        return [self::ID => 'code'];\n")];
        yield 'a list with no keys' => [$method("        return ['id', 'code'];\n")];
        yield 'a body that does not return the array' => [$method("        echo ['id' => 'code'];\n")];
        yield 'a key of one token that is not a plain string' => [$method("        return [ID => 'code'];\n")];
        yield 'a value of one token that is not a plain string' => [$method("        return ['id' => CODE];\n")];
        yield 'another operator between the strings' => [$method("        return ['id' ?? 'code'];\n")];
        yield 'no body' => ["    abstract public function columnMap(): array;\n"];
    }

    /**
     * Bases and next names that give no method line (#70, spec 3.5).
     *
     * @return iterable<string, array{string, array<string, string>, bool}>
     */
    public static function sameMethodNames(): iterable
    {
        $base = "    protected ?string \$first_name = null;\n\n" . self::METHODS;

        yield 'the same property' => [$base, ['first_name' => 'first_name'], true];
        // PHP finds a method without regard to case.
        yield 'a change of case only' => [$base, ['first_name' => 'firstName'], true];
        yield 'no methods' => ["    public ?string \$first_name = null;\n", ['first_name' => 'given'], false];
    }

    /**
     * The body of the old base, or null for no base, and the value of
     * withoutAccessors() (#70, spec 3.5).
     *
     * @return iterable<string, array{string|null, bool}>
     */
    public static function withoutAccessorsBases(): iterable
    {
        yield 'public properties and no methods' => ["    public ?string \$first_name = null;\n", true];
        yield 'the properties and their getters' => [
            "    protected ?string \$first_name = null;\n\n" . self::METHODS,
            false,
        ];
        yield 'no properties' => ['', false];
        yield 'no base' => [null, false];
    }

    public function testAFunctionInAMethodBodyIsNotAMethod(): void
    {
        // A function in the body of a method is not a method of the class.
        $file = $this->file(
            $this->base(
                "    public ?string \$first_name = null;\n\n"
                . "    public function initialize(): void\n    {\n"
                . "        function getFirstName(): void\n        {\n        }\n    }\n"
            )
        );

        $this->assertTrue((new BaseChanges(BaseFileParser::read($file)))->withoutAccessors());
    }

    public function testAMethodNameIsFoundWithoutRegardToCase(): void
    {
        // PHP ignores the case of a method name.
        $file = $this->file(
            $this->base(
                "    public ?string \$first_name = null;\n\n"
                . "    public function getfirstname(): ?string\n    {\n        return \$this->first_name;\n    }\n"
            )
        );

        $this->assertSame(
            ['first_name' => ['FirstName', null]],
            (new BaseChanges(BaseFileParser::read($file)))->renamedMethods(['first_name' => 'first_name'], false)
        );
    }

    /**
     * @dataProvider columnMapsThatCrestCannotRead
     */
    public function testAnUnreadableColumnMapGivesNoMethods(string $method): void
    {
        $file = $this->file($this->base("    public ?int \$code = null;\n\n" . $method));

        $this->assertNull((new BaseChanges(BaseFileParser::read($file)))->renamedMethods(['id' => 'id'], true));
    }

    /**
     * @param array<string, string> $next
     *
     * @dataProvider sameMethodNames
     */
    public function testNoMethodLineForTheSameName(string $body, array $next, bool $getSet): void
    {
        $this->assertSame(
            [],
            (new BaseChanges(BaseFileParser::read($this->file($this->base($body)))))->renamedMethods($next, $getSet)
        );
    }

    public function testRenamedComparesWithTheColumnMap(): void
    {
        // A column that the map does not have is new, not renamed. The name
        // of the method has another case: PHP ignores the case of a method.
        $file = $this->file(
            $this->base(
                "    public ?int \$code = null;\n    public ?string \$name = null;\n\n"
                . "    public function ColumnMap(): array\n    {\n        return [\n"
                . "            'id'   => 'code',\n            'name' => 'name',\n        ];\n    }\n"
            )
        );

        $this->assertSame(
            ['id' => ['code', 'id'], 'name' => ['name', 'fullName']],
            (new BaseChanges(BaseFileParser::read($file)))
                ->renamed(['id' => 'id', 'name' => 'fullName', 'email' => 'eMail'])
        );
    }

    public function testRenamedCountsOnlyTheDeclaredProperties(): void
    {
        // A parameter, a variable in a method, a variable in a string, and a
        // variable after the class are not properties. $late comes after a
        // method, so the read must find the end of each method.
        $file = $this->file(
            $this->base(
                "    public ?int \$id = null;\n\n"
                . "    public function name(string \$a): string\n    {\n        \$b = \$a;\n\n"
                . "        return \"{\$b}\";\n    }\n\n"
                . "    public ?string \$late = null;\n"
            ) . "if (true) {\n    \$c = 1;\n}\n"
        );

        $next = ['a' => 'x', 'b' => 'y', 'c' => 'z', 'id' => 'code', 'late' => 'later'];

        $this->assertSame(
            ['id' => ['id', 'code'], 'late' => ['late', 'later']],
            (new BaseChanges(BaseFileParser::read($file)))->renamed($next)
        );
    }

    public function testRenamedFindsNothingWithNoBase(): void
    {
        $this->assertSame(
            [],
            (new BaseChanges(BaseFileParser::read($this->root . '/Missing.php')))->renamed(['id' => 'code'])
        );
    }

    /**
     * @dataProvider columnMapsThatCrestCannotRead
     */
    public function testRenamedIsNullForAColumnMapThatCrestCannotRead(string $method): void
    {
        $file = $this->file($this->base("    public ?int \$code = null;\n\n" . $method));

        $this->assertNull((new BaseChanges(BaseFileParser::read($file)))->renamed(['id' => 'id']));
    }

    public function testRenamedReadsAColumnMapWithNoLastComma(): void
    {
        $file = $this->file(
            $this->base(
                "    public ?int \$code = null;\n\n"
                . "    public function columnMap(): array\n    {\n        return ['id' => 'code'];\n    }\n"
            )
        );

        $this->assertSame(
            ['id' => ['code', 'id']],
            (new BaseChanges(BaseFileParser::read($file)))->renamed(['id' => 'id'])
        );
    }

    public function testRenamedSkipsAClassConstantBeforeTheClass(): void
    {
        // A published model-base can have Foo::class before the class. With
        // TOKEN_PARSE, PHP gives T_STRING for that class, not T_CLASS, so the
        // read starts at the class itself.
        $file = $this->file(
            "<?php\n\n/**\n * " . ArtifactWriter::MARKER . " Do not edit this file.\n */\n"
            . "#[Foo(Bar::class)]\nabstract class Base\n{\n"
            . "    public ?int \$id = null;\n    public ?string \$first_name = null;\n}\n"
        );

        $this->assertSame(
            ['first_name' => ['first_name', 'firstName']],
            (new BaseChanges(BaseFileParser::read($file)))->renamed(['id' => 'id', 'first_name' => 'firstName'])
        );
    }

    public function testRenamedWithNoColumnMapComparesWithTheProperties(): void
    {
        // With no columnMap(), each property has the name of its column (#50
        // to #52). A column that the base does not declare is new.
        $file = $this->file($this->base("    public ?int \$id = null;\n    public ?string \$first_name = null;\n"));

        $this->assertSame(
            ['first_name' => ['first_name', 'firstName']],
            (new BaseChanges(BaseFileParser::read($file)))
                ->renamed(['id' => 'id', 'first_name' => 'firstName', 'nick_name' => 'nickName'])
        );
    }

    public function testTheMethodsAreRemovedWhenTheKeyIsOff(): void
    {
        // Only a property whose getter the old base declares gets a line.
        $file = $this->file(
            $this->base(
                "    protected ?int \$id = null;\n    protected ?string \$first_name = null;\n\n" . self::METHODS
            )
        );

        $this->assertSame(
            ['first_name' => ['FirstName', null]],
            (new BaseChanges(BaseFileParser::read($file)))
                ->renamedMethods(['id' => 'id', 'first_name' => 'first_name'], false)
        );
    }

    public function testTheMethodsOfARenamedPropertyAreRenamed(): void
    {
        $file = $this->file(
            $this->base(
                "    protected ?string \$fname = null;\n\n"
                . "    public function getFname(): ?string\n    {\n        return \$this->fname;\n    }\n\n"
                . "    public function setFname(?string \$value): static\n    {\n        \$this->fname = \$value;\n\n"
                . "        return \$this;\n    }\n\n"
                . "    public function columnMap(): array\n    {\n        return [\n"
                . "            'first_name' => 'fname',\n        ];\n    }\n"
            )
        );

        $this->assertSame(
            ['first_name' => ['Fname', 'GivenName']],
            (new BaseChanges(BaseFileParser::read($file)))->renamedMethods(['first_name' => 'givenName'], true)
        );
    }

    /**
     * @dataProvider withoutAccessorsBases
     */
    public function testWithoutAccessors(?string $body, bool $expected): void
    {
        $file = null === $body ? $this->root . '/Missing.php' : $this->file($this->base($body));

        $this->assertSame($expected, (new BaseChanges(BaseFileParser::read($file)))->withoutAccessors());
    }

    /**
     * A base with the marker, no attributes, and the body of the class.
     */
    private function base(string $body): string
    {
        return "<?php\n\n/**\n * " . ArtifactWriter::MARKER . " Do not edit this file.\n */\n"
            . "abstract class Base\n{\n" . $body . "}\n";
    }

    /**
     * Writes Base.php into the scratch folder, and gives its path.
     */
    private function file(string $contents): string
    {
        $file = $this->root . '/Base.php';

        file_put_contents($file, $contents);

        return $file;
    }
}
