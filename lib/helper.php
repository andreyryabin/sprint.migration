<?php

namespace Sprint\Migration;

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use CMain;
use ReflectionClass;
use Sprint\Migration\Exceptions\HelperException;
use Sprint\Migration\Output\OutputTrait;

abstract class Helper
{
    use OutputTrait;

    private string $helperName;

    private function getHelperName(): string
    {
        return $this->helperName ??= (new ReflectionClass($this))->getShortName();
    }

    /**
     * Бросает HelperException, если модуль не загружен, вызывайте в конструкторе хелпера
     * @throws HelperException
     */
    protected function checkModules(array $modules = []): void
    {
        $h = $this->getHelperName();
        foreach ($modules as $module) {
            try {
                $loaded = Loader::includeModule($module);
            } catch (LoaderException $e) {
                throw new HelperException($e->getMessage());
            }
            if (!$loaded) {
                throw new HelperException("Module $module for helper $h not loaded");
            }
        }
    }

    /**
     * @throws HelperException
     */
    protected function checkClasses(array $classes = []): void
    {
        $h = $this->getHelperName();
        foreach ($classes as $class) {
            if (!class_exists($class)) {
                throw new HelperException("Class $class for helper $h not loaded");
            }
        }
    }

    /**
     * @throws HelperException
     */
    protected function throwApplicationExceptionIfExists(): void
    {
        /* @global $APPLICATION CMain */
        global $APPLICATION;
        if ($APPLICATION->GetException()) {
            throw new HelperException(
                $APPLICATION->GetException()->GetString(),
            );
        }
    }

    protected function checkDiff(array $exists, array $fields, bool $strict = false): bool
    {
        $hasDiff = $strict ? ($exists !== $fields) : ($exists != $fields);
        if ($hasDiff) {
            $this->outDiff($exists, $fields);
        }
        return $hasDiff;
    }


    /**
     * @throws HelperException
     */
    protected function checkRequiredKeys(array $fields, array $reqKeys = []): void
    {
        if (empty($reqKeys)) {
            throw new HelperException(
                Locale::getMessage('ERR_EMPTY_REQ_FIELDS'),
            );
        }

        foreach ($reqKeys as $name) {
            if (empty($fields[$name])) {
                throw new HelperException(Locale::getMessage('ERR_EMPTY_REQ_FIELD', ['#NAME#' => $name]));
            }
        }
    }

}
