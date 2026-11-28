<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Controller;

use JG\SonataBatchEntityImportBundle\Tests\AbstractWebTestCase;
use JG\SonataBatchEntityImportBundle\Tests\DatabaseLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * Permissions checked by role security handler of Sonata (see tests/config/security.yaml).
 */
class ImportSecurityTest extends AbstractWebTestCase
{
    private const string LIST_URL = '/jg_sonata_batch_entity_import_bundle/user/list';
    private const string IMPORT_URL = '/jg_sonata_batch_entity_import_bundle/user/import';
    private const string IMPORT_SAVE_URL = '/jg_sonata_batch_entity_import_bundle/user/import_save';
    private const array USERS = [
        'importer' => ['ROLE_ADMIN_USER_LIST', 'ROLE_ADMIN_USER_IMPORT'],
        'viewer' => ['ROLE_ADMIN_USER_LIST', 'ROLE_ADMIN_USER_CREATE', 'ROLE_ADMIN_USER_EDIT'],
        'manager' => ['ROLE_ADMIN_USER_ALL'],
    ];
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = $this->createCustomClient(self::bootKernel(['environment' => 'security']));
        self::getContainer()->get(DatabaseLoader::class)->reload();
    }

    #[DataProvider('userWithAccessProvider')]
    public function testUserWithAccessCanImport(string $username): void
    {
        $this->logIn($username);

        $crawler = $this->client->request('GET', self::LIST_URL);
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertCount(1, $crawler->filter(\sprintf('a.sonata-action-element[href="%s"]', self::IMPORT_URL)));

        $this->client->request('GET', self::IMPORT_URL);
        self::assertTrue($this->client->getResponse()->isSuccessful());

        $this->client->submitForm('btn-submit', ['file_import[file]' => __DIR__ . '/../Fixtures/Resources/test.csv']);
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertCount(1, $this->client->getCrawler()->filter('form[name="matrix"]'));
    }

    public static function userWithAccessProvider(): iterable
    {
        yield 'IMPORT role' => ['importer'];
        // ALL role of admin includes all its permissions, also custom ones
        yield 'ALL role' => ['manager'];
    }

    public function testUserWithoutImportPermissionCanNotImport(): void
    {
        // permissions to create and edit records are not enough
        $this->logIn('viewer');

        $crawler = $this->client->request('GET', self::LIST_URL);
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertCount(0, $crawler->filter(\sprintf('a[href="%s"]', self::IMPORT_URL)));

        $this->client->request('GET', self::IMPORT_URL);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());

        $this->client->request('POST', self::IMPORT_SAVE_URL);
        self::assertSame(403, $this->client->getResponse()->getStatusCode());
    }

    private function logIn(string $username): void
    {
        // the same password and roles as in tests/config/security.yaml, otherwise user is logged out when token is refreshed
        $this->client->loginUser(new InMemoryUser($username, 'test', self::USERS[$username]), 'admin');
    }
}
