<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Controller;

use Sonata\AdminBundle\Controller\CRUDController;

/**
 * Controller of import routes of all admins implementing AdminWithImportInterface (see AdminImportExtension).
 * It extends CRUDController, so admin is configured by Sonata for each request, the same as in other actions.
 *
 * @extends CRUDController<object>
 */
class ImportCrudController extends CRUDController implements ImportControllerInterface
{
    use ImportControllerTrait;
}
