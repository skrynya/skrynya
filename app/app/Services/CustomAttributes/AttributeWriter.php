<?php

namespace App\Services\CustomAttributes;

use App\Authorization\PermissionSet;
use App\Models\Items\CustomAttribute;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class AttributeWriter
{
    public function __construct(private AttributeFields $fields, private AttributeOptions $options) {}

    /** @param array<string,mixed> $input */
    public function save(Organization $org, PermissionSet $permissions, array $input, ?int $id = null): CustomAttribute
    {
        try {
            return DB::transaction(function () use ($org, $permissions, $input, $id): CustomAttribute {
                $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
                $attribute = $id === null ? (new CustomAttribute)->organization()->associate($org)
                    : CustomAttribute::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                $data = $this->fields->validate($org, $attribute, $this->fields->writeInput($attribute, $input));
                $attribute->fill(Arr::only($data, $attribute->definitionFields()));
                if ($attribute->exists && $attribute->isVariantAxis() && ($attribute->isDirty(['is_active', 'type', 'code']) || $this->changedAxisScope($attribute, $data))) {
                    throw ValidationException::withMessages(['code' => __('custom_attribute.in_use')]);
                }

                if ($attribute->exists && ($attribute->isDirty(['code', 'type'])
                    || (isset($data['options']) && array_diff($attribute->options ?? [], array_column($data['options'], 'value')) !== []))
                    && $attribute->isInUse()) {
                    throw ValidationException::withMessages(['code' => __('custom_attribute.in_use')]);
                }

                $attribute->configureNumbers($data);
                if (! $attribute->type->hasOptions() || array_key_exists('options', $data)) {
                    $this->options->replace($attribute, $attribute->type->hasOptions() ? $data['options'] : []);
                }
                $attribute->mergeTranslations($data['translations'] ?? []);
                $associations = AttributeScopes::prepare($attribute, $org, $permissions, $data);
                $attribute->save();
                AttributeScopes::sync($attribute, $associations);

                return $attribute;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('validation.unique', ['attribute' => __('custom_attribute.fields.code')])]);
        }
    }

    /** @param array<string,mixed> $data */
    private function changedAxisScope(CustomAttribute $attribute, array $data): bool
    {
        foreach (AttributeScopes::RELATIONS as $field => [, $relation]) {
            if (array_key_exists($field, $data) && collect((array) $data[$field])->map(fn ($id) => (int) $id)->sort()->values()->all() !== $attribute->{$relation}()->pluck($attribute->{$relation}()->getRelated()->getQualifiedKeyName())->sort()->values()->all()) {
                return true;
            }
        }

        return false;
    }

    public function delete(Organization $org, int $id): void
    {
        DB::transaction(function () use ($org, $id): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $attribute = CustomAttribute::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            if ($attribute->isInUse()) {
                throw ValidationException::withMessages(['attribute' => __('custom_attribute.in_use')]);
            }
            $attribute->delete();
        });
    }
}
