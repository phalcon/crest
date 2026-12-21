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

namespace Crest\Generator\Model;

use Crest\Database\ForeignKeys;

/**
 * The values of ModelReader::read() that are the same for each table of a
 * run.
 */
final readonly class ModelContext
{
    /**
     * @param ModelNames   $names     The names of the run, with the names in the bases of the related tables
     * @param ForeignKeys  $keys      The foreign keys of the database, read one time (#52)
     * @param string       $path      The folder of the models
     * @param string       $namespace The namespace of the models
     * @param string       $command   The command to run again (ModelReader::command())
     * @param list<string> $written   The tables that the run writes
     */
    public function __construct(
        public ModelNames $names,
        public ForeignKeys $keys,
        public string $path,
        public string $namespace,
        public string $command,
        public array $written,
    ) {
    }
}
