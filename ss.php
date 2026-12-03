<?php

// class Model0
// {
//     private array $attributes = [];

//     public function __set(string $name, mixed $value)
//     {
//         $this->attributes[$name] = $value;
//     }

//     public function __get(string $name)
//     {
//         return $this->attributes[$name] ?? null;
//     }

//     public function __isset (string $name) :bool
//     {
//         return isset($this->attributes[$name]);
//     }
// }

// $u = new Model0();
// $u->name = 'Asim';
// echo $u->name; //
// isset($u->name);

// $u->nick = null;
// var_dump(isset($u->nick));

// class Counter 
// {
//     private int $count = 0;

//     public function __invoke(): int
//     {
//         $this->count++;
//         return $this->count;
//     }
// }

// $c = new Counter();
// echo $c();
// echo $c();
// echo $c();
// echo $c();

// class UserDB 
// {
//     public function __call(string $method, array $args)
//     {
//         if ($method === 'find') {
//             if (empty($args[0])) {
//                 echo 'Не указан ID пользователя';
//             } else {
//                 echo "Ищем пользователя с ID {$args[0]}";
//             }
//         } else {
//             echo "Неизвестный метод: {$method}";
//         }
//     }
// }

// $u = new UserDB();
// $u->find(0);

class User 
{ 
    private array $db = []; 

    public function __get(string $name)
    {
        echo "Читаем свойство: {$name}";
        return $this->db[$name] ?? null;
    }
       
    public function __set(string $name, mixed $value)
    {
        $this->db[$name] = $value;
        echo "Записываем свойство: {$name} = {$value}";
    }
}

$user = new User();
echo $user->name;     // __get()
$user->name = 'Asim'; // __set()
