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

namespace Crest\Catalog\Exceptions;

use Crest\Contracts\Catalog\Exceptions\CatalogThrowable;
use Exception as BaseException;

/**
 * The base of the errors of the catalog component: stub lists that crest
 * cannot find or read, or a flavor that has no list.
 */
class Exception extends BaseException implements CatalogThrowable
{
}
