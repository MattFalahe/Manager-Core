<?php

namespace Illuminate\Database\Eloquent;

/**
 * A model that keeps its attributes in memory: what a test hands it, or what
 * create() and update() give it. Nothing reaches a database.
 */
abstract class Model
{
    protected $attributes = [];

    public function __construct(array $attributes = [])
    {
        $this->attributes = $attributes;
    }

    public function __get($key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set($key, $value)
    {
        $this->attributes[$key] = $value;
    }

    public function __isset($key)
    {
        return isset($this->attributes[$key]);
    }

    public static function create(array $attributes = [])
    {
        return new static($attributes);
    }

    public function update(array $attributes = [])
    {
        $this->attributes = $attributes + $this->attributes;

        return true;
    }
}
