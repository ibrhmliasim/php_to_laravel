# Наследование в PHP — конспект

> **Главная мысль:** видимость (`private` / `protected`) зависит от того, **где физически написан код**, а не от того, чей это объект.

---

## 1. Что такое наследование

Наследование — когда один класс **забирает всё готовое** у другого и добавляет своё.

`ElectricTruck extends ElectricCar` читается так: «Грузовик — это тоже электромобиль, но с дополнениями».

- `ElectricCar` — **родитель** (parent, базовый класс)
- `ElectricTruck` — **наследник** (child, дочерний класс)

Всё, что `public` и `protected` у родителя, наследник получает автоматически, включая конструктор.

---

## 2. Самый простой наследник

```php
class ElectricTruck extends ElectricCar {
}

$truck = new ElectricTruck(id: 3, batteryCapacity: 300, maxSpeed: 120, color: 'red');
$truck->accelerate(50);
echo $truck->getSpeed(); // 50
```

Класс пустой, но работает: методы и конструктор унаследованы.

---

## 3. Что наследник видит, а что нет

| Свойство родителя | Видно в наследнике? | Почему |
|---|---|---|
| `protected $speed` | да | protected = класс + наследники |
| `private $maxSpeed` | нет | private = только класс-владелец |
| `private $color` | нет | то же самое |

Что будет при обращении к `private` родителя из наследника:

```php
class ElectricTruck extends ElectricCar {
    public function showMax(): int {
        return $this->maxSpeed; // private родителя
    }
}
```

1. Для кода из `ElectricTruck` такого свойства **не существует**.
2. PHP выдаёт `Warning: Undefined property` и подставляет `null`.
3. Метод объявлен как `: int`, а вернулся `null` → `TypeError`.

**Важно:** `private`-свойство у объекта наследника **физически существует** (конструктор в него записал значение). Просто код наследника не имеет к нему доступа.

### Как исправить, не делая свойство public

```php
// Способ 1: геттер в родителе
public function getMaxSpeed(): int { return $this->maxSpeed; }

// Способ 2: если нужно наследникам — protected
protected int $maxSpeed;
```

Выбор: нужно наследникам, но не внешнему миру → `protected`. Нужно только прочитать → геттер. Не нужно никому → `private`.

---

## 4. Зачем нужен `protected`

```php
class ElectricTruck extends ElectricCar {
    public function emergencyStop(): void {
        $this->speed = 0; // speed — protected, наследнику доступно
    }
}
```

- `private $speed` → наследник не смог бы к нему обратиться.
- `public $speed` → любой код снаружи мог бы написать `$car->speed = 999` и обойти правила.
- `protected $speed` → **закрыто снаружи, открыто наследникам**.

---

## 5. Почему метод родителя работает с `private` на объекте наследника

```php
$truck = new ElectricTruck(id: 3, batteryCapacity: 300, maxSpeed: 120, color: 'red');
$truck->accelerate(200);
echo $truck->getSpeed(); // 120
```

`accelerate()` написан **внутри `ElectricCar`**, поэтому ему доступен `private $maxSpeed`, даже когда `$this` — это грузовик. Наследник сам доступа не получает, работает метод родителя.

> Код в `A` видит `private` у `A`, даже когда работает на объекте `B`.
> Код в `B` не видит `private` у `A`.

---

## 6. Свой конструктор в наследнике и `parent::__construct`

Нужно добавить свойство `loadCapacity` и при этом передать остальное родителю:

```php
class ElectricTruck extends ElectricCar {
    public function __construct(
        int $id,
        int $batteryCapacity,
        int $maxSpeed,
        string $color,
        protected int $loadCapacity   // новое свойство только у грузовика
    ) {
        parent::__construct($id, $batteryCapacity, $maxSpeed, $color);
    }

    public function canCarry(int $kg): bool {
        return $kg <= $this->loadCapacity;
    }
}

$truck = new ElectricTruck(
    id: 3, batteryCapacity: 200, maxSpeed: 120,
    color: 'blue', loadCapacity: 5000
);
```

Правила:

1. Свой `__construct` в наследнике **полностью заменяет** родительский. Родительский сам не вызывается.
2. Без `parent::__construct(...)` свойства родителя остаются **незаполненными**. Чтение даст `Error: must not be accessed before initialization`.
3. `parent` означает «класс, от которого я наследуюсь».
4. Параметры `$id`, `$maxSpeed` и др. в наследнике **без модификатора**: это обычные параметры, которые мы передаём дальше. Их хранит родитель.
5. Если написать `private int $maxSpeed` в наследнике, получится **второе, отдельное** свойство, а не родительское. Частая ошибка.
6. Параметр живёт, пока выполняется конструктор. Свойством он становится только через promotion (`private string $color`) или запись `$this->color = $color`.

### Типичная ошибка

```php
class ElectricTruck extends ElectricCar {
    public function __construct(private int $loadCapacity) {}   // нет parent::__construct
}
$t = new ElectricTruck(5000);
echo $t->getColor(); // Error: ElectricCar::$color must not be accessed before initialization
```

---

## 7. Переопределение методов

Наследник может заменить метод родителя, назвав свой так же:

```php
class ElectricTruck extends ElectricCar {
    public function accelerate(int $delta): void {
        parent::accelerate(intdiv($delta, 2)); // грузовик разгоняется вполовину медленнее
    }
}
```

`parent::accelerate(...)` вызывает версию родителя, чтобы не дублировать проверки и логику `min()`. Тот же приём, что и с конструктором.

---

## 8. Ловушка: запись в `private` родителя

```php
class A {
    private int $x = 1;
    public function getX(): int { return $this->x; }
}
class B extends A {
    public function setX(): void { $this->x = 99; }
}
$b = new B();
$b->setX();
echo $b->getX(); // 1, а не 99
```

Что происходит:

1. `setX()` написан в `B`, а `A::$x` для него невидим.
2. При **записи** PHP не бросает ошибку, а создаёт **второе, отдельное** свойство `x` (динамическое). В PHP 8.2+ будет `Deprecated: Creation of dynamic property`.
3. `getX()` написан в `A` и читает родительский `x`, там по-прежнему `1`.

В объекте живут **два разных `x`**. Код выполнился без падения, но результат неверный. Это самый неприятный вид бага.

Название «сеттер» ничего не гарантирует. Важно, **в каком классе он написан**.

---

## 9. Warning или Fatal: в чём разница

```php
class A {
    private int $secret = 10;
    protected int $shared = 20;
}
```

| Обращение | Результат | Почему |
|---|---|---|
| `$b->shared` снаружи | `Fatal Error: Cannot access protected property` | свойство **видно**, но доступ запрещён |
| `$this->secret` из `B` | `Warning: Undefined property` + `null` | для `B` свойство **не существует** |

`private` у родителя «невидим» для наследника. `protected` «виден, но закрыт» для внешнего мира.

---

## 10. Итоги

| Что | Правило |
|---|---|
| `extends` | наследник получает всё `public` и `protected` |
| `private` родителя | наследнику невидим, но живёт в объекте и работает через методы родителя |
| Проверка доступа | зависит от **места, где написан код**, а не от того, чей объект |
| Свой `__construct` | заменяет родительский, нужен `parent::__construct(...)` |
| Переопределение метода | то же имя в наследнике, `parent::метод()` вызывает версию родителя |
| Запись в `private` родителя | создаёт отдельное свойство, баг без ошибки |
| Лишний `private` в параметрах наследника | создаёт второе свойство, а не родительское |

---

## 11. Проверь себя

1. Что произойдёт при `return $this->maxSpeed;` в наследнике, если `maxSpeed` — `private` у родителя? Назови два шага.
2. Почему `$truck->accelerate(200)` работает, если `maxSpeed` наследнику не виден?
3. Что не так в конструкторе наследника без `parent::__construct(...)`?
4. Что выведет код из раздела 8 и почему не `99`?
5. Почему `$b->shared` даёт Fatal, а `$this->secret` в наследнике только Warning?
6. Как сделать так, чтобы `HeavyTruck extends ElectricTruck` мог читать `loadCapacity` напрямую, но снаружи он был закрыт?

> Ответ на вопрос 6: `protected int $loadCapacity`.

---

*Следующая тема: полиморфизм (interface и abstract), затем магические методы (`__get`, `__set`, `__call`, `__callStatic`, `__invoke`, `__toString`).*
