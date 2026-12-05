<?php

use Bitrix\Main\Loader;
use Sprint\Migration\Locale;
use Sprint\Migration\Module;

try {
    if (!Loader::includeModule('sprint.migration')) {
        throw new Exception('need to install module sprint.migration');
    }

    if (CMain::GetUserRight('sprint.migration') !== 'W') {
        throw new Exception(Locale::getMessage("ACCESS_DENIED"));
    }

    Module::checkHealth();

    include __DIR__ . '/admin/includes/options.php';
    include __DIR__ . '/admin/includes/configs.php';

} catch (Throwable $exception) {
    include __DIR__ . '/admin/includes/errors.php';
}

include __DIR__ . '/admin/assets/style.php';
include __DIR__ . '/admin/includes/help.php';
