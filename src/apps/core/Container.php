<?php
declare(strict_types=1);

namespace App\Apps\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

final class Container
{
    private array $bindings = [];
    private array $instances = [];

    /**
     * Register a factory that builds one shared instance.
     *
     * @param string $id Service identifier or class name.
     * @param Closure $factory Factory that creates the instance.
     * @return void
     */
    public function singleton(string $id, Closure $factory): void
    {
        $this->bindings[$id] = ['factory' => $factory, 'shared' => true];
    }

    /**
     * Register a factory that builds a new instance per resolution.
     *
     * @param string $id Service identifier or class name.
     * @param Closure $factory Factory that creates the instance.
     * @return void
     */
    public function bind(string $id, Closure $factory): void
    {
        $this->bindings[$id] = ['factory' => $factory, 'shared' => false];
    }

    /**
     * Register an already-built object as the shared instance.
     *
     * @param string $id Service identifier or class name.
     * @param object $instance The pre-built object to reuse.
     * @return void
     */
    public function instance(string $id, object $instance): void
    {
        $this->instances[$id] = $instance;
    }

    /**
     * Resolve a service from the container, creating it if needed.
     * Falls back to reflection-based auto-wiring when no binding exists.
     *
     * @param string $id Fully qualified class or service name.
     * @return object Resolved service instance.
     */
    public function get(string $id): object
    {
        // Return cached shared instance when available.
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        // Build instance from registered factory binding.
        if (isset($this->bindings[$id])) {
            $binding = $this->bindings[$id];
            $instance = ($binding['factory'])($this);

            if (!is_object($instance)) {
                throw new RuntimeException('Container factories must return an object.');
            }

            if ($binding['shared']) {
                $this->instances[$id] = $instance;
            }

            return $instance;
        }

        // Fall back to reflection-based auto-wiring.
        $reflection = new ReflectionClass($id);

        if (!$reflection->isInstantiable()) {
            throw new RuntimeException('Class is not instantiable: ' . $id);
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return $reflection->newInstance();
        }

        // Resolve constructor arguments recursively.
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

            throw new RuntimeException('Cannot resolve parameter $' . $parameter->getName() . ' for ' . $id);
        }

        // Instantiate class with resolved arguments.
        return $reflection->newInstanceArgs($arguments);
    }
}
