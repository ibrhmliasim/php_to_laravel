<?php

class ElectricTruck extends ElectricCar {
    public function __construct(
        int $id,
        int $batteryCapacity,
        int $maxSpeed,
        string $color,
        protected int $loadCapacity   // promotion + protected
    ) {
        parent::__construct($id, $batteryCapacity, $maxSpeed, $color);
    }

    public function emergencyStop(): void {
        $this->speed = 0;
    }

    public function canCarry(int $kg): bool {
        return $kg <= $this->loadCapacity;
    }
}

$truck = new ElectricTruck(
    id: 3, batteryCapacity: 200, maxSpeed: 120,
    color: 'blue', loadCapacity: 5000
);

$asimElectricTruck = new ElectricTruck(id: 3, maxSpeed: 120, color: 'blue', batteryCapacity: 200, loadCapacity: 5000); // Создание объекта класса ElectricTruck. Доступны все параметры родительского класса ElectricCar, так как __construct не переопределён в дочернем классе.



// class A {
//     private int $secret = 10;
//     protected int $shared = 20;
//     public function readSecret(): int { return $this->secret; }
// }
// class B extends A {
//     public function readShared(): int { return $this->shared; }
//     public function readSecretFromB(): int { return $this->secret; }
// }
// $b = new B();
// echo $b->readSecret();       // (1) выведет 10, так как метод readSecret() определён в классе A и имеет доступ к private свойству $secret.
// echo $b->readShared();       // (2) выведет 20, так как метод readShared() определён в классе B и имеет доступ к protected свойству $shared.
// echo $b->readSecretFromB();  // (3) вызовет ошибку, так как метод readSecretFromB() определён в классе B, который не имеет доступа к private свойству $secret класса A.
// echo $b->shared;             // (4) вызовет ошибку, так как свойство $shared имеет модификатор protected и недоступно извне класса B.