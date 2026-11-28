<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Fixtures\Controller;

use Sonata\AdminBundle\Controller\CRUDController;

/**
 * Custom controller which does not support import.
 *
 * @extends CRUDController<object>
 */
class CrudControllerWithoutImport extends CRUDController
{
}
