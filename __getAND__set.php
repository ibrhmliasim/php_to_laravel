<?php

class Config {
    public function __construct(
        public array $items = []
    ) {}    

    public function __get(string $name): mixed {
        return $this->items[$name] ?? null;
    }

    public function __set(string $name, mixed $value): void {
        $this->items[$name] = $value;
    }
}

$configObj = new Config(['debug' => true]);
echo $configObj->items;                 // выведет массив ['debug' => true], так как свойство items доступно напрямую.
echo $configObj->debug;                 // выведет true, так как свойство debug существует в массиве $items и доступно через магический метод __get().

echo $configObj->prod = "development";  // установит значение свойства prod в массиве $items через магический метод __set().
echo $configObj->prod;                  // выведет "development", так как свойство prod было установлено через магический метод __set() и доступно через магический метод __get().

echo $configObj->missing;               // null