<?php

namespace App\Services\Search;

use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Floor\Floor;
use App\Models\General\Person;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Models\Storage\Shelf;
use App\Services\Containers\ContainerLink;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;

/** A private index projection and its authorized web destination. */
final readonly class SearchEntity
{
    /**
     * @param  class-string<Model>  $model
     * @param  list<string>  $permissions
     */
    public function __construct(
        public string $key,
        public string $model,
        public array $permissions,
        public string $icon,
        public string $route,
        public ?string $parameter = null,
        public bool $global = false,
        public ?string $section = null,
    ) {}

    public function index(): string
    {
        return config('item_search.index').'-'.$this->key;
    }

    /** @return Builder<Model> */
    public function query(?int $org = null): Builder
    {
        $query = $this->model::query();
        if (! $this->global && $org !== null) {
            $query->where('organization_id', $org);
        }

        return $query;
    }

    /** @return list<string> */
    public function selectors(): array
    {
        /** @var list<string> $selectors */
        $selectors = SearchSelectors::forModel($this->model, config('database_search.locales'));

        return $selectors;
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public function project(Builder $query): Builder
    {
        $grammar = $query->getQuery()->getGrammar();
        $columns = array_map($grammar->wrap(...), $this->selectors());
        $bindings = [];
        foreach (SpatialSearchExpressions::forModel($this->model, $grammar) as $fragment) {
            $columns[] = $fragment->sql;
            array_push($bindings, ...$fragment->bindings);
        }
        $expression = 'jsonb_build_array('.implode(', ', $columns).')::text';

        // Selectors are validated by SearchSelectors and quoted by the SQL grammar.
        // @phpstan-ignore argument.type
        return $query->selectRaw($expression.' as search_text, md5('.$expression.') as search_revision', [...$bindings, ...$bindings]);
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public function literal(Builder $query, string $term): Builder
    {
        $pattern = SearchPattern::containsLiteral($term);

        return $query->where(function (Builder $nested) use ($pattern): void {
            $nested->whereAny($this->selectors(), 'ilike', $pattern);
            foreach (SpatialSearchExpressions::forModel($this->model, $nested->getQuery()->getGrammar()) as $expression) {
                // @phpstan-ignore argument.type
                $nested->orWhereRaw($expression->sql.' ILIKE ?', [...$expression->bindings, $pattern]);
            }
        });
    }

    public function name(Model $row): string
    {
        return (string) match (true) {
            $row instanceof Floor => $row->name,
            $row instanceof Person => $row->display_name,
            $row instanceof SerialNumber => $row->serial_number,
            default => $row->getAttribute('translated_name') ?: $row->getAttribute('name') ?: $row->getKey(),
        };
    }

    /** @return array<string,mixed> */
    public function result(Model $row): array
    {
        $name = $this->name($row);
        $params = $this->global ? [] : ['organization' => $row->getAttribute('organization_id')];
        $href = match (true) {
            $row instanceof Container => ContainerLink::href($row),
            $row instanceof Shelf => route($this->route, $params + ['equipment' => $row->equipmentSection->equipment_id, 'shelf' => $row->getKey()], absolute: false),
            $row instanceof SerialNumber => route($this->route, $params + ['item' => $row->item_id], absolute: false),
            $this->section !== null => route($this->route, ['section' => $this->section, 'search' => $name], absolute: false),
            $this->parameter !== null => route($this->route, $params + [$this->parameter => $row->getKey()], absolute: false),
            default => route($this->route, $params + ['search' => $row->getAttribute('name') ?: $name], absolute: false),
        };

        return [
            'id' => $row->getKey(),
            'name' => $name,
            'subtitle' => $row->getAttribute('code'),
            'icon' => $row->getAttribute('icon') ?: $this->icon,
            'image' => $row instanceof InventoryMediaOwner ? app(InventoryMedia::class)->url($row, 'image') : null,
            'href' => $href,
        ];
    }
}
