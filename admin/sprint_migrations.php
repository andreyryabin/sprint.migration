<?php

use Bitrix\Main\Loader;
use Sprint\Migration\ConfigManager;
use Sprint\Migration\Enum\VersionEnum;
use Sprint\Migration\Locale;
use Sprint\Migration\Module;

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin.php");

/** @global $APPLICATION CMain */
global $APPLICATION;


try {
    if (!Loader::includeModule('sprint.migration')) {
        throw new Exception('need to install module sprint.migration');
    }

    if (CMain::GetUserRight('sprint.migration') !== 'W') {
        throw new Exception(Locale::getMessage("ACCESS_DENIED"));
    }

    Module::checkHealth();

    $versionConfig = ConfigManager::getInstance()->get(
        $_REQUEST['config'] ?? VersionEnum::CONFIG_DEFAULT,
    );

    $APPLICATION->SetTitle($versionConfig->getTitle());

    if (!$versionConfig->showAdminInterface()) {
        throw new Exception(Locale::getMessage("ADMIN_INTERFACE_HIDDEN"));
    }
    include __DIR__ . '/assets/script.php';
    include __DIR__ . '/includes/help.php';
    include __DIR__ . '/assets/style.php';
} catch (Throwable $exception) {
    include __DIR__ . '/includes/errors.php';
    include __DIR__ . '/includes/help.php';
    include __DIR__ . '/assets/style.php';
}
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_admin.php");
