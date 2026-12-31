<?php

namespace App\Http\Responses;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Models\User;
use App\Services\BackgroundTasks\BackgroundTaskPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\Organizations\Models\Organization;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class WorkspaceReturn
{
    private const DIRECTORIES = [
        'locations' => [PermissionNames::LOCATIONS_VIEW],
        'floors' => OrganizationAccessRequirements::FLOORS_VIEW,
        'custom-attributes' => [PermissionNames::CUSTOM_ATTRIBUTES_VIEW],
        'brands' => [PermissionNames::BRANDS_VIEW],
        'categories' => [PermissionNames::CATEGORIES_VIEW],
        'tags' => [PermissionNames::TAGS_VIEW],
        'rooms' => OrganizationAccessRequirements::ROOMS_VIEW,
        'persons' => [PermissionNames::PERSONS_VIEW],
        'vehicles' => [PermissionNames::VEHICLES_VIEW],
        'item-collections' => [PermissionNames::COLLECTIONS_VIEW],
    ];

    public function __construct(private BackgroundTaskPage $tasks) {}

    public function to(Request $request, User $user, Organization $organization, bool $organizationChanged): RedirectResponse
    {
        $source = SameOriginReferer::read($request);
        if ($source === null) {
            return to_route('dashboard');
        }
        $url = $request->getSchemeAndHttpHost().$source['path'].(isset($source['query']) ? '?'.$source['query'] : '');
        try {
            $route = Route::getRoutes()->match(Request::create($url, 'GET'));
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return to_route('dashboard');
        }
        $name = $route->getName();
        if (! in_array('auth', $route->gatherMiddleware(), true) || $name === null || str_ends_with($name, '.image')) {
            return to_route('dashboard');
        }

        parse_str($source['query'] ?? '', $query);
        foreach (self::DIRECTORIES as $directory => $permissions) {
            if (! in_array($name, [$directory.'.index', $directory.'.organization'], true)) {
                continue;
            }
            if (! $user->organizationPermissionSet($organization)->allows(...$permissions)) {
                return to_route('dashboard');
            }
            $routeOrganization = $route->parameter('organization');
            $scopeChanged = $organizationChanged || ($name === $directory.'.organization' && (! is_string($routeOrganization) || (int) $routeOrganization !== $organization->id));
            if ($scopeChanged) {
                // Capability-dependent filters of the previous organization may no longer be available.
                $query = array_intersect_key($query, array_flip(['search', 'sort', 'status', 'type', 'is_default']));
                if (is_string($query['sort'] ?? null) && str_ends_with($query['sort'], '-count')) {
                    unset($query['sort']);
                }
            }
            unset($query['organization']);
            if ($scopeChanged || in_array($directory, ['floors', 'rooms', 'vehicles'], true)) {
                unset($query['location_id'], $query['floor_id'], $query['page']);
                if ($directory === 'vehicles') {
                    unset($query['room_id']);
                }
            }

            // Keep the same directory, including the unscoped URL where possible.
            return $name === $directory.'.organization'
                ? to_route($name, [...$query, 'organization' => $organization->id])
                : to_route($name, $query);
        }

        if ($name === 'background-tasks.index' && $organizationChanged) {
            if (! $this->tasks->canView($user, $organization)) {
                return to_route('dashboard');
            }

            // Task keys and available scopes may differ in the new organization.
            return to_route($name, array_intersect_key($query, ['status' => true]));
        }

        // Other pages, including explicitly addressed entity details, retain their URL.
        return redirect()->to($url);
    }
}
