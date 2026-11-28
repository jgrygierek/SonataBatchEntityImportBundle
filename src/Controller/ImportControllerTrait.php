<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Controller;

use JG\BatchEntityImportBundle\Controller\ImportControllerTrait as BaseImportControllerTrait;
use JG\BatchEntityImportBundle\Import\ImportHandler;
use JG\BatchEntityImportBundle\Model\Configuration\ImportConfigurationInterface;
use JG\SonataBatchEntityImportBundle\Admin\AdminImportExtension;
use JG\SonataBatchEntityImportBundle\Admin\AdminWithImportInterface;
use LogicException;
use Psr\Container\ContainerInterface;
use Sonata\AdminBundle\Admin\AdminInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Has to be used by controller which extends Sonata CRUDController.
 * Configuration of import is selected by admin (AdminWithImportInterface), so one controller can be used by many admins.
 */
trait ImportControllerTrait
{
    use BaseImportControllerTrait;

    private ?ContainerInterface $importConfigurations = null;

    /**
     * Called by container for controller implementing ImportControllerInterface.
     */
    public function setImportConfigurations(ContainerInterface $importConfigurations): void
    {
        $this->importConfigurations = $importConfigurations;
    }

    public function importAction(Request $request): Response
    {
        $this->checkImportAccess();

        return $this->doImport($request);
    }

    public function importSaveAction(Request $request): Response
    {
        $this->checkImportAccess();

        return $this->doImportSave($request);
    }

    /**
     * Configuration set directly (e.g. by #[AsImportController] attribute) has priority,
     * otherwise configuration returned by admin is used.
     * Configuration is not stored in controller, because the same instance of controller is used by many admins.
     *
     * @throws LogicException
     */
    protected function getImportConfiguration(): ImportConfigurationInterface
    {
        if ($this->importConfiguration instanceof ImportConfigurationInterface) {
            return $this->importConfiguration;
        }

        $admin = $this->getImportAdmin();

        if (!$this->importConfigurations instanceof ContainerInterface) {
            throw new LogicException(\sprintf('Import configurations are not set. Implement "%s" in "%s" and make sure that it is registered as autoconfigured service.', ImportControllerInterface::class, static::class));
        }

        $class = $admin->getImportConfigurationClassName();
        if (!$this->importConfigurations->has($class)) {
            throw new LogicException(\sprintf('Import configuration "%s" not found. Make sure that it is registered as autoconfigured service.', $class));
        }

        $configuration = $this->importConfigurations->get($class);
        if (!$configuration instanceof ImportConfigurationInterface) {
            throw new LogicException(\sprintf('Import configuration "%s" has to implement "%s".', $class, ImportConfigurationInterface::class));
        }

        return $configuration;
    }

    /**
     * Overridden only to point to the way of configuration used in Sonata, instead of #[AsImportController] attribute.
     *
     * @throws LogicException
     */
    protected function getImportHandler(): ImportHandler
    {
        return $this->importHandler ?? throw new LogicException(\sprintf('Import handler is not set. Implement "%s" in "%s" and make sure that it is registered as autoconfigured service.', ImportControllerInterface::class, static::class));
    }

    protected function redirectToImport(): RedirectResponse
    {
        return new RedirectResponse($this->admin->generateUrl('import'));
    }

    protected function getMatrixSaveActionUrl(): string
    {
        return $this->admin->generateUrl('import_save');
    }

    /**
     * @param array<string, mixed> $parameters
     */
    protected function prepareView(string $view, array $parameters = []): Response
    {
        $parameters['action'] = 'import';

        return $this->renderWithExtraParams($view, $parameters);
    }

    protected function getSelectFileTemplateName(): string
    {
        return $this->getSonataTemplateName('select_file');
    }

    protected function getMatrixEditTemplateName(): string
    {
        return $this->getSonataTemplateName('edit_matrix');
    }

    /**
     * @throws LogicException
     */
    private function getSonataTemplateName(string $name): string
    {
        $template = $this->getParameter('sonata_batch_entity_import.templates.' . $name);
        if (!\is_string($template)) {
            throw new LogicException(\sprintf('Template "%s" is not configured.', $name));
        }

        return $template;
    }

    /**
     * Admin is checked before access, because only admin implementing AdminWithImportInterface has "import" action in access mapping.
     *
     * @throws LogicException
     */
    private function checkImportAccess(): void
    {
        $this->getImportAdmin()->checkAccess(AdminImportExtension::ACCESS_ACTION);
    }

    /**
     * @return AdminInterface<object>&AdminWithImportInterface
     *
     * @throws LogicException
     */
    private function getImportAdmin(): AdminInterface
    {
        if (!$this->admin instanceof AdminWithImportInterface) {
            throw new LogicException(\sprintf('Admin "%s" has to implement "%s".', get_debug_type($this->admin), AdminWithImportInterface::class));
        }

        return $this->admin;
    }
}
