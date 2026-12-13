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

namespace Crest\Project;

use Crest\Console\Exceptions\Exception;

use function array_key_exists;
use function is_array;
use function is_string;
use function preg_match;
use function sprintf;
use function var_export;

/**
 * Where the project commands run: on the host, or in a docker compose
 * service. The `runtime` key of crest.php states it:
 *
 *   'runtime' => ['type' => 'docker', 'service' => 'app'],
 *
 * No key means the host. The service is also the service of `install`, with
 * each runtime.
 */
final class Runtime
{
    public const DOCKER = 'docker';

    public const HOST = 'host';

    /**
     * The service that `crest new` writes into docker-compose.yml.
     */
    public const SERVICE = 'app';

    /**
     * A docker compose service name: one rule for `new`, `init` and
     * crest.php.
     */
    private const NAME = '/^[A-Za-z0-9][\w.-]*\z/';

    private function __construct(
        public readonly string $type,
        public readonly string $service,
    ) {
    }

    public static function docker(string $service = self::SERVICE): self
    {
        return new self(self::DOCKER, $service);
    }

    /**
     * The value of the `runtime` key, as crest.php states it. Null when there
     * is no key.
     */
    public static function fromConfig(mixed $declared): self
    {
        if (null === $declared) {
            return self::host();
        }

        if (false === is_array($declared)) {
            throw new Exception("'runtime' must be an array, e.g. ['type' => 'docker', 'service' => 'app']");
        }

        $type    = $declared['type'] ?? null;
        $service = self::service($declared);

        return match ($type) {
            self::DOCKER => self::docker($service),
            self::HOST   => self::host($service),
            null         => throw new Exception("'runtime' needs a 'type': host or docker"),
            default      => throw new Exception(
                sprintf("unknown runtime '%s'; expected host or docker", true === is_string($type) ? $type : '')
            ),
        };
    }

    /**
     * The `runtime` key of a crest.php, and no other key. The other keys
     * belong to the crest of the project, which can be newer than this crest
     * and accept values that this crest does not know.
     */
    public static function fromFile(string $file): self
    {
        /** @var array<string, mixed> $declared */
        $declared = require $file;

        return self::fromConfig($declared['runtime'] ?? null);
    }

    /**
     * The host runtime. Its service is the service of `crest install`.
     */
    public static function host(string $service = self::SERVICE): self
    {
        return new self(self::HOST, $service);
    }

    public static function isService(string $name): bool
    {
        return 1 === preg_match(self::NAME, $name);
    }

    /**
     * The stated service of the key, else app.
     *
     * @param array<mixed> $declared
     */
    private static function service(array $declared): string
    {
        if (false === array_key_exists('service', $declared)) {
            return self::SERVICE;
        }

        $service = $declared['service'];

        if (false === is_string($service) || false === self::isService($service)) {
            throw new Exception("'runtime' service in crest.php must be a service name, e.g. 'app'");
        }

        return $service;
    }

    /**
     * The command line that runs a command where the project runs: in its
     * service for a docker runtime, else on the host. The host can lack the
     * extensions of the project, for example ext-phalcon for v5.
     */
    public function command(string $command): string
    {
        if (true === $this->isDocker()) {
            return sprintf('docker compose exec %s %s', $this->service, $command);
        }

        return $command;
    }

    public function isDocker(): bool
    {
        return self::DOCKER === $this->type;
    }

    /**
     * The value as PHP code, for the crest.php that crest writes.
     */
    public function render(): string
    {
        if (true === $this->isDocker()) {
            return sprintf("['type' => 'docker', 'service' => %s]", var_export($this->service, true));
        }

        if (self::SERVICE === $this->service) {
            return "['type' => 'host']";
        }

        return sprintf("['type' => 'host', 'service' => %s]", var_export($this->service, true));
    }
}
