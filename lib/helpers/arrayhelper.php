<?php

namespace Sprint\Migration\Helpers;

use CDBResult;

class ArrayHelper
{

    public static function makeNonEmptyArray(string|int|array $ids): array
    {
        $ids = is_array($ids) ? $ids : [$ids];
        $ids = array_filter($ids);
        return array_values($ids);
    }

    public static function fetchAll(CDBResult $dbres, string $indexKey = '', string $valueKey = ''): array
    {
        $res = [];

        while ($item = $dbres->Fetch()) {
            if ($valueKey) {
                $value = $item[$valueKey];
            } else {
                $value = $item;
            }

            if ($indexKey) {
                $indexVal = $item[$indexKey];
                $res[$indexVal] = $value;
            } else {
                $res[] = $value;
            }
        }

        return $res;
    }

    public static function exportCollection(array $collection, array $defaultItem, array $unsetKeys): array
    {
        return array_map(fn($item) => static::export($item, $defaultItem, $unsetKeys), $collection);
    }

    public static function mergeCollection(array $collection, array $defaultItem): array
    {
        return array_map(fn($item) => array_merge($defaultItem, $item), $collection);
    }

    public static function export(array $item, array $defaultItem, array $unsetKeys): array
    {
        static::unsetKeys($item, $unsetKeys);

        static::unsetItem($item, $defaultItem);

        return $item;
    }

    /** Удаляет выбранные ключи */
    public static function unsetKeys(array &$item, array $unsetKeys): void
    {
        foreach ($unsetKeys as $key) {
            if (array_key_exists($key, $item)) {
                unset($item[$key]);
            }
        }
    }

    /** Удаляет совпадающие ключ=>значение из $defaultItem */
    public static function unsetItem(array &$item, array $unsetItem): void
    {
        //value может быть null
        foreach ($item as $key => $value) {
            if (array_key_exists($key, $unsetItem) && $unsetItem[$key] === $value) {
                unset($item[$key]);
            }
        }
    }


    /** Оставляет разрешенные ключи */
    public static function keepKeys(array &$item, array $keepKeys): void
    {
        $keepKeys = array_flip($keepKeys);
        foreach ($item as $key => $value) {
            if (!array_key_exists($key, $keepKeys)) {
                unset($item[$key]);
            }
        }
    }

    /** Оставляет разрешенные ключи и заполняет недостающие дефолтами */
    public static function keepItem(array &$item, array $defaultItem): void
    {
        $item = array_merge($defaultItem, array_intersect_key($item, $defaultItem));
    }

    public static function explodeValues(
        string $input,
        string $separator = ' ',
        bool $numeric = false,
        bool $unique = true,
    ): array {
        $values = array_filter(explode($separator, trim($input)), fn($v) => $v !== '');

        if ($numeric) {
            $values = array_map('intval', array_filter($values, 'ctype_digit'));
        }

        if ($unique) {
            $values = array_unique($values);
        }

        return array_values($values);
    }


    public static function makeEqualFilter(array $fields, array $equalKeys): array
    {
        $filter = [];
        foreach ($equalKeys as $key) {
            $filter['=' . $key] = $fields[$key];
        }
        return $filter;
    }


    public static function makeFlatArray(array $arr): array
    {
        $out = [];
        static::makeArrayFlatRecursive($out, '', $arr);
        return $out;
    }

    private static function makeArrayFlatRecursive(array &$out, $key, array $in): void
    {
        foreach ($in as $k => $v) {
            if (is_array($v)) {
                static::makeArrayFlatRecursive($out, $key . $k . '.', $v);
            } else {
                $out[$key . $k] = $v;
            }
        }
    }
}
