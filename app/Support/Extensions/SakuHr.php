<?php

namespace App\Support\Extensions;

use Illuminate\Database\Eloquent\Model;

class SakuHr
{
    /** @var array<string, list<callable(Model): void>> */
    protected static array $modelHooks = [];

    /** @var array<string, string> */
    protected static array $livewireOverrides = [];

    /**
     * Register a hook invoked when an exact matching model class boots.
     *
     * @param  callable(Model): void  $callback
     */
    public static function bootingModel(string $modelClass, callable $callback): void
    {
        static::$modelHooks[$modelClass][] = $callback;
    }

    /**
     * Invoke hooks registered for the model's exact class name.
     */
    public static function applyModelHooks(Model $model): void
    {
        $callbacks = static::$modelHooks[$model::class] ?? [];

        foreach ($callbacks as $callback) {
            $callback($model);
        }
    }

    /**
     * Override a Livewire component class mapped to the given alias.
     */
    public static function overrideLivewire(string $alias, string $componentClass): void
    {
        static::$livewireOverrides[$alias] = $componentClass;
    }

    /**
     * Resolve the registered Livewire component class for an alias or return the default.
     */
    public static function resolveLivewire(string $alias, string $defaultClass): string
    {
        return static::$livewireOverrides[$alias] ?? $defaultClass;
    }

    /**
     * Clear all registered hooks and component overrides.
     */
    public static function reset(): void
    {
        static::$modelHooks = [];
        static::$livewireOverrides = [];
    }
}
