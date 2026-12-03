<?php

class QueryBuilder
{
    private string $table;
    private array $information = [];

    public function __construct(string $table)
    {
        $this->table = $table;
    }

    public function where(string $column, string|int $value): self
    {
        $this->information[$column] = $value;
        return $this;
    }

    public function get(): array 
    {
        return ['table' => $this->table, 'where' => $this->information];
    }

    public function toSql():string
    {
        $parts = [];
        foreach ($this->information as $column => $value) {
            $parts[] = is_int($value) ? "{$column} = {$value}" : "{$column} = '{$value}'";
        }

        return "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $parts);
    }

}

// class Model 
// {
//     public static function __callStatic(string $method, array $args)
//     {
//         $obj = new QueryBuilder(static::class);
//         return $obj->$method(...$args);
//     }
// }

// class User extends Model {}
// class Post extends Model {}

// print_r(User::where('name', 'Asim')->where('age', 24)->get());
// print_r(Post::where('title', 'Hello')->get());

// echo User::where('name', 'Asim')->where('age', 24)->toSql();


// =================================================================================
// =================================================================================
// =================================================================================
// =================================================================================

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