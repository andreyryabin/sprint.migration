# Миграции для разработчиков (1С-Битрикс) #

* Маркетплейс: [http://marketplace.1c-bitrix.ru/solutions/sprint.migration/](http://marketplace.1c-bitrix.ru/solutions/sprint.migration/)
* Composer: [https://packagist.org/packages/andreyryabin/sprint.migration](https://packagist.org/packages/andreyryabin/sprint.migration)
* Документация: [https://github.com/andreyryabin/sprint.migration/wiki](https://github.com/andreyryabin/sprint.migration/wiki)
* Группа в телеграме: [https://t.me/sprint_migration_bitrix](https://t.me/sprint_migration_bitrix)

## Зачем это нужно? Большой разбор на BXmax!
![bxmaxreview6](https://raw.githubusercontent.com/wiki/andreyryabin/sprint.migration/assets/bxmaxreview6.png)

> https://bxmax.ru/blog/sprint-migration-6

## Как обновиться до 6.0
> https://github.com/andreyryabin/sprint.migration/wiki/Обновление-до-версии-6


Установка через composer
-------------------------
Пример вашего composer.json с установкой модуля в local/modules/
```
{
  "extra": {
    "installer-paths": {
      "local/modules/{$name}/": ["type:bitrix-module"]
    }
  },
  "require": {
    "andreyryabin/sprint.migration": "dev-master"
  },
}

```

Скриншоты
-------------------------
### Админка миграций
![bitrix-sprint-migration-1.png](https://raw.githubusercontent.com/wiki/andreyryabin/sprint.migration/assets/bitrix-sprint-migration-1.png)

### Формы создания миграций
![bitrix-sprint-migration-2.png](https://raw.githubusercontent.com/wiki/andreyryabin/sprint.migration/assets/bitrix-sprint-migration-2.png)

### Создание миграции в консоли
![bitrix-sprint-migration-5.png](https://raw.githubusercontent.com/wiki/andreyryabin/sprint.migration/assets/bitrix-sprint-migration-5.png)

Особая благодарность
-------------------------
Лучшей IDE на свете!\
[![Phpstorm](https://raw.githubusercontent.com/wiki/andreyryabin/sprint.migration/assets/phpstorm2026.png)](https://www.jetbrains.com/?from=sprint.migration)

А также всем помощникам!\
[https://github.com/andreyryabin/sprint.migration/blob/master/contributors.txt](https://github.com/andreyryabin/sprint.migration/blob/master/contributors.txt)

Полезные ссылки
-------------------------
* [Миграции шаблонов бизнес-процессов для Битрикс24. Вот что для этого нужно](https://habr.com/ru/companies/ibs/articles/788566/)
* [Миграции конфигурации Битрикс24 CRM: как мы перестали делать это руками](https://habr.com/ru/articles/1036734/)
* [Обновление Битрикса через миграции: как не словить инсульт, нажимая «Обновить»](https://habr.com/ru/companies/agima/articles/1037296/)
* [Sprint.Migration 6: миграции для «1С-Битрикс» без ручной синхронизации базы данных](https://bxmax.ru/blog/sprint-migration-6)


