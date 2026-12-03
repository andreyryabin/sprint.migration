<?php

namespace Sprint\Migration;

use Sprint\Migration\Exceptions\HelperException;
use Sprint\Migration\Exceptions\RestartException;

class Version20150520000002 extends Version
{
    protected $description = "Пошаговая миграция";

    /**
     * @throws HelperException
     * @throws RestartException
     */
    public function up(): void
    {
        $helper = $this->getHelperManager();

        //выполняем 1 раз
        $this->restartOnce('hello', fn() => $this->out('Запуск пошаговых заданий'));

        //выполняем 100 раз
        $this->restartWhile('task1', function (int $counter) {
            //heavy code

            $this->outProgress('Задание1', $counter, 100);
            return ($counter >= 100) ? 0 : ++$counter;
        });

        $sqlcollection = [
            'sql1',
            'sql2',
            'sql3',
            'sql4',
            'sql5',
        ];

        //выполняем пошагово пачку sql запросов
        $this->restartIterator('task2', $sqlcollection, fn($sql) => $helper->Sql()->query($sql));
    }

    /**
     * @throws HelperException
     * @throws RestartException
     */
    public function down() {}
}
