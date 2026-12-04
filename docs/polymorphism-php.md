# Полиморфизм в PHP — конспект

> **Главная мысль:** один и тот же вызов, разное поведение в зависимости от объекта. Код работает с **контрактом** (что объект умеет), а не с конкретным классом.

---

## 1. Что такое полиморфизм

```php
foreach ($vehicles as $v) {
    $v->accelerate(10); // каждый объект сделает это по-своему
}
```

Цикл написан один раз и не знает, какой именно объект перед ним. PHP сам выбирает версию метода по **классу объекта**, на котором вызвали.

Два правила, которые нельзя путать:

| Вопрос | От чего зависит ответ |
|---|---|
| Можно ли обратиться к свойству? | от **места, где написан код** (тема наследования) |
| Какую версию метода запустить? | от **класса объекта**, на котором вызвали (полиморфизм) |

Важно: у каждого объекта **свои** свойства. `$speed` у грузовика и у спорткара не общий.

---

## 2. Полиморфизм через `extends`

```php
class ElectricTruck extends ElectricCar {
    public function accelerate(int $delta): void {
        parent::accelerate(intdiv($delta, 2)); // вполовину медленнее
    }
}

class ElectricSportCar extends ElectricCar {
    public function accelerate(int $delta): void {
        parent::accelerate($delta * 2);
    }
}
```

При `accelerate(100)` и `maxSpeed = 180`:

- `ElectricCar`: `min(0 + 100, 180)` → **100**
- `ElectricTruck`: `min(0 + 50, 180)` → **50**
- `ElectricSportCar`: `min(0 + 200, 180)` → **180**

Умножается/делится именно `$delta`, а к скорости он потом прибавляется. `min()` ничего не записывает, запись делает `=` слева.

---

## 3. `abstract class`

Проблема: можно забыть написать метод в новом классе, и цикл упадёт на таком объекте уже в работе.

```php
abstract class Vehicle {
    protected int $speed = 0;

    public function getSpeed(): int {          // общий код: у всех одинаковый
        return $this->speed;
    }

    abstract public function accelerate(int $delta): void;  // у каждого своё
}
```

Правила:

1. `new Vehicle()` → **Fatal Error: Cannot instantiate abstract class**.
2. Абстрактный метод пишется **без тела**: сигнатура и `;`.
3. Наследник **обязан** реализовать все абстрактные методы, иначе Fatal Error.
4. В абстрактном классе могут быть обычные методы и свойства.
5. Принцип выбора: поведение у каждого своё → `abstract`, поведение одинаковое → обычный метод.

**Когда появляется ошибка:** при **объявлении класса**, когда PHP читает код, а не при вызове метода. Забытый метод видно сразу, а не в продакшене.

### Реализовать или вызвать

- **Реализовать / объявить** = написать тело метода в классе.
- **Вызвать** = выполнить метод на объекте (`$v->accelerate(10)`).

Наследник *реализует* абстрактный метод, вызывает его код снаружи.

---

## 4. `interface`

Проблема: `Phone`, `Drone` и `Car` умеют заряжаться, но общего родителя у них нет, а `extends` разрешён только от **одного** класса.

```php
interface Chargeable {
    public function charge(int $percent): void;
    public function getChargeLevel(): int;
}

class Phone implements Chargeable { /* реализует оба метода */ }
class Drone implements Chargeable { /* реализует оба метода */ }

function fullCharge(Chargeable $device): void {
    $device->charge(100);
}
```

Правила:

1. В интерфейсе только **сигнатуры**, без тел и без свойств.
2. Все методы интерфейса автоматически `public`.
3. Класс подключает интерфейс через `implements` и **обязан** реализовать все методы.
4. Интерфейсов можно несколько: `class Drone implements Chargeable, Flyable`.
5. `new Chargeable()` → Error: нельзя создать объект интерфейса.
6. Тип `Chargeable $device` принимает любой объект с этим контрактом, общий родитель не нужен.

### Сравнение

| | `abstract class` | `interface` |
|---|---|---|
| Общий код внутри | да | нет, только сигнатуры |
| Сколько можно взять | один (`extends`) | сколько угодно (`implements`) |
| Смысл | «**является** разновидностью» | «**умеет** делать» |

Классы, которые подключают интерфейс, называются **реализующими**, а не «дочерними». Дочерний бывает только у `extends`.

---

## 5. Композиция и внедрение зависимости (DI)

Отношения:

- `extends` = «**является**» (`ElectricTruck` является `ElectricCar`)
- композиция = «**имеет**» (`Car` имеет `Battery`)

```php
class Car {
    public function __construct(
        private Battery $battery   // объект передаётся снаружи
    ) {}

    public function plugIn(): void {
        $this->battery->charge(50);   // Car делегирует работу батарее
    }
}

$car = new Car(new Battery(capacity: 100));
```

Что важно:

1. `Car` **не наследует** `Battery`, а хранит её объект в свойстве.
2. Объект приходит в конструктор снаружи. Это и есть **DI** (dependency injection), так устроен Laravel.
3. Правила зарядки живут в `Battery`. Меняем их там, `Car` не трогаем.

### DI и `extends` — разные вещи

- **DI** = передать готовый объект в конструктор. Отношение «имеет».
- **`extends`** = унаследовать код родителя. Отношение «является».

Правило на практике: сомневаешься, выбирай композицию. Она гибче и связь слабее.

### Зачем в конструкторе указывать интерфейс

```php
class Car {
    public function __construct(private Chargeable $battery) {}
}
```

`Car` зависит от **контракта**, а не от конкретного класса. Поэтому:

- в `Car` можно передать любую батарею с этим контрактом;
- появится `SolidStateBattery`, и `Car` о ней не узнает, всё продолжит работать;
- для тестов можно подставить `FakeBattery`.

Интерфейс **ничего не централизует**: кода в нём нет. Реализация у каждого класса своя.

---

## 6. Все четыре идеи вместе

Интерфейс как контракт + абстрактный класс как общий код + композиция:

```php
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

    // charge() не реализован: его напишут FastBattery и SlowBattery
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

    public function getSpeed(): int {
        return $this->speed;
    }
}

class Car extends ElectricVehicle {
    public function __construct(
        private Chargeable $battery    // композиция + интерфейс
    ) {}

    public function accelerate(int $delta): void {
        if ($delta <= 0) {
            throw new InvalidArgumentException('Ускорение должно быть положительным');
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
$asimCar->plugIn();
$asimCar->accelerate(20);
echo $asimCar->getSpeed() . PHP_EOL;     // 20

$toghrulCar = new Car(new SlowBattery());
$toghrulCar->plugIn();
$toghrulCar->accelerate(15);
echo $toghrulCar->getSpeed() . PHP_EOL;  // 15
```

Почему так устроено:

- Абстрактный класс может реализовать интерфейс и **оставить** часть методов наследникам.
- У `ElectricVehicle` нет конструктора, поэтому в `Car` `parent::__construct()` не нужен.
- `$level` вынесен в родителя, чтобы не дублировать `getChargeLevel()` в каждой батарее.
- Интерфейс остаётся, пока могут появиться классы вне иерархии `Battery` (например, `Phone`).
- Для улучшения: `private $level` + защищённый метод с границами 0–100, чтобы наследник не мог записать туда 500.

---

## 7. Когда какая ошибка появляется

| Что случилось | Результат | Когда |
|---|---|---|
| Наследник не реализовал абстрактный метод | Fatal Error | при объявлении класса |
| Класс не реализовал метод интерфейса | Fatal Error | при объявлении класса |
| `new` от абстрактного класса или интерфейса | Error | при создании |
| Передали объект не того типа (`new Car(new Phone())`) | `TypeError` | при вызове |

PHP проверяет **объявленный** контракт, а не «похожесть» методов. Если у `Phone` есть те же методы, но нет `implements Chargeable`, PHP его не примет.

---

## 8. Ловушки

1. **`float` в `int`-свойстве.** `$percent * 1.5` даёт `float`, а `$level` объявлен как `int`. Работает на `75.0`, ломается на `22.5` (Deprecated в PHP 8.1+, дробная часть теряется). Решение: `(int)`, `intdiv()` или целые множители вроде `* 2`.
2. **Неверный тип исключения.** `InvalidArgumentException` = плохой аргумент. `RuntimeException` = плохое состояние объекта. Исключение должно описывать, **что** не так.
3. **Тихий `return` вместо исключения** на плохой аргумент скрывает баги.
4. **`protected` вместо `private`** позволяет наследнику записать в свойство что угодно. Правила лучше держать в методе.
5. **Путаница DI и `extends`.** Передать объект в конструктор и унаследовать класс это разные механизмы.

---

## 9. Итоги

| Что | Правило |
|---|---|
| Полиморфизм | один вызов, разное поведение, версию метода выбирает класс объекта |
| `abstract class` | нельзя создать, требует реализации методов, может содержать общий код |
| `interface` | чистый контракт, можно реализовать несколько |
| Композиция | «имеет» вместо «является», объект приходит в конструктор (DI) |
| Тип параметра | лучше указывать интерфейс, а не конкретный класс |
| Ошибки контракта | при объявлении класса, а не при вызове |

---

## 10. Проверь себя

1. Почему цикл с `$v->accelerate(10)` не проверяет тип `$v`?
2. Чем `abstract class` отличается от `interface`? Назови две разницы.
3. Что выведет `fullCharge(new Drone())`, если `charge()` делает `min($level + $percent * 2, 100)`?
4. Когда появится ошибка, если в `Phone` не реализован метод интерфейса, и когда, если в `Car` передать не тот объект?
5. Почему в конструкторе `Car` лучше указывать `Chargeable`, а не `FastBattery`?
6. Чем DI отличается от `extends`?
7. Что не так в `$this->level = min($this->level + $percent * 1.5, 100);`, если `$level` типа `int`?

> Ответ на вопрос 6: DI передаёт готовый объект в конструктор (отношение «имеет»), `extends` наследует код родителя (отношение «является»).

---

*Следующая тема: абстракция.*
