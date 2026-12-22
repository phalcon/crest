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

namespace Crest\Creation;

use Crest\Contracts\Creation\Skeleton;
use Crest\Flavor\Flavor;
use Crest\Project\Config;
use Crest\Stub\Stub;

use function sprintf;

/**
 * The ADR project of `new`: a seed action answers GET /. ADR has no views,
 * so it has no engines. With a database, DbProvider sets the db service, and
 * the front registers it in registerProviders() (#54).
 */
final class AdrSkeleton implements Skeleton
{
    /**
     * The class of the seed action, which answers GET /. This is a copy of the
     * framework routing rule, because there is no vendor/ to ask yet.
     * GeneratedProjectTest sends GET / through the generated application to
     * make sure that the copy is correct.
     */
    private const SEED = 'Get';

    public function engines(): TemplateEngines
    {
        return new TemplateEngines($this->flavor(), []);
    }

    public function entry(): string
    {
        return $this->actionPath() . '/' . self::SEED . '.php';
    }

    public function files(Answers $answers): array
    {
        $database = (new DatabaseFiles($answers->database))->provider();

        return null === $database
            ? ProjectFiles::WEB
            : [...ProjectFiles::WEB, $database => $this->providerPath() . '/DbProvider.php'];
    }

    public function flavor(): Flavor
    {
        return Flavor::ADR;
    }

    /**
     * The seed action uses the usual action stub. Convention cannot name it,
     * because Convention asks the router, and there is no vendor/ yet.
     */
    public function seed(Stub $stub, Answers $answers): array
    {
        return [
            $this->entry() => $stub->render(
                'action',
                [
                    'attributes' => '',
                    'class'      => self::SEED,
                    'namespace'  => $this->actionNamespace($answers),
                    'params'     => '',
                ]
            ),
        ];
    }

    public function values(Answers $answers): array
    {
        return [
            ...ProjectFiles::webValues(),
            'actionNamespace'   => $this->actionNamespace($answers),
            'actionPath'        => $this->actionPath(),
            'providerNamespace' => $this->providerNamespace($answers),
            'registerProviders' => $this->registerProviders($answers),
            'seed'              => self::SEED,
        ];
    }

    private function actionNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Action';
    }

    /**
     * Where the actions go, relative to the project root. The seed action and
     * the front controller use it.
     */
    private function actionPath(): string
    {
        return Config::defaultPaths(Flavor::ADR)['action'];
    }

    private function providerNamespace(Answers $answers): string
    {
        return $answers->namespace . '\\Provider';
    }

    /**
     * Where the providers go, relative to the project root.
     */
    private function providerPath(): string
    {
        return Config::defaultPaths(Flavor::ADR)['provider'];
    }

    /**
     * The registerProviders() override of the front, after getApplication(),
     * in the form that make:provider prints. The full class name means that
     * the front needs no new use line. The SQLite provider gets the project
     * root, because DB_NAME is relative to it. Empty without a database.
     */
    private function registerProviders(Answers $answers): string
    {
        if (DatabaseChoice::NONE === $answers->database) {
            return '';
        }

        return sprintf(
            "\n"
            . "    protected function registerProviders(Container \$container): void\n"
            . "    {\n"
            . "        parent::registerProviders(\$container);\n"
            . "\n"
            . "        (new \\%s\\DbProvider(%s))->provide(\$container);\n"
            . "    }\n",
            $this->providerNamespace($answers),
            (new DatabaseFiles($answers->database))->arguments()
        );
    }
}
