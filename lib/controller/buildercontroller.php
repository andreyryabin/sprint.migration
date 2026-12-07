<?php

namespace Sprint\Migration\Controller;


use Bitrix\Main\Engine\Action;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Request;
use CMain;
use Sprint\Migration\Builder;
use Sprint\Migration\BuilderManager;
use Sprint\Migration\ConfigManager;
use Sprint\Migration\Exceptions\BuilderDisabledException;
use Sprint\Migration\Exceptions\BuilderException;
use Sprint\Migration\Exceptions\MigrationException;
use Sprint\Migration\Locale;
use Sprint\Migration\Module;
use Sprint\Migration\Output\OutputMode;
use Sprint\Migration\Output\RestOutput;
use Sprint\Migration\VersionConfig;

/**
 * @publicApi
 * controller: sprint:migration.controller.buildercontroller
 */
class BuilderController extends Controller
{
    protected BuilderManager $builderManager;
    protected RestOutput $output;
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

        $this->versionConfig = ConfigManager::getInstance()->get(
            $this->getRequest()->get('config'),
        );

        $this->output = new RestOutput(
            $this->versionConfig->getLogger(),
            OutputMode::fromValue($this->getRequest()->get('output'))
        );

        $this->builderManager = new BuilderManager(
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
     */
    public function refreshBuildersAction(): array
    {
        $builders = array_map(
            fn(Builder $builder) => $this->builderToArray($builder),
            $this->builderManager->getBuilders(),
        );

        return array_merge(
            ['builders' => $builders],
            $this->output->getLog(),
        );
    }

    /**
     * @publicApi
     * @throws BuilderException
     * @throws BuilderDisabledException
     */
    public function execBuilderAction(string $name, array $params = []): array
    {
        $builder = $this->builderManager->createBuilder($name, $params);

        $result = $this->builderManager->startBuilder($builder);

        return array_merge(
            [
                'restart' => $result->needRestart(),
                'success' => $result->isSuccess(),
            ],
            $this->builderToArray($builder),
            $this->output->getLog(),
        );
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

        $allowed = ['refreshBuilders'];
        if ($this->versionConfig->isReadonly() && !in_array($action->getName(), $allowed)) {
            $this->addError(new Error(Locale::getMessage("SERVICE_READONLY")));
            return false;
        }

        return parent::processBeforeAction($action);
    }

    private function builderToArray(Builder $builder): array
    {
        $params = $builder->getRestartParams();
        $fields = [];
        foreach ($builder->getFields() as $code => $field) {
            //bind vue model
            $params[$code] ??= null;
            $fields[] = [
                'code'      => $code,
                'title'     => $field->getTitle(),
                'note'      => $field->getNote(),
                'required'  => $field->isRequired(),
                'component' => $field->getName(),
                'props'     => $field->getProps(),
            ];
        }

        return [
            'name'    => $builder->getName(),
            'title'   => $builder->getTitle(),
            'group'   => $builder->getGroup(),
            'note'    => $builder->getDescription(),
            'enabled' => $builder->isEnabled(),
            'params'  => $params,
            'fields'  => $fields,
        ];
    }

}
