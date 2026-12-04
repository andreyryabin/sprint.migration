<?php

namespace Sprint\Migration\Helpers\Traits\UserOptions;

use CIBlock;
use Sprint\Migration\Exceptions\HelperException;
use Sprint\Migration\Helpers\IblockHelper;

trait IblockTrait
{
    private array $titles = [];
    private array $props = [];
    private array $iblock = [];
    private int $lastIblockId = 0;

    /**
     * @throws HelperException
     */
    public function exportElementForm(int $iblockId): array
    {
        $this->initializeIblockVars($iblockId);

        return $this->exportForm([
            'name' => 'form_element_' . $iblockId,
        ]);
    }

    /**
     * @throws HelperException
     */
    protected function initializeIblockVars(int $iblockId): bool
    {
        $iblockHelper = new IblockHelper();

        /** @compability */
        if (empty($iblockId)) {
            throw new HelperException('empty param $iblockId is no longer supported, see examples');
        }

        if ($this->lastIblockId == $iblockId) {
            return true;
        }

        $iblock = $iblockHelper->getIblockIfExists($iblockId);

        $this->lastIblockId = $iblockId;
        $this->iblock = $iblock;
        $this->props = [];
        $this->titles = [];

        $props = $iblockHelper->getProperties($iblockId);
        foreach ($props as $prop) {
            if (!empty($prop['CODE'])) {
                $this->titles['PROPERTY_' . $prop['ID']] = $prop['NAME'];
                $this->props[] = $prop;
            }
        }

        $iblockMess = IncludeModuleLangFile('/bitrix/modules/iblock/iblock.php', 'ru', true);

        $this->titles['ACTIVE_FROM'] = $iblockMess['IBLOCK_FIELD_ACTIVE_PERIOD_FROM'];
        $this->titles['ACTIVE_TO'] = $iblockMess['IBLOCK_FIELD_ACTIVE_PERIOD_TO'];

        foreach ($iblockMess as $code => $value) {
            if (str_contains($code, 'IBLOCK_FIELD_')) {
                $fcode = str_replace('IBLOCK_FIELD_', '', $code);
                $this->titles[$fcode] = $value;
            }
        }

        return true;
    }

    /**
     * @throws HelperException
     */
    public function buildElementForm(int $iblockId, array $formData = []): bool
    {
        $this->initializeIblockVars($iblockId);

        return $this->buildForm($formData, [
            'name' => 'form_element_' . $iblockId,
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveElementForm(int $iblockId, array $formData = []): bool
    {
        $this->initializeIblockVars($iblockId);

        return $this->saveForm($formData, [
            'name' => 'form_element_' . $iblockId,
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveElementGrid(int $iblockId, array $params = []): bool
    {
        return $this->saveGrid($this->getElementGridId($iblockId), $params);
    }

    /**
     * @throws HelperException
     */
    public function getElementGridId(int $iblockId): string
    {
        $this->initializeIblockVars($iblockId);

        if (CIBlock::GetAdminListMode($iblockId) == 'S') {
            $prefix = defined('CATALOG_PRODUCT') ? 'tbl_product_admin_' : 'tbl_iblock_element_';
        } else {
            $prefix = defined('CATALOG_PRODUCT') ? 'tbl_product_list_' : 'tbl_iblock_list_';
        }

        //md5 тут выбран сознательно, так сохраняется настройка в битриксе
        return $prefix . md5($this->iblock['IBLOCK_TYPE_ID'] . '.' . $iblockId);
    }

    /**
     * @throws HelperException
     */
    public function saveSectionGrid(int $iblockId, array $params = []): bool
    {
        return $this->saveGrid($this->getSectionGridId($iblockId), $params);
    }

    /**
     * @throws HelperException
     */
    public function getSectionGridId(int $iblockId): string
    {
        $this->initializeIblockVars($iblockId);

        //md5 тут выбран сознательно, так сохраняется настройка в битриксе
        return 'tbl_iblock_section_' . md5($this->iblock['IBLOCK_TYPE_ID'] . '.' . $iblockId);
    }

    /**
     * @throws HelperException
     */
    public function exportElementList(int $iblockId): array
    {
        return $this->exportList([
            'name' => $this->getElementGridId($iblockId),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function exportElementGrid(int $iblockId): array
    {
        return $this->exportGrid($this->getElementGridId($iblockId));
    }

    /**
     * @throws HelperException
     */
    public function exportSectionGrid(int $iblockId): array
    {
        return $this->exportGrid($this->getSectionGridId($iblockId));
    }

    /**
     * @throws HelperException
     */
    public function buildElementList(int $iblockId, array $listData = []): void
    {
        $this->buildList($listData, [
            'name' => $this->getElementGridId($iblockId),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveElementList(int $iblockId, array $listData = []): void
    {
        $this->saveList($listData, [
            'name' => $this->getElementGridId($iblockId),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function exportSectionForm(int $iblockId): array
    {
        $this->initializeIblockVars($iblockId);

        return $this->exportForm([
            'name' => 'form_section_' . $iblockId,
        ]);
    }

    /**
     * @throws HelperException
     */
    public function buildSectionForm(int $iblockId, array $formData = []): bool
    {
        $this->initializeIblockVars($iblockId);

        return $this->buildForm($formData, [
            'name' => 'form_section_' . $iblockId,
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveSectionForm(int $iblockId, array $formData = []): bool
    {
        $this->initializeIblockVars($iblockId);

        return $this->saveForm($formData, [
            'name' => 'form_section_' . $iblockId,
        ]);
    }

    /**
     * @throws HelperException
     */
    public function exportSectionList(int $iblockId): array
    {
        $this->initializeIblockVars($iblockId);

        return $this->exportList([
            'name' => $this->getSectionGridId($iblockId),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function buildSectionList(int $iblockId, array $listData = []): bool
    {
        $this->initializeIblockVars($iblockId);

        return $this->buildList($listData, [
            'name' => $this->getSectionGridId($iblockId),
        ]);
    }

    /**
     * @throws HelperException
     */
    public function saveSectionList(int $iblockId, array $listData = []): bool
    {
        $this->initializeIblockVars($iblockId);

        return $this->saveList($listData, [
            'name' => $this->getSectionGridId($iblockId),
        ]);
    }

    protected function prepareTitle(string $fieldCode, string $fieldTitle = ''): string
    {
        if (!empty($fieldTitle)) {
            return $fieldTitle;
        }

        if (isset($this->titles[$fieldCode])) {
            return $this->titles[$fieldCode];
        }

        return $fieldCode;
    }

    protected function revertCodesFromColumns($columns): array
    {
        if (!is_array($columns)) {
            $columns = explode(',', $columns);
            foreach ($columns as $index => $columnCode) {
                $columns[$index] = $this->revertCode($columnCode);
            }
            return array_values($columns);
        }
        return $columns;
    }

    protected function revertCode($fieldCode)
    {
        if (str_starts_with($fieldCode, 'PROPERTY_')) {
            $fieldCode = substr($fieldCode, 9);
            foreach ($this->props as $prop) {
                if ($prop['ID'] == $fieldCode) {
                    $fieldCode = $prop['CODE'];
                    break;
                }
            }
            $fieldCode = 'PROPERTY_' . $fieldCode;
        }
        return $fieldCode;
    }

    protected function transformCodesToColumns($columns)
    {
        if (is_array($columns)) {
            foreach ($columns as $index => $columnCode) {
                $columns[$index] = $this->transformCode($columnCode);
            }
            return implode(',', $columns);
        }
        return $columns;
    }

    protected function transformCode($fieldCode)
    {
        if (str_starts_with($fieldCode, 'PROPERTY_')) {
            $fieldCode = substr($fieldCode, 9);
            foreach ($this->props as $prop) {
                if ($prop['CODE'] == $fieldCode) {
                    $fieldCode = $prop['ID'];
                    break;
                }
            }
            $fieldCode = 'PROPERTY_' . $fieldCode;
        }
        return $fieldCode;
    }

    protected function transformCustomNames($customNames): array
    {
        $result = [];
        if (is_array($customNames)) {
            foreach ($customNames as $code => $title) {
                $result[$this->transformCode($code)] = $title;
            }
        }
        return $result;
    }

    protected function revertCustomNames($customNames): array
    {
        $result = [];
        if (is_array($customNames)) {
            foreach ($customNames as $code => $title) {
                $result[$this->revertCode($code)] = $title;
            }
        }
        return $result;
    }
}
