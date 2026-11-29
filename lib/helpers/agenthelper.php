<?php

namespace Sprint\Migration\Helpers;

use CAgent;
use Sprint\Migration\Exceptions\HelperException;
use Sprint\Migration\Helper;
use Sprint\Migration\Locale;

class AgentHelper extends Helper
{
    public function isEnabled(): bool
    {
        return $this->checkModules(['main']);
    }

    /**
     * Получает список агентов по фильтру
     * Данные подготовлены для экспорта в миграцию или схему
     */
    public function exportAgents(array $filter = []): array
    {
        return array_map(function ($item) {
            return $this->prepareExportAgent($item);
        }, $this->getList($filter));
    }

    protected function prepareExportAgent(array $item): array
    {
        ArrayHelper::unsetKeys($item, [
            'ID',
            'LOGIN',
            'USER_NAME',
            'LAST_NAME',
            'RUNNING',
            'DATE_CHECK',
            'LAST_EXEC',
        ]);

        return $item;
    }

    /**
     * Получает список агентов по фильтру
     */
    public function getList(array $filter = []): array
    {
        $dbres = CAgent::GetList(["MODULE_ID" => "ASC"], $filter);
        return ArrayHelper::fetchAll($dbres);
    }

    /**
     * Получает агента
     * Данные подготовлены для экспорта в миграцию или схему
     *
     * @throws HelperException
     */
    public function exportAgent(string $moduleId, string $name): array
    {
        $item = $this->getAgent($moduleId, $name);

        if (!empty($item)) {
            return $this->prepareExportAgent($item);
        }

        throw new HelperException("Agent with NAME=$name and MODULE_ID=$moduleId not found");
    }

    /**
     * Получает агента
     */
    public function getAgent(string $moduleId, string $name): bool|array
    {
        return CAgent::GetList(
            ['MODULE_ID' => 'ASC'],
            ['MODULE_ID' => $moduleId, 'NAME' => $name],
        )->Fetch();
    }

    /**
     * @throws HelperException
     */
    public function exportAgentById(int $agentId): array
    {
        $item = $this->getAgentById($agentId);

        if (!empty($item)) {
            return $this->prepareExportAgent($item);
        }

        throw new HelperException("Agent with ID=$agentId not found");
    }

    public function getAgentById(int $agentId): bool|array
    {
        return CAgent::GetById($agentId)->Fetch();
    }

    /**
     * Удаляет агента если существует
     */
    public function deleteAgentIfExists(string $moduleId, string $name): bool
    {
        $item = $this->getAgent($moduleId, $name);
        if (empty($item)) {
            return false;
        }

        return $this->deleteAgent($moduleId, $name);
    }

    /**
     * Удаляет агента
     */
    public function deleteAgent(string $moduleId, string $name): bool
    {
        CAgent::RemoveAgent($name, $moduleId);

        $this->outNotice(Locale::getMessage('AGENT_DELETED', ['#NAME#' => $name]));
        return true;
    }

    /**
     * Сохраняет агента, создаст если не было, обновит если существует и отличается
     *
     * @throws HelperException
     */
    public function saveAgent(array $fields = []): int
    {
        $this->checkRequiredKeys($fields, ['NAME']);

        $exists = $this->getAgent($fields['MODULE_ID'] ?? '', $fields['NAME']);

        $fields = $this->prepareExportAgent($fields);

        if (empty($exists)) {
            return $this->addAgent($fields);
        }

        if (strtotime($fields['NEXT_EXEC']) <= strtotime($exists['NEXT_EXEC'])) {
            unset($fields['NEXT_EXEC']);
            unset($exists['NEXT_EXEC']);
        }

        $exportExists = $this->prepareExportAgent($exists);
        if ($this->checkDiff($exportExists, $fields)) {
            return $this->updateAgent($fields);
        }

        return (int) $exists['ID'];
    }

    /**
     * Создание агента, бросает исключение в случае неудачи
     *
     * @throws HelperException
     */
    public function addAgent(array $fields): int
    {
        $this->checkRequiredKeys($fields, ['NAME']);

        $fields = array_merge([
            'AGENT_INTERVAL' => 86400,
            'ACTIVE'         => 'Y',
            'IS_PERIOD'      => 'N',
            'SORT'           => 100,
        ], $fields);

        $agentId = CAgent::AddAgent(
            $fields['NAME'],
            $fields['MODULE_ID'] ?? '',
            $fields['IS_PERIOD'],
            $fields['AGENT_INTERVAL'],
            '',
            $fields['ACTIVE'],
            $fields['NEXT_EXEC'],
            $fields['SORT'],
        );

        if ($agentId) {
            $this->outNotice(Locale::getMessage('AGENT_UPDATED', ['#NAME#' => $fields['NAME']]));
            return (int) $agentId;
        }

        $this->throwApplicationExceptionIfExists();
        throw new HelperException(
            Locale::getMessage(
                'ERR_AGENT_NOT_ADDED',
                [
                    '#NAME#' => $fields['NAME'],
                ],
            ),
        );
    }

    /**
     * Обновление агента, бросает исключение в случае неудачи
     *
     * @throws HelperException
     */
    public function updateAgent(array $fields): int
    {
        $this->checkRequiredKeys($fields, ['NAME']);

        $this->deleteAgent($fields['MODULE_ID'] ?? '', $fields['NAME']);

        return $this->addAgent($fields);
    }

}
