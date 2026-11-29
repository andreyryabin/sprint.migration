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
    private bool $helperEnabled;

    public function __construct()
    {
        $this->helperEnabled = $this->isEnabled();
    }

    /**
     * Доступность для использования
     */
    public function isEnabled(): bool
    {
        return true;
    }

    /**
     * @throws HelperException
     */
    public function assertEnabled(): void
    {
        if (!$this->helperEnabled) {
            throw new HelperException(sprintf('Helper %s is disabled', $this->getHelperName()));
        }
    }

    private function getHelperName(): string
    {
        return $this->helperName ??= (new ReflectionClass($this))->getShortName();
    }

    protected function checkModules(array $names = []): bool
    {
        foreach ($names as $name) {
            try {
                if (!Loader::includeModule($name)) {
                    return false;
                }
            } catch (LoaderException) {
                return false;
            }
        }
        return true;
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
