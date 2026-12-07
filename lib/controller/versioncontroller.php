<?php

namespace Sprint\Migration\Controller;

use Bitrix\Main\Engine\Action;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Request;
use CMain;
use Sprint\Migration\ConfigManager;
use Sprint\Migration\Entity\VersionEntity;
use Sprint\Migration\Enum\VersionEnum;
use Sprint\Migration\Exceptions\MigrationException;
use Sprint\Migration\Locale;
use Sprint\Migration\Module;
use Sprint\Migration\Output\OutputMode;
use Sprint\Migration\Output\RestOutput;
use Sprint\Migration\VersionConfig;
use Sprint\Migration\VersionManager;
use Throwable;

/**
 * @publicApi
 * controller: sprint:migration.controller.versioncontroller
 */
class VersionController extends Controller
{
    protected VersionManager $versionManager;
    protected RestOutput $output;
    private ConfigManager $configManager;
    private VersionConfig $versionConfig;

    /**
     * @throws MigrationException
     */
    public function __construct(Request $request = null)
    {
        parent::__construct($request);

        Loc::setCurrentLang(
            $this->getRequest()->get('lang') ?? Locale::getDefaultLang(),
        );

        $this->configManager = ConfigManager::getInstance();

        $this->versionConfig = $this->configManager->get(
            $this->getRequest()->get('config'),
        );

        $this->output = new RestOutput(
            $this->versionConfig->getLogger(),
            OutputMode::fromValue($this->getRequest()->get('output'))
        );

        $this->versionManager = new VersionManager(
            $this->versionConfig,
            $this->output,
        );
    }

    public function configureActions(): array
    {
        return [];
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function refreshVersionsAction(array $filter = []): array
    {
        $versions = array_map(
            fn(VersionEntity $entity) => $this->versionToArray($entity),
            $this->versionManager->getVersions($filter),
        );

        return array_merge(
            ['versions' => $versions],
            $this->output->getLog(),
        );
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function markVersionAction(string $version, string $status): array
    {
        $this->versionManager->markMigrationByName($version, $status);

        return array_merge(['meta' => $this->versionToArrayByName($version)], $this->output->getLog());
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function deleteVersionAction(string $version): array
    {
        $this->versionManager->deleteMigrationByName($version);

        return $this->output->getLog();
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function moveVersionAction(string $version, string $toConfig): array
    {
        $this->versionManager->moveMigrationByName(
            $version,
            $this->configManager->get($toConfig),
        );

        return $this->output->getLog();
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function moveAllAction(array $versions, string $toConfig): array
    {
        $toConfig = $this->configManager->get($toConfig);

        foreach ($versions as $version) {
            $this->versionManager->moveMigrationByName($version, $toConfig);
        }
        return $this->output->getLog();
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function setVersionTagAction(string $version, string $settag): array
    {
        $this->versionManager->setMigrationTagByName($version, $settag);

        return array_merge(['meta' => $this->versionToArrayByName($version)], $this->output->getLog());
    }

    /**
     * @publicApi
     * @throws MigrationException
     */
    public function setAllTagAction(array $versions, string $settag): array
    {
        foreach ($versions as $versionName) {
            $this->versionManager->setMigrationTagByName($versionName, $settag);
        }
        return $this->output->getLog();
    }

    /**
     * @publicApi
     * @throws MigrationException
     * @throws Throwable
     */
    public function execVersionAction(string $version, string $action, array $params = [], string $settag = ''): array
    {
        $action = ($action === VersionEnum::ACTION_DOWN) ? VersionEnum::ACTION_DOWN : VersionEnum::ACTION_UP;

        $entity = $this->versionManager->getVersionByName($version);

        $result = $this->versionManager->startMigration(
            $entity,
            $action,
            $params,
            $settag,
        );

        $dto = [
            'success' => $result->isSuccess(),
            'restart' => $result->needRestart(),
            'params'  => $result->getRestartParams(),
        ];

        if ($result->isSuccess()) {
            //перезапрашиваем информацию о миграции так как она выполнилась
            $dto['meta'] = $this->versionToArrayByName($version);
        }

        return array_merge($dto, $this->output->getLog());
    }

    protected function processBeforeAction(Action $action): bool
    {
        if (CMain::GetUserRight(Module::ID) !== 'W') {
            $this->addError(new Error(Locale::getMessage("ACCESS_DENIED")));
            return false;
        }

        if (!$this->versionConfig->showAdminInterface()) {
            $this->addError(new Error(Locale::getMessage("ADMIN_INTERFACE_HIDDEN")));
            return false;
        }

        $allowed = ['refreshVersions'];
        if ($this->versionConfig->isReadonly() && !in_array($action->getName(), $allowed)) {
            $this->addError(new Error(Locale::getMessage("SERVICE_READONLY")));
            return false;
        }

        return parent::processBeforeAction($action);
    }

    /**
     * @throws MigrationException
     */
    private function versionToArrayByName(string $versionName): array
    {
        $entity = $this->versionManager->getVersionByName($versionName);

        return $this->versionToArray($entity);
    }

    /**
     * @throws MigrationException
     */
    private function versionToArray(VersionEntity $entity): array
    {
        $meta = [
            'version' => $entity->getVersionName(),
            'status'  => $entity->getStatus(),
            'labels'  => $entity->getLabels(),
        ];

        if ($entity->hasRecord()) {
            $meta['tag'] = $entity->getReleaseTag();
            $meta['tag_status'] = $entity->getReleaseMessage();
            $meta['record_status'] = $entity->getRecordStatus();
        }

        if ($entity->hasFile()) {
            $meta['file_status'] = $entity->getFileStatus();
            $meta['description'] = $entity->getFileDescription();
        }

        return $meta;
    }


}
