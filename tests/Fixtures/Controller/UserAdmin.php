<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Fixtures\Controller;

use JG\SonataBatchEntityImportBundle\Admin\AdminWithImportInterface;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Configuration\UserImportConfiguration;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Entity\User;
use Sonata\AdminBundle\Admin\AbstractAdmin;

/**
 * @extends AbstractAdmin<User>
 */
class UserAdmin extends AbstractAdmin implements AdminWithImportInterface
{
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'user';
    }

    public function getImportConfigurationClassName(): string
    {
        return UserImportConfiguration::class;
    }
}
