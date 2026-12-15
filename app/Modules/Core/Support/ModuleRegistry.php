<?php

declare(strict_types=1);

namespace App\Modules\Core\Support;

/**
 * Discovers module service providers following the convention
 * app/Modules/{Name}/{Name}ServiceProvider.php.
 *
 * A module directory without a provider is a planned module (documented
 * by its README.md) and is not booted.
 */
final class ModuleRegistry
{
    public function __construct(private readonly string $modulesPath) {}

    /**
     * @return list<string> module names, sorted
     */
    public function all(): array
    {
        $dirs = glob($this->modulesPath.'/*', GLOB_ONLYDIR) ?: [];
        $names = array_map('basename', $dirs);
        sort($names);

        return $names;
    }

    /**
     * @return list<class-string<ModuleServiceProvider>>
     */
    public function providers(): array
    {
        $providers = [];

        foreach ($this->all() as $name) {
            if ($name === 'Core') {
                continue; // Core is registered explicitly in bootstrap/providers.php
            }

            if (! is_file("{$this->modulesPath}/{$name}/{$name}ServiceProvider.php")) {
                continue;
            }

            $class = "App\\Modules\\{$name}\\{$name}ServiceProvider";

            if (class_exists($class) && is_subclass_of($class, ModuleServiceProvider::class)) {
                $providers[] = $class;
            }
        }

        return $providers;
    }

    /**
     * @return list<string>
     */
    public function active(): array
    {
        return array_values(array_map(
            static fn (string $class): string => explode('\\', $class)[2],
            $this->providers(),
        ));
    }

    /**
     * @return list<string>
     */
    public function planned(): array
    {
        return array_values(array_diff($this->all(), ['Core'], $this->active()));
    }
}
