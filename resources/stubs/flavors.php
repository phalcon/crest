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

/*
 * The stub list of each flavor: each stub that the flavor uses. An entry is
 * the folder and the file of the stub in this folder, with no .stub. The file
 * part is the name of the stub.
 *
 * Two names can share one file when they share one text. Then the file is the
 * key, and the value lists the names. The file has a name of its own, so a
 * copy that a project keeps under one of the names is not the file of the
 * other name. The names have the prefix of the file (fragment-, project-).
 *
 * The folders are only storage. A file that one flavor uses is in the folder
 * of that flavor. A file that two or more flavors use is in shared/.
 *
 * The flavors are in byte order. The entries of each list are in the byte
 * order of their files, and the names of an entry are in byte order.
 */
return [
    'adr' => [
        'adr/action',
        'adr/action-view',
        'adr/fragment-action-attribute',
        'adr/fragment-action-param',
        'adr/fragment-action-params',
        'adr/fragment-guidance-action-view',
        'adr/fragment-guidance-database-no-front',
        'adr/fragment-guidance-middleware',
        'adr/fragment-guidance-register'          => ['fragment-guidance-database', 'fragment-guidance-provider'],
        'adr/fragment-guidance-register-override' => [
            'fragment-guidance-database-override',
            'fragment-guidance-provider-override',
        ],
        'adr/fragment-guidance-repository',
        'adr/middleware',
        'adr/project-front',
        'adr/project-provider-db',
        'adr/project-provider-db-sqlite',
        'adr/project-readme',
        'adr/provider',
        'adr/repository',
        'adr/repository-base',
        'adr/responder',
        'shared/command',
        'shared/fragment-guidance-command',
        'shared/project-compose',
        'shared/project-compose-mariadb',
        'shared/project-compose-mysql',
        'shared/project-compose-pgsql',
        'shared/project-compose-ports',
        'shared/project-composer',
        'shared/project-config',
        'shared/project-dockerfile',
        'shared/project-dockerfile-command',
        'shared/project-env',
        'shared/project-env-database',
        'shared/project-env-port',
        'shared/project-env-sqlite',
        'shared/project-gitignore',
        'shared/project-htrouter',
        'shared/project-index',
        'shared/project-launcher',
    ],
    'cli' => [
        'cli/fragment-guidance-task',
        'cli/project-cli',
        'cli/project-compose-ports',
        'cli/project-dockerfile-command',
        'cli/project-env-port',
        'cli/project-front',
        'cli/project-readme',
        'cli/task',
        'shared/command',
        'shared/fragment-guidance-command',
        'shared/fragment-guidance-database-no-front',
        'shared/fragment-guidance-register' => ['fragment-guidance-database', 'fragment-guidance-provider'],
        'shared/fragment-model-belongs-to',
        'shared/fragment-model-column-map',
        'shared/fragment-model-get-set',
        'shared/fragment-model-has-many',
        'shared/fragment-model-property',
        'shared/fragment-model-schema',
        'shared/model',
        'shared/model-base',
        'shared/project-compose',
        'shared/project-compose-mariadb',
        'shared/project-compose-mysql',
        'shared/project-compose-pgsql',
        'shared/project-composer',
        'shared/project-config',
        'shared/project-dockerfile',
        'shared/project-env',
        'shared/project-env-database',
        'shared/project-env-sqlite',
        'shared/project-gitignore',
        'shared/project-launcher',
        'shared/project-provider-db',
        'shared/project-provider-db-sqlite',
        'shared/project-provider-dispatcher',
        'shared/provider',
    ],
    'mvc' => [
        'mvc/controller',
        'mvc/controller-base',
        'mvc/fragment-guidance-controller',
        'mvc/fragment-guidance-controller-module',
        'mvc/fragment-guidance-controller-module-no-views',
        'mvc/fragment-guidance-controller-no-views',
        'mvc/fragment-guidance-module',
        'mvc/fragment-guidance-module-no-views',
        'mvc/fragment-guidance-scaffold',
        'mvc/fragment-guidance-scaffold-module',
        'mvc/module',
        'mvc/module-no-views',
        'mvc/project-front',
        'mvc/project-none-controller',
        'mvc/project-phtml-index',
        'mvc/project-phtml-layout',
        'mvc/project-phtml-provider',
        'mvc/project-provider-url',
        'mvc/project-readme',
        'mvc/project-volt-index',
        'mvc/project-volt-layout',
        'mvc/project-volt-provider',
        'mvc/scaffold-controller',
        'mvc/scaffold-form',
        'mvc/scaffold-form-base',
        'mvc/scaffold-view-edit',
        'mvc/scaffold-view-index',
        'mvc/scaffold-view-new',
        'mvc/scaffold-volt-view-edit',
        'mvc/scaffold-volt-view-index',
        'mvc/scaffold-volt-view-new',
        'shared/command',
        'shared/fragment-guidance-command',
        'shared/fragment-guidance-database-no-front',
        'shared/fragment-guidance-register' => ['fragment-guidance-database', 'fragment-guidance-provider'],
        'shared/fragment-model-belongs-to',
        'shared/fragment-model-column-map',
        'shared/fragment-model-get-set',
        'shared/fragment-model-has-many',
        'shared/fragment-model-property',
        'shared/fragment-model-schema',
        'shared/model',
        'shared/model-base',
        'shared/project-compose',
        'shared/project-compose-mariadb',
        'shared/project-compose-mysql',
        'shared/project-compose-pgsql',
        'shared/project-compose-ports',
        'shared/project-composer',
        'shared/project-config',
        'shared/project-dockerfile',
        'shared/project-dockerfile-command',
        'shared/project-env',
        'shared/project-env-database',
        'shared/project-env-port',
        'shared/project-env-sqlite',
        'shared/project-gitignore',
        'shared/project-htrouter',
        'shared/project-index',
        'shared/project-launcher',
        'shared/project-provider-db',
        'shared/project-provider-db-sqlite',
        'shared/project-provider-dispatcher',
        'shared/provider',
    ],
];
