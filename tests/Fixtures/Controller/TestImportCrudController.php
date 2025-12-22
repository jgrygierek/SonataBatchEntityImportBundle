<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Fixtures\Controller;

use JG\BatchEntityImportBundle\Import\ImportHandler;
use JG\BatchEntityImportBundle\Model\Configuration\ImportConfigurationInterface;
use JG\SonataBatchEntityImportBundle\Controller\ImportCrudController;
use Sonata\AdminBundle\Admin\AdminInterface;

/**
 * Exposes protected methods of controller for unit tests.
 */
class TestImportCrudController extends ImportCrudController
{
    /**
     * @param AdminInterface<object> $admin
     */
    public function setAdmin(AdminInterface $admin): void
    {
        $this->admin = $admin;
    }

    public function exposeImportConfiguration(): ImportConfigurationInterface
    {
        return $this->getImportConfiguration();
    }

    public function exposeImportHandler(): ImportHandler
    {
        return $this->getImportHandler();
    }
}
