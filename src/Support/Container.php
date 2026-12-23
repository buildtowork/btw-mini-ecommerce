<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Support;

use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Tiny auto-wiring service container (one instance per request / CLI run).
 */
final class Container
{
    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, callable(self): object> */
    private array $factories = [];

    public function instance(string $id, object $instance): void
    {
        $this->instances[$id] = $instance;
    }

    /**
     * @param callable(self): object $factory
     */
    public function factory(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            /** @var T */
            return $this->instances[$id];
        }

        if (isset($this->factories[$id])) {
            $object = ($this->factories[$id])($this);
            if (!is_object($object)) {
                throw new RuntimeException('Factory for ' . $id . ' did not return an object.');
            }
            $this->instances[$id] = $object;

            /** @var T */
            return $object;
        }

        $object = $this->build($id);
        $this->instances[$id] = $object;

        /** @var T */
        return $object;
    }

    /**
     * @param class-string $class
     */
    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new RuntimeException('Class not found: ' . $class);
        }

        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }
        if (!$constructor->isPublic()) {
            throw new RuntimeException('Constructor is not public: ' . $class);
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->get($type->getName());
                continue;
            }
            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }
            throw new RuntimeException(
                'Cannot resolve parameter $' . $parameter->getName() . ' of ' . $class
            );
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
