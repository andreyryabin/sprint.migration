<?php

use Bitrix\Main\Web\Json;
use Sprint\Migration\ConfigManager;
use Sprint\Migration\Locale;
use Sprint\Migration\Output\OutputMode;
use Sprint\Migration\VersionConfig;

CJSCore::RegisterExt('sprint_migration', include __DIR__ . '/config.php');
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
        <?php include __DIR__ . '/bundle/index.bundle.js' ?>
    </script>
    <script type="text/javascript">
        BX.ready(() => {
            BX.SprintMigration.createApp(BX('sprint_migration_app'), <?=$props?>);
        })
    </script>
<?php
if ($versionConfig->isReadonly()) {
    echo '<div class="sp-col">' . Locale::getMessage('SERVICE_READONLY') . '</div>';
}