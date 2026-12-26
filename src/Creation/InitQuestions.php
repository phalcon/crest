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

use Crest\Console\Output;
use Crest\Contracts\Flavor\HasModels;
use Crest\Flavor\Flavor;
use Crest\Flavor\Flavors;
use Crest\Project\Psr4Map;

use function array_map;
use function glob;

/**
 * The questions of `crest init`, in their order. Each question proposes the
 * value that Survey finds in the project. --no-interaction accepts each
 * proposal.
 */
final class InitQuestions
{
    /**
     * The database: the last question, as in `crest new` (#95).
     */
    public static function database(Output $output): DatabaseChoice
    {
        return DatabaseChoice::select(
            $output->choice('Database', DatabaseChoice::names(), DatabaseChoice::NONE->value)
        );
    }

    /**
     * The settings of crest.php: the namespace, the flavor, the front
     * controller, each path and the runtime, in this order.
     *
     * @param Flavor|null $chosen The flavor of --flavor. Null asks for it.
     */
    public static function settings(Output $output, string $root, ?Flavor $chosen): Settings
    {
        $flavors   = array_map(Flavor::from(...), Skeletons::flavors());
        $proposal  = Survey::settings($root, $flavors);
        $namespace = Questions::namespace($output, $proposal->namespace, $root);
        $folder    = Psr4Map::of($root)->folderOf($namespace);

        // The proposals follow the namespace answer: the flavor, the front
        // controller and the paths come from its folder.
        $flavor = $chosen ?? Flavor::from(
            $output->choice('Flavor', Skeletons::flavors(), Survey::flavor($root, $folder, $flavors)->value)
        );

        $bootstrap = Questions::bootstrap($output, Survey::bootstrap($root, $namespace, $folder));
        $paths     = [];

        foreach (Survey::paths($root, $folder, $flavor) as $key => $path) {
            $paths[$key] = Questions::path($output, $root, $key, $path);
        }

        $runtime = Questions::runtime($output, $proposal->runtime);

        return new Settings(
            $flavor,
            $namespace,
            $bootstrap,
            $paths,
            $runtime,
            // An existing MVC, CLI or Micro project has models: false keeps their
            // property names. ADR gets no models key. With no getSet answer,
            // Settings writes getSet false, which keeps the public properties
            // (#70).
            Flavors::of($flavor) instanceof HasModels ? false : null,
            engine: self::engine($root, $paths['views'] ?? false)
        );
    }

    /**
     * Volt when the views folder, or a folder in it, has a .volt file (#85).
     * Else null: no templateEngine key, which is phtml. A project with no
     * views folder gets null.
     */
    private static function engine(string $root, false | string $views): ?string
    {
        if (false === $views) {
            return null;
        }

        $folder = $root . '/' . $views;
        $files  = [...(glob($folder . '/*.volt') ?: []), ...(glob($folder . '/*/*.volt') ?: [])];

        return [] === $files ? null : TemplateEngines::VOLT;
    }
}
