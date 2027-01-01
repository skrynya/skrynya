<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Models\Floor\Floor;
use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\General\Person;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Models\Items\ItemCollection;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Services\Catalog\CatalogFields;
use App\Services\Collections\CollectionFields;
use App\Services\Containers\ContainerFields;
use App\Services\CustomAttributes\AttributeFields;
use App\Services\Floors\FloorTranslations;
use App\Services\Items\ItemFields;
use App\Services\Locations\LocationFields;
use App\Services\Persons\PersonFields;
use App\Services\Rooms\RoomFields;
use App\Services\SystemSettings\ReferenceFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final class TranslationsResolver implements FieldResolver
{
    public function resolve(Model $model, Request $request, ResourceField $field): object
    {
        return (object) match (true) {
            $model instanceof Floor => app(FloorTranslations::class)->values($model),
            $model instanceof Person => app(PersonFields::class)->translationValues($model),
            $model instanceof Brand, $model instanceof Category, $model instanceof Tag, $model instanceof ItemType, $model instanceof ContainerType, $model instanceof EquipmentType => app(CatalogFields::class)->translationValues($model),
            $model instanceof CustomAttribute => app(AttributeFields::class)->translationValues($model),
            $model instanceof Item => app(ItemFields::class)->translationValues($model),
            $model instanceof ItemCollection => app(CollectionFields::class)->translations($model),
            $model instanceof Location => app(LocationFields::class)->translationValues($model),
            $model instanceof Room => app(RoomFields::class)->translationValues($model),
            $model instanceof Container => app(ContainerFields::class)->translationValues($model),
            $model instanceof Country => app(ReferenceFields::class)->translationValues(SystemSettingsSection::Countries, $model),
            $model instanceof Currency => app(ReferenceFields::class)->translationValues(SystemSettingsSection::Currencies, $model),
            $model instanceof UnitOfMeasurement => app(ReferenceFields::class)->translationValues(SystemSettingsSection::Units, $model),
            $model instanceof UnitOfMeasurementType => app(ReferenceFields::class)->translationValues(SystemSettingsSection::UnitTypes, $model),
            default => throw new LogicException('No resource translation projection for this model.'),
        };
    }
}
