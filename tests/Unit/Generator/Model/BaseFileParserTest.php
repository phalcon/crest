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

use Crest\Contracts\Generator\Model\ModelTypes;
use Crest\Generator\Model\BaseFileParser;
use Crest\Generator\Model\Exceptions\AliasNotAName;
use Crest\Generator\Model\Exceptions\AttributeNeedsTwoStrings;
use Crest\Generator\Model\Exceptions\BaseNotValidPhp;
use Crest\Generator\Model\Exceptions\TwoAttributesForOne;
use Crest\Generator\Model\RelationAliases;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Exceptions\FileNotRead;
use Crest\Tests\Support\ScratchDirectory;
use PHPUnit\Framework\TestCase;

use function chmod;
use function file_put_contents;
use function is_readable;
use function preg_quote;

/**
 * What make:model reads from a model base before it writes it again (#51,
 * #53). Each test writes its base into a scratch folder. The attributes of a
 * base start on line 6 (text()).
 *
 * @phpstan-import-type Relation from ModelTypes
 */
final class BaseFileParserTest extends TestCase
{
    use ScratchDirectory;

    private const KEY = 'belongsTo invoices(customer_id) -> customers(id)';

    private const PAYMENTS = 'hasMany payments(invoice_id) -> invoices(id)';

    protected function setUp(): void
    {
        $this->makeScratchDirectory('base-file-parser');
    }

    protected function tearDown(): void
    {
        $this->removeScratchDirectory();
    }

    /**
     * Attributes that are not two plain strings, the key and the alias.
     *
     * @return iterable<string, array{string}>
     */
    public static function argumentsThatAreNotTwoPlainStrings(): iterable
    {
        yield 'no argument list' => ["#[\\Crest\\Attribute\\RelationAlias]\n"];
        yield 'no arguments' => ["#[\\Crest\\Attribute\\RelationAlias()]\n"];
        yield 'one argument' => ["#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "')]\n"];
        yield 'three arguments' => [
            "#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', 'Client', 'Other')]\n",
        ];
        yield 'a constant' => ["#[\\Crest\\Attribute\\RelationAlias(self::KEY, alias: 'Client')]\n"];
        yield 'a concatenation' => [
            "#[\\Crest\\Attribute\\RelationAlias('belongsTo ' . 'x', alias: 'Client')]\n",
        ];
        yield 'double quotes with a backslash' => [
            '#[\\Crest\\Attribute\\RelationAlias("a\\tb", alias: \'Client\')]' . "\n",
        ];
        yield 'a binary string' => [
            "#[\\Crest\\Attribute\\RelationAlias(b'" . self::KEY . "', alias: 'Client')]\n",
        ];
        yield 'an unknown name' => [
            "#[\\Crest\\Attribute\\RelationAlias(name: '" . self::KEY . "', alias: 'Client')]\n",
        ];
        yield 'a name two times' => [
            "#[\\Crest\\Attribute\\RelationAlias(key: '" . self::KEY . "', key: 'Client')]\n",
        ];
    }

    /**
     * The forms that a formatter, an IDE or a developer can give to the
     * attribute. Each one gives self::KEY => 'Client'.
     *
     * @return iterable<string, array{string}>
     */
    public static function formsOfTheAttribute(): iterable
    {
        yield 'both positional' => ["#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', 'Client')]\n"];
        yield 'both named' => [
            "#[\\Crest\\Attribute\\RelationAlias(key: '" . self::KEY . "', alias: 'Client')]\n",
        ];
        yield 'named, in the other order' => [
            "#[\\Crest\\Attribute\\RelationAlias(alias: 'Client', key: '" . self::KEY . "')]\n",
        ];
        yield 'the short name after a use import' => ["#[RelationAlias('" . self::KEY . "', alias: 'Client')]\n"];
        yield 'the name in another case' => [
            "#[\\crest\\attribute\\relationalias('" . self::KEY . "', alias: 'Client')]\n",
        ];
        yield 'lines and comments' => [
            "#[\\Crest\\Attribute\\RelationAlias(\n"
            . "    // the key\n"
            . "    '" . self::KEY . "',\n"
            . "    /* the alias */ alias: /** a doc comment */ 'Client'\n"
            . ")]\n",
        ];
        yield 'a last comma' => ["#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client',)]\n"];
        yield 'double quotes' => ['#[\\Crest\\Attribute\\RelationAlias("' . self::KEY . '", alias: "Client")]' . "\n"];
        yield 'Windows line breaks' => [
            "#[\\Crest\\Attribute\\RelationAlias(\r\n    '" . self::KEY . "',\r\n    alias: 'Client'\r\n)]\r\n",
        ];
        yield 'nested parentheses in another attribute' => [
            "#[Foo((1 + 2) * 3, [4]), \\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client')]\n",
        ];
        yield 'another attribute after it' => [
            "#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client'), Bar]\n",
        ];
    }

    /**
     * The forms of a PropertyName attribute. Each one gives 'first name' =>
     * 'firstName'.
     *
     * @return iterable<string, array{string}>
     */
    public static function formsOfThePropertyName(): iterable
    {
        yield 'both positional' => ["#[\\Crest\\Attribute\\PropertyName('first name', 'firstName')]\n"];
        yield 'both named, in the other order' => [
            "#[\\Crest\\Attribute\\PropertyName(name: 'firstName', column: 'first name')]\n",
        ];
        yield 'the short name after a use import' => ["#[PropertyName('first name', name: 'firstName')]\n"];
        yield 'the name in another case' => [
            "#[\\crest\\attribute\\propertyname('first name', name: 'firstName')]\n",
        ];
    }

    public function testAPropertyNameIsNotCheckedHere(): void
    {
        // ModelNames checks a property name, with the file and the line.
        $file = $this->file($this->text("#[\\Crest\\Attribute\\PropertyName('id', name: '2nd')]\n"));

        $this->assertSame(['id' => ['name' => '2nd', 'line' => 6]], BaseFileParser::read($file)->properties);
    }

    public function testATypedPropertyIsNotAMethod(): void
    {
        // The type comes after `protected`, as the name of a method comes
        // after `function`.
        $file = $this->file(
            $this->head() . "abstract class Base\n{\n    protected string \$label = '';\n\n"
            . "    public function getLabel(): string\n    {\n        return \$this->label;\n    }\n}\n"
        );

        $this->assertSame(['getlabel'], BaseFileParser::read($file)->methods);
    }

    public function testAUseFunctionAtTheEndOfTheFileIsNotAColumnMap(): void
    {
        // `function columnMap` with no `{` and no `;` after it: the read
        // stops at the last token.
        $read = BaseFileParser::read($this->file($this->head() . "use function columnMap ?>\n"));

        $this->assertNull($read->map);
        $this->assertFalse($read->readable);
    }

    public function testAUseFunctionBeforeAReturnIsNotAColumnMap(): void
    {
        // A `;` ends `use function columnMap`, so it has no body, and the
        // `return` after it is not the body of a columnMap().
        $read = BaseFileParser::read(
            $this->file($this->head() . "namespace App {\n    use function columnMap;\n\n    return ['a' => 'b'];\n}\n")
        );

        $this->assertNull($read->map);
        $this->assertFalse($read->readable);
    }

    public function testReadGivesBackAKeyWithAQuoteABackslashAndALineBreak(): void
    {
        $key  = "hasMany notes(it's_id, a\\b, c\nd) -> users(id)";
        $file = $this->file($this->text(RelationAliases::attributes([$this->relation($key, 'Notes')])));

        $this->assertSame([$key => ['alias' => 'Notes', 'line' => 6]], BaseFileParser::read($file)->aliases);
    }

    public function testReadGivesBothKindsOfAttributesInOnePass(): void
    {
        $read = BaseFileParser::read(
            $this->file(
                $this->text(
                    "#[\\Crest\\Attribute\\PropertyName('first name', name: 'firstName'), "
                    . "\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client')]\n"
                    . "#[\\Crest\\Attribute\\PropertyName('USER_ID', name: 'userId')]\n"
                )
            )
        );

        $this->assertSame([self::KEY => ['alias' => 'Client', 'line' => 6]], $read->aliases);
        $this->assertSame(
            ['first name' => ['name' => 'firstName', 'line' => 6], 'USER_ID' => ['name' => 'userId', 'line' => 7]],
            $read->properties
        );
    }

    public function testReadGivesNothingForAFileWithoutTheMarker(): void
    {
        // The file belongs to the developer (#46), so crest does not read it,
        // also when it has an attribute.
        $file = $this->file(
            "<?php\n\n#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client')]\n"
            . "abstract class Base\n{\n}\n"
        );

        $this->assertSame([], BaseFileParser::read($file)->aliases);
    }

    public function testReadGivesNothingForNoFile(): void
    {
        $this->assertSame([], BaseFileParser::read($this->root . '/Missing.php')->aliases);
    }

    public function testReadGivesTheAliasAndTheLineOfEachAttribute(): void
    {
        $attributes = RelationAliases::attributes(
            [$this->relation(self::KEY, 'Customer'), $this->relation(self::PAYMENTS, 'Payments')]
        );

        $this->assertSame(
            [
                self::KEY      => ['alias' => 'Customer', 'line' => 6],
                self::PAYMENTS => ['alias' => 'Payments', 'line' => 7],
            ],
            BaseFileParser::read($this->file($this->text($attributes)))->aliases
        );
    }

    public function testReadReportsAFileItCouldNotRead(): void
    {
        $file = $this->file($this->text(''));
        chmod($file, 0o000);

        // root can read a file with mode 000, so the test proves nothing then.
        if (true === is_readable($file)) {
            // Windows keeps the file readable, but read-only. The scratch
            // folder can be removed only with its mode back.
            chmod($file, 0o644);
            $this->markTestSkipped('this user can read a file with mode 000');
        }

        $this->expectException(FileNotRead::class);
        $this->expectExceptionMessage('could not read ' . $file);

        BaseFileParser::read($file);
    }

    public function testReadSkipsOtherAttributes(): void
    {
        // Only the name RelationAlias, after the last \, counts.
        $file = $this->file(
            $this->text(
                "#[Foo('" . self::KEY . "', alias: 'Client')]\n"
                . "#[\\App\\MyRelationAlias('" . self::KEY . "', alias: 'Client')]\n"
            )
        );

        $this->assertSame([], BaseFileParser::read($file)->aliases);
    }

    public function testReadStopsOnABaseThatIsNotValidPhp(): void
    {
        // The ) is missing. The text of a ParseError depends on the version
        // of PHP, so the test checks the start and the line.
        $file = $this->file(
            $this->text("#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client']\n")
        );

        $this->expectException(BaseNotValidPhp::class);
        $this->expectExceptionMessageMatches('/^' . preg_quote($file . ' is not valid PHP: ', '/') . '.+ on line 6$/');

        BaseFileParser::read($file);
    }

    public function testReadStopsOnABaseWithACompileError(): void
    {
        // The parser finds two access modifiers, and PHP throws a
        // CompileError, the parent of ParseError. make:model --all fails only
        // this table, so the message names the file (#52).
        $file = $this->file(
            "<?php\n\n/**\n * " . ArtifactWriter::MARKER . " Do not edit this file.\n */\n"
            . "abstract class Base\n{\n    public public \$name;\n}\n"
        );

        $this->expectException(BaseNotValidPhp::class);
        $this->expectExceptionMessageMatches('/^' . preg_quote($file . ' is not valid PHP: ', '/') . '.+ on line 8$/');

        BaseFileParser::read($file);
    }

    public function testReadStopsOnAnAliasThatIsNotAName(): void
    {
        $file = $this->file($this->text("#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: '2nd')]\n"));

        $this->expectException(AliasNotAName::class);
        $this->expectExceptionMessage($file . ", line 6: the alias '2nd' is not a valid name");

        BaseFileParser::read($file);
    }

    public function testReadStopsOnAPropertyNameWithoutTwoPlainStrings(): void
    {
        $file = $this->file($this->text("#[\\Crest\\Attribute\\PropertyName('first name')]\n"));

        $this->expectException(AttributeNeedsTwoStrings::class);
        $this->expectExceptionMessage(
            $file . ', line 6: a PropertyName attribute needs two plain strings (single quotes, '
            . 'or double quotes with no backslash), the column and the name'
        );

        BaseFileParser::read($file);
    }

    public function testReadStopsOnAPropertyNameWithTheArgumentOfARelationAlias(): void
    {
        // key: is an argument of RelationAlias, not of PropertyName.
        $file = $this->file($this->text("#[\\Crest\\Attribute\\PropertyName(key: 'first name', name: 'x')]\n"));

        $this->expectException(AttributeNeedsTwoStrings::class);
        $this->expectExceptionMessage(
            $file . ', line 6: a PropertyName attribute needs two plain strings (single quotes, '
            . 'or double quotes with no backslash), the column and the name'
        );

        BaseFileParser::read($file);
    }

    /**
     * @dataProvider argumentsThatAreNotTwoPlainStrings
     */
    public function testReadStopsOnArgumentsThatAreNotTwoPlainStrings(string $attribute): void
    {
        $file = $this->file($this->text($attribute));

        $this->expectException(AttributeNeedsTwoStrings::class);
        $this->expectExceptionMessage(
            $file . ', line 6: a RelationAlias attribute needs two plain strings (single quotes, '
            . 'or double quotes with no backslash), the key and the alias'
        );

        BaseFileParser::read($file);
    }

    public function testReadStopsOnTwoAttributesForOneKey(): void
    {
        $file = $this->file(
            $this->text(
                "#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Customer')]\n"
                . "#[\\Crest\\Attribute\\RelationAlias('" . self::KEY . "', alias: 'Client')]\n"
            )
        );

        $this->expectException(TwoAttributesForOne::class);
        $this->expectExceptionMessage($file . ", line 7: two RelationAlias attributes for '" . self::KEY . "'");

        BaseFileParser::read($file);
    }

    public function testReadStopsOnTwoPropertyNamesForOneColumn(): void
    {
        $file = $this->file(
            $this->text(
                "#[\\Crest\\Attribute\\PropertyName('first name', name: 'firstName')]\n"
                . "#[\\Crest\\Attribute\\PropertyName('first name', name: 'givenName')]\n"
            )
        );

        $this->expectException(TwoAttributesForOne::class);
        $this->expectExceptionMessage($file . ", line 7: two PropertyName attributes for 'first name'");

        BaseFileParser::read($file);
    }

    /**
     * @dataProvider formsOfTheAttribute
     */
    public function testReadTakesEachFormOfTheAttribute(string $attribute): void
    {
        // In each form, the name of the attribute is on line 6.
        $this->assertSame(
            [self::KEY => ['alias' => 'Client', 'line' => 6]],
            BaseFileParser::read($this->file($this->text($attribute)))->aliases
        );
    }

    /**
     * @dataProvider formsOfThePropertyName
     */
    public function testReadTakesEachFormOfThePropertyName(string $attribute): void
    {
        $this->assertSame(
            ['first name' => ['name' => 'firstName', 'line' => 6]],
            BaseFileParser::read($this->file($this->text($attribute)))->properties
        );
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

    /**
     * The start of a base: the open tag and the marker.
     */
    private function head(): string
    {
        return "<?php\n\n/**\n * " . ArtifactWriter::MARKER . " Do not edit this file.\n */\n";
    }

    /**
     * A relation in the form of ModelRelations. attributes() and note() use
     * only the key and the alias.
     *
     * @return Relation
     */
    private function relation(string $key, string $alias): array
    {
        return [
            'kind'       => 'belongs-to',
            'fields'     => ['customer_id'],
            'class'      => '\\App\\Models\\Customers',
            'referenced' => ['id'],
            'alias'      => $alias,
            'key'        => $key,
        ];
    }

    /**
     * A base with the marker, and the attributes on line 6.
     */
    private function text(string $attributes): string
    {
        return "<?php\n\n/**\n * " . ArtifactWriter::MARKER . " Do not edit this file.\n */\n"
            . $attributes . "abstract class Base\n{\n}\n";
    }
}
