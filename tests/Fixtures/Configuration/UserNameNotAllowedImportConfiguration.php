<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Fixtures\Configuration;

use JG\BatchEntityImportBundle\Model\Configuration\AbstractImportConfiguration;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Entity\User;

/**
 * Used by second admin of the same entity, to check that configuration is selected by admin.
 */
class UserNameNotAllowedImportConfiguration extends AbstractImportConfiguration
{
    public function getEntityClassName(): string
    {
        return User::class;
    }

    public function getAllowedColumns(): array
    {
        return ['id'];
    }
}
