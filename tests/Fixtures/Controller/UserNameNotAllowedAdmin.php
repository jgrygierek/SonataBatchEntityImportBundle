<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Fixtures\Controller;

use JG\SonataBatchEntityImportBundle\Admin\AdminWithImportInterface;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Configuration\UserNameNotAllowedImportConfiguration;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Entity\User;
use Sonata\AdminBundle\Admin\AbstractAdmin;

/**
 * @extends AbstractAdmin<User>
 */
class UserNameNotAllowedAdmin extends AbstractAdmin implements AdminWithImportInterface
{
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'user-name-not-allowed';
    }

    protected function generateBaseRouteName(bool $isChildAdmin = false): string
    {
        return 'user_name_not_allowed';
    }

    public function getImportConfigurationClassName(): string
    {
        return UserNameNotAllowedImportConfiguration::class;
    }
}
