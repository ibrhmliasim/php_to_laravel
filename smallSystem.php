<?php

interface Chargeable {
    public function charge(int $percent): void;
    public function getChargeLevel(): int;
}

abstract class Battery implements Chargeable {
    protected int $level = 0;

    public function getChargeLevel(): int {
        return $this->level;
    }

    // Метод charge() будет реализован в подклассах FastBattery и SlowBattery
}

class FastBattery extends Battery {
    public function charge(int $percent): void {
        $this->level = min($this->level + $percent * 2, 100);
    }
}

class SlowBattery extends Battery {
    public function charge(int $percent): void {
        $this->level = min($this->level + $percent, 100); 
    }
}

abstract class ElectricVehicle {
    protected int $speed = 0;

    abstract public function accelerate(int $delta): void;
    
    public function getSpeed(): int{
        return $this->speed;
    }
}

class Car extends ElectricVehicle {
    public function __construct(
        private Chargeable $battery
    ) {}

    public function accelerate(int $delta): void {
        if ($delta <= 0) {
            return;
        }
        if ($this->battery->getChargeLevel() <= 0) { 
            throw new RuntimeException('Батарея разряжена');
        }
        $this->speed += $delta;
    }

    public function plugIn(): void {
        $this->battery->charge(50);
    }
}

$asimCar = new Car(new FastBattery());
$asimCar->plugIn(); // Зарядка батареи на 50% с использованием FastBattery
$asimCar->accelerate(20); // Ускорение на 20 единиц
echo $asimCar->getSpeed(); // Получение текущей скорости автомобиля

$toghrulCar = new Car(new SlowBattery());
$toghrulCar->plugIn(); // Зарядка батареи на 50%
$toghrulCar->accelerate(15); // Ускорение на 15 единиц
echo $toghrulCar->getSpeed(); // Получение текущей скорости автомобиля