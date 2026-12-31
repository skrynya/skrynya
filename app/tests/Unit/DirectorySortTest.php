<?php

use App\Enums\Directories\DirectorySort;

it('defines sort directions consistently for every enum case', function () {
    $descending = ['name-desc', 'newest', 'number-desc', 'code-desc', 'quantity-desc', 'floors-count', 'rooms-count', 'equipments-count', 'containers-count', 'items-count'];

    foreach (DirectorySort::cases() as $sort) {
        expect($sort->direction())->toBe(in_array($sort->value, $descending, true) ? 'desc' : 'asc')
            ->and($sort->isDate())->toBe(in_array($sort->value, ['newest', 'oldest'], true));
    }
});

it('maps only explicit count sorts to relations', function () {
    expect(DirectorySort::FloorsCount->countRelation())->toBe('floors')
        ->and(DirectorySort::RoomsCount->countRelation())->toBe('rooms')
        ->and(DirectorySort::EquipmentsCount->countRelation())->toBe('equipments')
        ->and(DirectorySort::ContainersCount->countRelation())->toBe('containers')
        ->and(DirectorySort::ItemsCount->countRelation())->toBe('items')
        ->and(DirectorySort::QuantityAsc->countRelation())->toBeNull()
        ->and(DirectorySort::NameAsc->countRelation())->toBeNull();
});
