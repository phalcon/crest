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

use Crest\Console\Input;
use Crest\Console\Output;
use Crest\Contracts\Flavor\HasModels;
use Crest\Creation\Exceptions\NotAPhpVersion;
use Crest\Creation\Exceptions\PhalconNotChecked;
use Crest\Creation\Exceptions\PhpTooOld;
use Crest\Flavor\Flavors;
use Crest\Project\ClassName;
use Crest\Project\Runtime;

use function array_key_exists;
use function array_keys;
use function preg_match;
use function version_compare;

/**
 * The questions of `crest new`. An option answers its question. Each question
 * shows the default of its option. Without interaction, the default is the
 * answer.
 */
final class ProjectQuestions
{
    /**
     * The oldest PHP for a new project. The project requires crest as a dev
     * dependency, and crest needs PHP 8.2.
     */
    public const PHP_FLOOR = '8.2';

    /**
     * major.minor only, with no leading zeros. The Dockerfile base image
     * `php:<version>-cli` has no patch tags, and composer.json uses the same
     * value.
     */
    private const PHP = '/^[1-9]\d*\.(?:0|[1-9]\d*)\z/';

    public function __construct(private readonly Input $input, private readonly Output $output)
    {
    }

    /**
     * major.minor, and not older than the generated code needs.
     */
    private static function php(string $version): string
    {
        if (0 === preg_match(self::PHP, $version)) {
            throw new NotAPhpVersion($version);
        }

        if (true === version_compare($version, self::PHP_FLOOR, '<')) {
            throw new PhpTooOld($version);
        }

        return $version;
    }

    /**
     * The answers of the questions, in their order. The flavor first: its
     * skeleton has the files, the values and the first artifacts of the
     * project.
     */
    public function answers(string $name): Answers
    {
        $skeleton = Skeletons::for(
            true === $this->input->hasOption('flavor')
                ? $this->input->optionString('flavor')
                : $this->output->choice('Flavor', Skeletons::flavors(), $this->input->optionString('flavor'))
        );

        // Before the other questions: a refused engine asks nothing more.
        $engine = $skeleton->engines()->choose($this->output, $this->input->optionStringOrNull('template-engine'));

        $namespace = true === $this->input->hasOption('namespace')
            ? ClassName::namespace($this->input->optionString('namespace'))
            : Questions::namespace($this->output, $this->input->optionString('namespace'));

        $php = self::php(
            true === $this->input->hasOption('php')
                ? $this->input->optionString('php')
                : $this->output->ask(
                    'PHP version',
                    $this->input->optionString('php'),
                    Questions::checkWith(self::php(...))
                )
        );

        $variant = true === $this->input->hasOption('phalcon')
            ? $this->input->optionString('phalcon')
            : $this->output->choice(
                'Phalcon version',
                array_keys(ProjectFiles::PHALCON),
                $this->input->optionString('phalcon')
            );

        // Only a direct call of handle() can give an unknown version: the
        // kernel applies the rules first.
        if (false === array_key_exists($variant, ProjectFiles::PHALCON)) {
            throw new PhalconNotChecked($variant);
        }

        $runtime = Questions::runtime(
            $this->output,
            Runtime::docker(),
            $this->input->optionStringOrNull('runtime'),
            $this->input->optionStringOrNull('service')
        );

        $database = DatabaseChoice::select(
            true === $this->input->hasOption('database')
                ? $this->input->optionString('database')
                : $this->output->choice('Database', DatabaseChoice::names(), $this->input->optionString('database'))
        );

        return new Answers($name, $skeleton->flavor(), $namespace, $php, $variant, $runtime, $engine, $database);
    }

    /**
     * The models.camelCase answer of an MVC, CLI or Micro project. Null for ADR:
     * make:model does not support ADR, so crest.php gets no models key.
     * --camel-case answers it.
     * A project without a database has no tables yet, so it gets false with
     * no question.
     */
    public function camelCase(Answers $answers): ?bool
    {
        if (false === Flavors::of($answers->flavor) instanceof HasModels) {
            return null;
        }

        if (true === $this->input->option('camel-case')) {
            return true;
        }

        if (DatabaseChoice::NONE === $answers->database) {
            return false;
        }

        return 'yes' === $this->output->choice('Property names in camelCase', ['no', 'yes'], 'no');
    }

    /**
     * The models.getSet answer of an MVC, CLI or Micro project (#70), with the
     * rules of camelCase(): null for ADR, true for --get-set, false with no
     * database, else the question.
     */
    public function getSet(Answers $answers): ?bool
    {
        if (false === Flavors::of($answers->flavor) instanceof HasModels) {
            return null;
        }

        if (true === $this->input->option('get-set')) {
            return true;
        }

        if (DatabaseChoice::NONE === $answers->database) {
            return false;
        }

        return 'yes' === $this->output->choice('Protected properties with a getter and a setter', ['no', 'yes'], 'no');
    }
}
