<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use JG\SonataBatchEntityImportBundle\Tests\AbstractWebTestCase;
use JG\SonataBatchEntityImportBundle\Tests\DatabaseLoader;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Entity\User;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class ImportControllerTraitTest extends AbstractWebTestCase
{
    private const string URL = '/jg_sonata_batch_entity_import_bundle/user/import';
    protected KernelBrowser $client;
    protected ?EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = $this->createCustomClient(self::bootKernel());
        $this->entityManager = self::$kernel->getContainer()->get('doctrine.orm.entity_manager');

        $databaseLoader = self::$kernel->getContainer()->get(DatabaseLoader::class);
        $databaseLoader->reload();
    }

    public function testControllerWorksOk(): void
    {
        $repository = $this->entityManager->getRepository(User::class);
        self::assertEmpty($repository->findAll());

        $this->client->request('GET', self::URL);
        self::assertTrue($this->client->getResponse()->isSuccessful());

        $uploadedFile = __DIR__ . '/../Fixtures/Resources/test.csv';
        $crawler = $this->client->submitForm('btn-submit', ['file_import[file]' => $uploadedFile]);

        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertEquals(self::URL, $this->client->getRequest()->getRequestUri());
        self::assertCount(0, $crawler->filter('th .label-danger'));

        $this->client->submitForm('btn-submit');

        self::assertTrue($this->client->getResponse()->isRedirect(self::URL));
        $this->client->followRedirect();
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertStringContainsString('Data has been imported', $this->client->getResponse()->getContent());

        $users = $repository->findAll();
        self::assertCount(2, $users);
        self::assertEquals('user_1', $users[0]->getName());
        self::assertEquals('user_2', $users[1]->getName());
    }

    public function testImportPageInAjaxLayout(): void
    {
        // Sonata uses other layout for AJAX requests, without blocks of standard layout
        $crawler = $this->client->xmlHttpRequest('GET', self::URL);

        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertCount(1, $crawler->filter('form[name="file_import"]'));
        self::assertCount(0, $crawler->filter('.main-header'));
    }

    public function testConfigurationIsSelectedByAdmin(): void
    {
        $url = '/jg_sonata_batch_entity_import_bundle/user-name-not-allowed/import';

        // list is handled by controller of admin, which doesn't support import, but import button is shown
        $crawler = $this->client->request('GET', '/jg_sonata_batch_entity_import_bundle/user-name-not-allowed/list');
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertCount(1, $crawler->filter(\sprintf('a.sonata-action-element[href="%s"]', $url)));

        $this->client->request('GET', $url);
        self::assertTrue($this->client->getResponse()->isSuccessful());

        $uploadedFile = __DIR__ . '/../Fixtures/Resources/test.csv';
        $crawler = $this->client->submitForm('btn-submit', ['file_import[file]' => $uploadedFile]);

        // the same file is imported by the other admin, but configuration of this admin does not allow "name" column,
        // so file without any column which can be imported is rejected
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertStringContainsString('None of the columns of the file can be imported.', $crawler->text());
        self::assertCount(0, $crawler->filter('form[name="matrix"]'));
        self::assertCount(1, $crawler->filter('form[name="file_import"]'));
    }

    public function testDefaultMethods(): void
    {
        $crawler = $this->client->request('GET', '/jg_sonata_batch_entity_import_bundle/user/list');
        self::assertTrue($this->client->getResponse()->isSuccessful());
        // import button is shown only on the list
        self::assertCount(1, $crawler->filter(\sprintf('a.sonata-action-element[href="%s"]', self::URL)));

        $crawler = $this->client->request('GET', '/jg_sonata_batch_entity_import_bundle/user/create');
        self::assertTrue($this->client->getResponse()->isSuccessful());
        self::assertCount(0, $crawler->filter(\sprintf('a[href="%s"]', self::URL)));
    }
}
