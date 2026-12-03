<?php

// Класс — это чертёж (например, чертёж машины).
class ElectricCar {
    // Инкапсуляция - это принцип ООП, который позволяет скрывать внутренние детали реализации объекта и 
    // предоставлять только необходимый интерфейс для взаимодействия с ним. В PHP инкапсуляция достигается с помощью модификаторов доступа 
    // (public, protected, private), которые определяют, какие свойства и методы объекта доступны извне, а какие скрыты.
    protected int $speed = 0; // protected — это модификатор доступа, который позволяет свойству быть доступным внутри класса и его наследников, но не снаружи.
    public function __construct(
        private int $id, // Свойство — это характеристика объекта (например, цвет машины, скорость, мощность двигателя).
        private int $batteryCapacity, 
        private int $maxSpeed,
        private string $color
    ) {} 
 
    public function accelerate(int $delta): void { // Метод — это функция, которая описывает поведение объекта (например, метод ускорить).
        if ($delta <= 0) { // $delta — это параметр метода, который передаётся при его вызове.
            throw new InvalidArgumentException('Ускорение должно быть положительным');
        }
        $this->speed = min($this->speed + $delta, $this->maxSpeed); // $this->speed($this->speed как «скорость этой самой машины») — это доступ к свойству объекта внутри его методов.
    }

    public function getSpeed(): int { // Метод для получения текущей скорости. Геттер это дверца «только посмотреть».
        return $this->speed;
    }
    public function getColor(): string { // Метод для получения цвета машины.
        return $this->color;
    }

    public function setId(int $id): void { // Сеттер это дверца «только записать».
        $this->id = $id;
    }
}

$asimCar = new ElectricCar(id: 1, maxSpeed: 180, color: 'white', batteryCapacity: 100); // Объект — это конкретная реализация чертежа (например, конкретная машина, построенная по этому чертежу). 
$asimCar->accelerate(10);    // Вызов метода объекта. 
$asimCar->getColor(); // Выведёт 
$asimCar->setId(5); // Вызов сеттера для изменения id объекта даже если свойство id private. Свойство id не доступно напрямую, но доступно через сеттер.

$toghrulCar = new ElectricCar(id: 2, maxSpeed: 200, color: 'black', batteryCapacity: 150); // Создание нового объекта класса ElectricCar.
$toghrulCar->accelerate(20);    // Вызов метода нового объекта.

// 1. Можно ли писать $this->id внутри accelerate()? - Да. Свойства из конструктора (promotion) ничем не отличаются от обычных.
// 2. Доступны ли Свойства из конструктора в любом методе класса, потому что это часть объекта? - Да, Любой метод класса видит все свойства через $this, даже private.
// 3. Свойства из конструктора доступны ли снаружи глобально? - Нет. Глобально доступно ровно то, что помечено public внутри класса.
// 4. $asimCar = new ElectricCar(id: 1, maxSpeed: 180, color: 'white'); - id: 1, maxSpeed: 180, ... - Это не доступ к свойству, а передача значения в конструктор.
// 5. I__construct вызывается автоматически при new ElectricCar(...)? - Да. Ты пишешь new ElectricCar(...) -> PHP создаёт пустой объект в памяти -> PHP вызывает __construct и передаёт ему всё, что ты указал в скобках ->Конструктор записывает значения в свойства, и объект готов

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

class A {
    private int $secret = 10;
    protected int $shared = 20;
    public function readSecret(): int { return $this->secret; }
}
class B extends A {
    public function readShared(): int { return $this->shared; }
    public function readSecretFromB(): int { return $this->secret; }
}
$b = new B();
echo $b->readSecret();       // (1) выведет 10, так как метод readSecret() определён в классе A и имеет доступ к private свойству $secret.
echo $b->readShared();       // (2) выведет 20, так как метод readShared() определён в классе B и имеет доступ к protected свойству $shared.
echo $b->readSecretFromB();  // (3) вызовет ошибку, так как метод readSecretFromB() определён в классе B, который не имеет доступа к private свойству $secret класса A.
echo $b->shared;             // (4) вызовет ошибку, так как свойство $shared имеет модификатор protected и недоступно извне класса B.