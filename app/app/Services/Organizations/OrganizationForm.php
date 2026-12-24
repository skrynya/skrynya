<?php

namespace App\Services\Organizations;

use App\Http\Requests\Organizations\OrganizationFields;
use Skrynya\Laravel\FormSchema\Enums\FormMode;
use Skrynya\Laravel\FormSchema\FormSchemaBuilder;

final readonly class OrganizationForm
{
    public function __construct(private FormSchemaBuilder $builder) {}

    public function schema(FormMode $mode): array
    {
        return $this->builder->build(
            OrganizationFields::class,
            $mode,
            allowedFields: array_keys(OrganizationFields::rules()),
        )->toArray();
    }
}
