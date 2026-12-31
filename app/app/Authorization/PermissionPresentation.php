<?php

namespace App\Authorization;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\Attributes\PermissionOperation;
use App\Enums\Authorization\PermissionTone;
use Illuminate\Routing\Router;
use ReflectionClass;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

/** Presentation only; never used to discover, add or grant permissions. */
#[PermissionOperation('view', 'eye', PermissionTone::Sky)]
#[PermissionOperation('create', 'plus', PermissionTone::Emerald)]
#[PermissionOperation('edit', 'pencil', PermissionTone::Amber)]
#[PermissionOperation('delete', 'trash-2', PermissionTone::Red)]
#[PermissionOperation('restore', 'refresh-cw', PermissionTone::Violet)]
#[PermissionOperation('layout-edit', 'layout-grid', PermissionTone::Indigo)]
final class PermissionPresentation
{
    /** @var array<string, array<string, PermissionGroup>> */
    private array $groups = [];

    /** @var array<string, array<string, PermissionOperation>> */
    private array $operations = [];

    private bool $loaded = false;

    public function __construct(private readonly Router $router) {}

    /** @return array{groupIcon: string, icon: string, tone: string} */
    public function for(string $name, PermissionScope $scope): array
    {
        $this->load();
        $parts = explode('.', $name, 2);
        $group = count($parts) === 2 ? $parts[0] : 'general';
        $action = $parts[1] ?? $name;
        $operation = $this->operations[$scope->value][$name]
            ?? $this->operations[$scope->value][$action]
            ?? null;

        return [
            'groupIcon' => $this->groups[$scope->value][$group]->icon ?? 'folder',
            'icon' => $operation->icon ?? 'key-round',
            'tone' => ($operation->tone ?? PermissionTone::Neutral)->value,
        ];
    }

    private function load(): void
    {
        if ($this->loaded) {
            return;
        }

        // Temporary registries for unported operations; actual controllers come from registered routes.
        $classes = [GlobalPermissions::class, OrganizationPermissions::class];
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $controller = $route->getControllerClass();
            if (is_string($controller) && class_exists($controller)) {
                $classes[] = $controller;
            }
        }

        // Common operations are defaults; controller-specific overrides can declare their scope.
        foreach ((new ReflectionClass(self::class))->getAttributes(PermissionOperation::class) as $attribute) {
            $this->registerOperation($attribute->newInstance());
        }
        foreach (array_unique($classes) as $class) {
            $reflection = new ReflectionClass($class);
            foreach ($reflection->getAttributes(PermissionGroup::class) as $attribute) {
                $group = $attribute->newInstance();
                $this->groups[$group->scope->value][$group->name] = $group;
            }
            foreach ($reflection->getAttributes(PermissionOperation::class) as $attribute) {
                $this->registerOperation($attribute->newInstance());
            }
        }

        $this->loaded = true;
    }

    private function registerOperation(PermissionOperation $operation): void
    {
        foreach ($operation->scope !== null ? [$operation->scope] : PermissionScope::cases() as $scope) {
            $this->operations[$scope->value][$operation->name] = $operation;
        }
    }
}
