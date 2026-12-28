# Магические методы в PHP — конспект
 
> **Главная мысль:** магический метод вызывает **PHP сам**, когда наступает определённое событие. Ты его только описываешь в классе.
 
---
 
## Введение
 
Обычный метод ты вызываешь сам: `$car->accelerate(10)`. Магический метод срабатывает по событию. Это событие называется **триггер**.
 
Имена магических методов начинаются с `__`. PHP оставил такие имена для себя, поэтому свои методы так не называй.
 
| Метод | Триггер |
|---|---|
| `__construct(...)` | `new Класс(...)` |
| `__get($name)` | чтение **недоступного** свойства |
| `__set($name, $value)` | запись в **недоступное** свойство |
| `__isset($name)` | `isset()`, `empty()`, `??` на недоступном свойстве |
| `__unset($name)` | `unset()` на недоступном свойстве |
| `__call($name, $args)` | вызов недоступного метода через `->` |
| `__callStatic($name, $args)` | вызов недоступного метода через `::` |
 
### Что значит «недоступное»
 
- свойство есть, но оно `private` или `protected`, а обращаются **снаружи** класса;
- свойства нет вообще.
 
Если свойство есть и доступно из этого места кода, PHP работает с ним напрямую. **Магии нет.**
 
---
 
## `__construct`
 
Вызывается автоматически при `new`. Нужен, чтобы объект сразу получил свои данные.
 
```php
class ElectricCar {
    public function __construct(private string $color) {}
}
 
$car = new ElectricCar('white');
```
 
`private string $color` прямо в скобках называется **constructor promotion**: PHP сам объявляет свойство и записывает в него значение.
 
Если у наследника нет своего конструктора, работает конструктор родителя.
 
### В Laravel
 
```php
class AuthController extends Controller {
    public function __construct(protected AuthService $authService) {}
}
```
 
`new AuthController(...)` ты нигде не пишешь. Это делает Laravel: читает конструктор, видит тип `AuthService`, создаёт его и передаёт внутрь. Это **DI** (внедрение зависимости).
 
---
 
## `__get`
 
Срабатывает при **чтении** недоступного свойства.
 
```php
class ElectricCar {
    public function __construct(private string $color) {}
 
    public function __get(string $name): mixed {
        return $this->$name;
    }
}
 
$car = new ElectricCar('white');
echo $car->color; // white
```
 
### По шагам
 
1. Снаружи читаем `$car->color`, а оно `private`.
2. PHP вызывает `__get('color')`, в `$name` приходит строка `'color'`.
3. `__get` находится внутри класса, поэтому `private` ему доступно.
4. `$this->$name` значит `$this->color` (имя свойства взято из переменной).
 
### Опасность
 
Такой `__get` открывает на чтение **все** свойства. Ограничивай список:
 
```php
public function __get(string $name): mixed {
    return match ($name) {
        'color' => $this->color,
        default => throw new LogicException("Свойство $name недоступно"),
    };
}
```
 
### Когда он нужен
 
Когда имена свойств нельзя написать в классе заранее, например это колонки таблицы БД. Если имя известно, хватит геттера или `public readonly`.
 
### Ленивая загрузка
 
Дорогие данные получаем только при первом обращении и сохраняем.
 
```php
class Post {
    private ?array $comments = null;
 
    public function __get(string $name): mixed {
        if ($name === 'comments') {
            if ($this->comments === null) {
                echo "Запрос в БД...\n";
                $this->comments = ['Отлично!', 'Спасибо'];
            }
            return $this->comments;
        }
        return null;
    }
}
 
$post = new Post();
$post->comments; // Запрос в БД...
$post->comments; // запроса нет, данные уже сохранены
```
 
Обратная сторона называется **N+1**: 100 постов в цикле дают 1 запрос за постами и ещё 100 за комментариями. В Laravel это решает `Post::with('comments')`.
 
---
 
## `__set`
 
Срабатывает при **записи** в недоступное свойство.
 
```php
$config->env = 'prod';
// __set('env', 'prod')
```
 
- `$name` — **имя** слева от `=`, всегда строка.
- `$value` — **значение** справа от `=`, любого типа, тип сохраняется.
 
### Запись по правилам
 
```php
class ElectricCar {
    private int $speed = 0;
 
    public function __set(string $name, mixed $value): void {
        if ($name !== 'speed') {
            throw new LogicException("Свойство $name недоступно для записи");
        }
        if ($value < 0) {
            throw new InvalidArgumentException('Скорость не может быть отрицательной');
        }
        $this->speed = $value;
    }
}
```
 
### Ловушка
 
Если свойства нет и `__set` не написан, PHP создаст новое свойство на лету (с PHP 8.2 это `Deprecated`).
 
### `public` и `readonly`
 
У `public`-свойства `__set` не вызывается: оно доступно, PHP пишет напрямую. Чтобы читать было можно, а менять нельзя, есть `readonly`:
 
```php
readonly class RegisterDTO {
    public function __construct(public string $email) {}
}
 
$dto = new RegisterDTO('a@b.com');
echo $dto->email;        // читать можно
$dto->email = 'x@y.com'; // Error
```
 
---
 
## `__isset`
 
Отвечает на вопрос «есть ли значение?». `isset()` **не спрашивает у `__get`**, он спрашивает у `__isset`.
 
```php
public function __isset(string $name): bool {
    return isset($this->items[$name]);
}
```
 
Без `__isset` на недоступном свойстве `isset($config->debug)` вернёт `false`, а `$config->debug ?? 'нет'` вернёт `'нет'`, хотя `__get` значение читает.
 
**Правило:** пишешь `__get`, подумай про `__isset`.
 
---
 
## `__unset`
 
Срабатывает при `unset()` на недоступном свойстве.
 
```php
public function __unset(string $name): void {
    unset($this->items[$name]);
}
```
 
---
 
## `__call`
 
Срабатывает, когда через **объект** вызывают метод, которого нет или который закрыт. Объявляется **без** `static`.
 
```php
class Robot {
    public function __call(string $name, array $args): mixed {
        echo "$name, аргументов: " . count($args);
        return null;
    }
}
 
(new Robot())->jump('high'); // jump, аргументов: 1
```
 
- `$name` — имя вызванного метода.
- `$args` — всегда массив: `['high']` или `[]`.
 
---
 
## `__callStatic`
 
Срабатывает при вызове через **класс** (`::`). Обязательно `static`, поэтому `$this` внутри нет. Сам PHP методы не создаёт: что делать с вызовом, решаешь ты.
 
```php
class Calculator {
    public function sum(int $a, int $b): int {
        return $a + $b;
    }
}
 
class Calc {
    public static function __callStatic(string $name, array $args): mixed {
        $calculator = new Calculator();
 
        if (!is_callable([$calculator, $name])) {
            throw new BadMethodCallException("Неизвестный метод: $name");
        }
 
        return $calculator->$name(...$args);
    }
}
 
echo Calc::sum(2, 3); // 5
```
 
### Что такое `...`
 
Распаковывает массив в отдельные аргументы по порядку: `sum(...[2, 3])` это `sum(2, 3)`.
 
### Ловушки
 
- **Регистр.** Имена методов в PHP не чувствительны к регистру: `Calc::SUM(2, 3)` вернёт `5`.
- **Мало аргументов.** `Calc::sum(2)` даёт `ArgumentCountError`, тело `sum` не выполняется.
- **`private`- метод.** `method_exists()` отвечает «есть ли», а `is_callable()` отвечает «можно ли вызвать отсюда».

### Полная цепочка для `Calc::sum(2, 3)`:

1. PHP ищет в `Calc` метод `sum` и не находит.
2. PHP сам вызывает `__callStatic('sum', [2, 3])`: `$name = 'sum'`, `$args = [2, 3]`.
3. Создаётся объект `Calculator`.
4. Проверяется, можно ли вызвать у него `sum`.
5. `$calculate->$name(...$args)` превращается в `$calculate->sum(2, 3)`.
6. Результат `5` возвращается через `return` обратно в `echo`.
 
---
 
## Всё вместе: класс `Config`
 
Данные лежат в массиве, а снаружи выглядят как свойства.
 
```php
class Config {
    public function __construct(private array $items = []) {}
 
    public function __get(string $name): mixed {
        return $this->items[$name] ?? null;
    }
 
    public function __set(string $name, mixed $value): void {
        $this->items[$name] = $value;
    }
 
    public function __isset(string $name): bool {
        return isset($this->items[$name]);
    }
 
    public function __unset(string $name): void {
        unset($this->items[$name]);
    }
}
 
$config = new Config(['debug' => true]);
var_dump($config->debug);      // true
$config->env = 'prod';
echo $config->env;             // prod
var_dump(isset($config->env)); // true
unset($config->env);
var_dump($config->env);        // NULL
```
 
- `$this->items` не вызывает `__get`: внутри класса свойство доступно.
- `?? null` возвращает `null` вместо предупреждения, если ключа нет.
- `$config->list[] = 1` не сработает: `__get` отдаёт копию.
 
---
 
## Где это в Laravel: модель `User`
 
`User` наследуется так: `User → Authenticatable → Model`. Магические методы лежат в `Model`, поэтому в `User` ты их не пишешь.
 
### Чтение
 
`$user->email` → свойства нет → `Model::__get` → `getAttribute()` → значение из массива `$attributes`.
 
То же со связями: `$user->addresses()` возвращает объект связи, а `$user->addresses` через `__get` выполняет запрос и запоминает результат.
 
### Запись
 
`$user->password = 'plain123'` → `Model::__set` → `setAttribute()` → cast `hashed` → в `$attributes` попадает уже хеш. В БД он уйдёт только после `save()`.
 
`User::create([...])` пишет через тот же `setAttribute()`, но сначала пропускает только ключи из `$fillable`. Это защита от записи чего-то вроде `role => admin`.
 
---
 
## Проверь себя
 
1. Когда срабатывает `__get`?
2. Чем `$name` отличается от `$value`?
3. Что вернёт `isset()` на недоступном свойстве без `__isset`?
4. Почему `$this->items` внутри `Config` не вызывает `__get`?
5. Вызовется ли `__set` при записи в `public`-свойство?
6. Где `'plain123'` превращается в хеш?
 
### Ответы
 
1. При чтении свойства, которое закрыто снаружи или не существует.
2. `$name` это имя свойства, `$value` это записываемое значение.
3. `false`.
4. Свойство существует и доступно внутри класса.
5. Нет.
6. В `setAttribute()` благодаря cast `hashed`, ещё до `save()`.
 
---
 
*Дальше: `__invoke` и `__toString`.*
 