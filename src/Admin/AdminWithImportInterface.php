<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Admin;

use JG\BatchEntityImportBundle\Model\Configuration\ImportConfigurationInterface;

/**
 * Admin implementing this interface gets import routes, button and controller (if it uses default controller of Sonata).
 */
interface AdminWithImportInterface
{
    /**
     * @return class-string<ImportConfigurationInterface> class of import configuration, it has to be registered as autoconfigured service
     */
    public function getImportConfigurationClassName(): string;
}
