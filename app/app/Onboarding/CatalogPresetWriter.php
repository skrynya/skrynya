<?php

namespace App\Onboarding;

use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use LogicException;
use Skrynya\Laravel\Onboarding\Support\SelectedModelPreset;
use Skrynya\Laravel\Onboarding\Support\SetupContext;
use Skrynya\Laravel\Userstamps\Actors\ActorContext;

final readonly class CatalogPresetWriter
{
    public function __construct(private CustomAttributePresetWriter $customAttributes, private ActorContext $actors) {}

    public function apply(SelectedModelPreset $preset, SetupContext $context): void
    {
        $actor = $context->get('user_id');
        if (! is_int($actor) || $actor <= 0) {
            throw new LogicException('The installation account must be created before its catalog.');
        }

        // Attribution belongs to the account created in this transaction, not
        // an ambient session which may point to a deleted installation.
        $this->actors->runAs($actor, fn () => $this->applyRecords($preset, $context));
    }

    private function applyRecords(SelectedModelPreset $preset, SetupContext $context): void
    {
        $connection = $context->connection->getName();

        if ($preset->preset->model === Category::class) {
            $this->applyCategories($preset->records, $context);

            return;
        }

        foreach ($preset->records as $record) {
            match ($preset->preset->model) {
                PrintTemplate::class => $this->applyPrintTemplate($record, $context),
                Brand::class, Tag::class => $this->applyNamed($preset->preset->model, $record, $context),
                ContainerType::class, EquipmentType::class, ItemType::class => $this->applyType($preset->preset->model, $record, $context),
                CustomAttribute::class => $this->customAttributes->apply($record, $connection, $this->organizationId($context)),
                Icon::class => Icon::on($connection)->firstOrCreate(['name' => $record['name']]),
                UnitOfMeasurementType::class => UnitOfMeasurementType::on($connection)->firstOrCreate(
                    ['code' => $record['code']],
                    $record,
                ),
                UnitOfMeasurement::class => $this->applyUnit($record, $connection),
                default => throw new LogicException('Unsupported catalog preset model.'),
            };
        }
    }

    /** @param array<string,mixed> $record */
    private function applyPrintTemplate(array $record, SetupContext $context): void
    {
        $organization = $this->organizationId($context);
        $template = PrintTemplate::on($context->connection->getName())->where('organization_id', $organization)->firstOrNew(['name' => $record['name']]);
        if (! $template->exists) {
            $template->fill($record)->forceFill(['organization_id' => $organization, 'is_system' => true])->save();
        }
    }

    /**
     * @param  class-string<Brand|Tag>  $model
     * @param  array<string,mixed>  $record
     */
    private function applyNamed(string $model, array $record, SetupContext $context): void
    {
        $organization = $this->organizationId($context);
        $entity = $model::on($context->connection->getName())
            ->where('organization_id', $organization)->firstOrNew(['name' => $record['name']]);
        if (! $entity->exists) {
            $entity->fill($record)->forceFill(['organization_id' => $organization])->save();
        }
    }

    /**
     * @param  class-string<ContainerType|EquipmentType|ItemType>  $model
     * @param  array<string,mixed>  $record
     */
    private function applyType(string $model, array $record, SetupContext $context): void
    {
        $organization = $this->organizationId($context);
        $type = $model::on($context->connection->getName())
            ->where('organization_id', $organization)->firstOrNew(['code' => $record['code']]);
        if (! $type->exists) {
            $type->fill($record)->forceFill(['organization_id' => $organization]);
            foreach ($type->declaredExtraFields() as $field => $definition) {
                if (array_key_exists($field, $record)) {
                    $type->setAttribute($field, $record[$field]);
                }
            }
            $type->save();
        }
    }

    /** @param array<array-key,array<string,mixed>> $records */
    private function applyCategories(array $records, SetupContext $context): void
    {
        $organization = $this->organizationId($context);
        $ordered = CategoryPresetOrder::sort($records) ?? throw new LogicException('Invalid selected category hierarchy.');
        $ids = [];
        foreach ($ordered as $record) {
            $category = Category::on($context->connection->getName())
                ->where('organization_id', $organization)->firstOrNew(['name' => $record['name']]);
            if (! $category->exists) {
                // The old seed used a placeholder image, not a stored media object.
                $category->fill([
                    'icon' => $record['icon'],
                    'translations' => $record['translations'],
                    'parent_id' => isset($record['parent_name']) ? $ids[$record['parent_name']] : null,
                ])->forceFill(['organization_id' => $organization])->save();
            }
            $ids[$record['name']] = $category->getKey();
        }
    }

    private function organizationId(SetupContext $context): int
    {
        $id = $context->get('organization_id');
        if (! is_int($id) || $id <= 0) {
            throw new LogicException('The organization must be created before its catalog.');
        }

        return $id;
    }

    /** @param array<string,mixed> $record */
    private function applyUnit(array $record, string $connection): void
    {
        $type = UnitOfMeasurementType::on($connection)->where('code', $record['unit_type'])->firstOrFail();

        UnitOfMeasurement::on($connection)->firstOrCreate(
            ['name' => $record['name']],
            [...$record, 'unit_of_measurement_type_id' => $type->getKey()],
        );
    }
}
