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

namespace Crest\Command;

use Crest\Console\Output;
use Crest\Stub\ArtifactWriter;
use Crest\Stub\Outcome;

use function sprintf;

/**
 * The lines for a file that a command wrote or kept: Created and Updated in
 * green, Kept with no color. All go to stdout.
 */
final readonly class OutcomeReport
{
    /**
     * The end of the Kept line of a file that the developer owns.
     */
    public const REPLACE = 'pass --force to replace it';

    public function __construct(private Output $output)
    {
    }

    /**
     * A file that the developer owns: crest writes it once, and --force
     * replaces it.
     *
     * @param string $kept What replaces the file that exists.
     */
    public function once(Outcome $outcome, string $file, string $kept = self::REPLACE): void
    {
        if (Outcome::Kept === $outcome) {
            $this->output->line(sprintf('Kept %s: it exists; %s', $file, $kept));

            return;
        }

        $this->output->success(sprintf('Created %s', $file));
    }

    /**
     * A file that crest owns: crest writes it again while it has the marker
     * line. An unchanged file gives no line.
     */
    public function owned(Outcome $outcome, string $file): void
    {
        if (Outcome::Kept === $outcome) {
            $this->output->line(
                sprintf(
                    'Kept %s: it has no "%s" line, so crest does not change it',
                    $file,
                    ArtifactWriter::MARKER
                )
            );

            return;
        }

        if (Outcome::Unchanged !== $outcome) {
            $this->output->success(sprintf('%s %s', Outcome::Created === $outcome ? 'Created' : 'Updated', $file));
        }
    }
}
