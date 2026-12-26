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

use Crest\Creation\Answers;
use Crest\Creation\DatabaseChoice;
use Crest\Creation\TemplateEngines;
use Crest\Creation\ViewFiles;
use Crest\Flavor\Flavor;
use Crest\Project\Runtime;
use PHPUnit\Framework\TestCase;

/**
 * What a template engine puts in a project (#17): the stub of ViewProvider,
 * its lines in the front and the .gitignore of the Volt cache.
 */
final class ViewFilesTest extends TestCase
{
    public function testAStubOfTheEngineHasTheEngineAfterThePrefix(): void
    {
        $this->assertSame('project-volt-layout', (new ViewFiles('volt'))->stub('layout'));
        // MVC with no views seeds the controller that returns JSON.
        $this->assertSame('project-none-controller', (new ViewFiles('none'))->stub('controller'));
    }

    public function testNoneHasNoViewFilesAndNoLines(): void
    {
        $views = new ViewFiles('none');

        $this->assertFalse($views->hasViews());
        $this->assertNull($views->provider());
        $this->assertSame([], $views->files());
        $this->assertSame('', $views->providerLine('themes/default'));
        $this->assertSame('', $views->useLine('Acme\\Shop\\Providers'));
    }

    public function testPhtmlGivesItsProviderAndItsLines(): void
    {
        $views = new ViewFiles('phtml');

        $this->assertTrue($views->hasViews());
        $this->assertSame('phtml', $views->engine());
        $this->assertSame('project-phtml-provider', $views->provider());
        $this->assertSame([], $views->files());
        $this->assertSame(
            "            new ViewProvider(\$this->projectRoot . '/app/views'),\n",
            $views->providerLine('app/views')
        );
        $this->assertSame("use Acme\\Shop\\Providers\\ViewProvider;\n", $views->useLine('Acme\\Shop\\Providers'));
    }

    public function testTheEngineIsTheAnswerOrTheDefaultOfTheFlavor(): void
    {
        $engines = new TemplateEngines(Flavor::MVC, ['phtml', 'volt', 'none']);

        $this->assertSame('phtml', ViewFiles::of($engines, $this->answers(null))->engine());
        $this->assertSame('volt', ViewFiles::of($engines, $this->answers('volt'))->engine());
        // A flavor with no engines has no views.
        $this->assertSame(
            'none',
            ViewFiles::of(new TemplateEngines(Flavor::CLI, []), $this->answers(null))->engine()
        );
    }

    public function testVoltGivesItsCacheFolder(): void
    {
        $views = new ViewFiles('volt');

        $this->assertSame('var/cache/volt', ViewFiles::VOLT_CACHE);
        $this->assertSame('project-volt-provider', $views->provider());
        $this->assertSame(['var/cache/volt/.gitignore' => "*\n!.gitignore\n"], $views->files());
        $this->assertSame(
            "            new ViewProvider(\$this->projectRoot . '/themes/default', "
            . "\$this->projectRoot . '/var/cache/volt'),\n",
            $views->providerLine('themes/default')
        );
    }

    private function answers(?string $engine): Answers
    {
        return new Answers(
            'shop',
            Flavor::MVC,
            'Acme\\Shop',
            '8.4',
            'v5',
            Runtime::docker(),
            $engine,
            DatabaseChoice::NONE
        );
    }
}
