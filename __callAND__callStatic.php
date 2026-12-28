<?php

class Calculator 
{
    public function sum(int $a, int $b): int {
        return $a + $b;
    }

    public function mul(int $a, int $b): int {
        return $a * $b;
    }
}

class Calc 
{
    public static function __callStatic(string $name, array $args) {
        $calculate = new Calculator();

        if (!method_exists($calculate, $name)) {
            throw new BadMethodCallException("Неизвестный метод: $name");
        }

        return $calculate->$name(...$args);
    }
}

echo Calc::sum(2, 3); // 5
echo Calc::mul(4, 5); // 20