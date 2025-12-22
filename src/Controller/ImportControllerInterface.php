<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Controller;

use JG\BatchEntityImportBundle\Import\ImportHandler;
use Psr\Container\ContainerInterface;

/**
 * Controller implementing this interface (and registered as autoconfigured service) gets
 * all import configurations and import handler from container.
 * Methods are implemented by ImportControllerTrait.
 */
interface ImportControllerInterface
{
    /**
     * @param ContainerInterface $importConfigurations import configurations indexed by their service ids (classes)
     */
    public function setImportConfigurations(ContainerInterface $importConfigurations): void;

    public function setImportHandler(ImportHandler $importHandler): void;
}
