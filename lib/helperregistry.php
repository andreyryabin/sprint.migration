<?php

namespace Sprint\Migration;

use Sprint\Migration\Exceptions\HelperException;
use Sprint\Migration\Output\OutputInterface;

class HelperRegistry
{
    private array $registered = [];
    private array $instances = [];

    public function __construct(
        private readonly ?OutputInterface $output = null,
    ) {
        $this->registration();
    }

    protected function registration()
    {
        //register classes
    }

    /**
     * @throws HelperException
     */
    public function __call($name, $arguments): Helper
    {
        if (isset($this->registered[$name])) {
            return $this->create($this->registered[$name]);
        }

        $class = $this->getClassByCalledName($name);
        if (class_exists($class)) {
            $this->registerHelper($name, $class);
            return $this->create($class);
        }

        throw new HelperException("Helper \"$name\" not found");
    }

    /**
     * @template T of Helper
     * @param class-string<T> $class
     * @return T
     * @throws HelperException
     */
    public function get(string $class): Helper
    {
        return $this->create($class);
    }

    /**
     * Доступность хелпера по имени класса
     */
    public function has(string $class): bool
    {
        try {
            $this->create($class);
        } catch (HelperException) {
            return false;
        }
        return true;
    }

    /**
     * @template T of Helper
     * @param class-string<T> $class
     * @return T
     * @throws HelperException
     */
    protected function create(string $class): Helper
    {
        if (isset($this->instances[$class])) {
            return $this->instances[$class];
        }

        if (is_subclass_of($class, Helper::class)) {
            $ob = new $class();
            $ob->setOutput($this->output);
            $this->instances[$class] = $ob;
            return $this->instances[$class];
        }

        throw new HelperException("Class \"$class\" is not helper");
    }


    protected function getClassByCalledName(string $name): string
    {
        return '\\Sprint\\Migration\\Helpers\\' . $name . 'Helper';
    }

    public function registerHelper($name, $class): void
    {
        $this->registered[$name] = $class;
    }

}
