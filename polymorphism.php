<?php

class ElectricTruck extends ElectricCar {
    public function accelerate(int $delta): void {
        parent::accelerate(intdiv($delta, 2)); // грузовик разгоняется вполовину медленнее
    }
}

class ElectricSportCar extends ElectricCar {
    public function accelerate(int $delta): void {
        parent::accelerate($delta * 2); // спорткар разгоняется вдвое быстрее
    }
}

$vehicle = [
    new ElectricCar(id: 1, maxSpeed: 180, color: 'white', batteryCapacity: 100),
    new ElectricTruck(id: 2, maxSpeed: 120, color: 'blue', batteryCapacity: 200, loadCapacity: 5000),
    new ElectricSportCar(id: 3, maxSpeed: 300, color: 'red', batteryCapacity: 150)
];

foreach ($vehicle as $v) {
    $v->accelerate(10);
    echo "Vehicle speed: " . $v->getSpeed() . "\n"; // 
}



/* ------------------------------------------------------------------------------------------------ */
/* ------------------------------------------------------------------------------------------------ */
/*                                     Шаг 2: abstract class                                        */
/* ------------------------------------------------------------------------------------------------ */
/* ------------------------------------------------------------------------------------------------ */

/*
 * 1. Абстрактный класс может содержать как обычные методы, так и абстрактные методы.
 * 2. Абстрактный класс не может быть инстанцирован напрямую, но может быть расширен другими классами.
 * 3. Абстрактный метод не имеет тела и должен быть реализован в подклассах, которые наследуют абстрактный класс.
 * 
 */ 

abstract class Vehicle {
    protected int $speed = 0;

    // Обычный метод: общий для всех, наследники получают готовым
    public function getSpeed(): int {
        return $this->speed;
    }

    // Абстрактный метод: тела нет, наследник ОБЯЗАН написать своё
    abstract public function accelerate(int $delta): void;
}

class Bike extends Vehicle {
    public function accelerate(int $delta): void {
        $this->speed += $delta;
    }
}

// $v = new Vehicle(); // Fatal Error: Cannot instantiate abstract class
$b = new Bike();    // можно




/* ------------------------------------------------------------------------------------------------ */
/* ------------------------------------------------------------------------------------------------ */
/*                                     Шаг 3: interface                                             */
/* ------------------------------------------------------------------------------------------------ */
/* ------------------------------------------------------------------------------------------------ */


/*
 * 1. Интерфейс определяет набор методов, которые класс должен реализовать.
 * 2. !!! Если класс абстрактный, он может реализовывать интерфейс, но не обязан реализовывать все его методы.
 * 3. Интерфейсы не могут содержать реализацию методов, только их сигнатуры.
 * 4. Все методы интерфейса автоматически public.
 * 5. Класс может реализовывать несколько интерфейсов, что позволяет создавать 
                                    гибкие архитектуры, как: class Drone implements Chargeable, Flyable.
 */

interface Chargeable {
    public function charge(int $percent): void;
    public function getChargeLevel(): int;
}

class Phone implements Chargeable {
    private int $level = 0;

    public function charge(int $percent): void {
        $this->level = min($this->level + $percent, 100);
    }

    public function getChargeLevel(): int {
        return $this->level;
    }
}

class Drone implements Chargeable {
    private int $level = 0;

    public function charge(int $percent): void {
        $this->level = min($this->level + $percent * 2, 100); // быстрая зарядка
    }

    public function getChargeLevel(): int {
        return $this->level;
    }
}

// Функция знает только контракт, а не конкретный класс
function fullCharge(Chargeable $device): void {
    $device->charge(100);
    echo $device->getChargeLevel() . "\n";
}

fullCharge(new Phone());
fullCharge(new Drone());


/* ------------------------------------------------------------------------------------------------ */
/* ------------------------------------------------------------------------------------------------ */
/*                                     Шаг 4: композиция                                            */
/* ------------------------------------------------------------------------------------------------ */
/* ------------------------------------------------------------------------------------------------ */


/*
 * 1. Композиция — это принцип ООП, при котором один объект содержит другой объект в качестве части своей структуры.
 * 2. Композиция позволяет создавать сложные объекты из более простых, обеспечивая гибкость и повторное использование кода.
 * 3. В отличие от наследования, композиция не создаёт жёсткую связь между классами, что облегчает изменение и расширение функциональности.
 * 4. Абстрактный класс тоже можно передавать как De
 */

// Машина ИМЕЕТ батарею, а не ЯВЛЯЕТСЯ(extends) батареей. Это композиция, а не наследование.
// Это называется внедрение зависимости (dependency injection), и именно так устроен Laravel.

// Правила зарядки живут в Battery. Меняем их в одном месте, Car не трогаем.
class Battery0 {
    public function __construct(
        private int $capacity,
        private int $level = 0
    ) {}

    public function charge(int $percent): void {
        $this->level = min($this->level + $percent, 100);
    }

    public function getLevel(): int {
        return $this->level;
    }
}

class Car {
    public function __construct(
        private Battery0 $battery   // машина ИМЕЕТ батарею
    ) {}

    public function plugIn(): void {
        $this->battery->charge(50);   // машина делегирует работу батарее
    }

    public function getBatteryLevel(): int {
        return $this->battery->getLevel();
    }
}

$car = new Car(new Battery0(capacity: 100));
$car->plugIn();
$car->plugIn();
echo $car->getBatteryLevel(); // 100