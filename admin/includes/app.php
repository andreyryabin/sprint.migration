<?php

use Bitrix\Main\Web\Json;
use Sprint\Migration\ConfigManager;
use Sprint\Migration\Output\OutputMode;
use Sprint\Migration\VersionConfig;

CJSCore::Init(['sprint_migration']);

/**
 * @var VersionConfig $versionConfig
 */

$otherConfigs = [];
foreach (ConfigManager::getInstance()->getList() as $configItem) {
    if ($configItem->getName() != $versionConfig->getName()) {
        $otherConfigs[] = ['name' => $configItem->getName(), 'title' => $configItem->getTitle()];
    }
}

$props = Json::encode([
        'config'       => $versionConfig->getName(),
        'readonly'     => $versionConfig->isReadonly(),
        'output'       => OutputMode::Normal->value,
        'webdir'       => $versionConfig->getWebDir(),
        'lang'         => LANGUAGE_ID,
        'site'         => SITE_ID,
        'otherConfigs' => $otherConfigs,

]);


?>

<div id="sprint_migration_app">...</div>
<script type="text/javascript">
    BX.ready(() => {
        BX.SprintMigration.createApp(BX('sprint_migration_app'), <?=$props?>);
    })
</script>
