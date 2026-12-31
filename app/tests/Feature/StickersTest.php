<?php

use App\Models\Floor\Floor;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Location\Location;
use App\Models\Permission;
use App\Models\Room\Room;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use Inertia\Testing\AssertableInertia as Assert;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

function stickerOwner(): array
{
    $names = ['items.view', 'serial_numbers.view', 'containers.view', 'equipments.view', 'shelfs.view', 'locations.view', 'floors.view', 'rooms.view', 'print_templates.view', 'print_templates.create', 'print_templates.edit', 'print_templates.delete'];
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Printing']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

function labelTemplate(array $overrides = []): array
{
    return [...[
        'name' => 'Desk labels', 'description' => 'Label set', 'entity_types' => ['item', 'serial_number'], 'is_default' => true,
        'printer_type' => 'standard', 'sheet_template' => 'avery_3474', 'thermal_roll_size' => null, 'color_schema' => 'monochrome', 'barcode_type' => 'both',
        'options' => ['show_ean' => true, 'show_image' => false],
        'items_config' => [['id' => 'main', 'label' => 'Front', 'variant' => 'basic', 'size' => 'medium', 'copies' => 2, 'qr_count' => '24', 'barcode_type' => 'both'], ['id' => 'mini', 'variant' => 'qr_only', 'size' => 'small', 'copies' => 3, 'qr_count' => '40']],
    ], ...$overrides];
}

it('manages scoped print templates, default overlap and protected system templates without changing other organizations', function (): void {
    [$user,$org] = stickerOwner();
    $other = Organization::factory()->create();
    $foreign = PrintTemplate::forceCreate(['organization_id' => $other->id, 'name' => 'Foreign', 'is_default' => true]);
    $system = PrintTemplate::forceCreate(['organization_id' => $org->id, 'name' => 'Preset', 'is_system' => true, 'is_default' => true, 'entity_types' => ['item']]);
    $base = '/print-templates/'.$org->id;
    $this->actingAs($user)->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->component('print-templates/Index')->has('templates.data', 1)->where('canCreate', true));
    $this->post($base, labelTemplate())->assertSessionHasNoErrors()->assertRedirect($base);
    $template = PrintTemplate::where('name', 'Desk labels')->sole();
    expect($template->items_config)->toHaveCount(2)->and($template->printer_type)->toBe('standard')->and($system->fresh()->is_default)->toBeFalse()->and($foreign->fresh()->is_default)->toBeTrue();
    $this->patchJson($base.'/'.$system->id, labelTemplate())->assertForbidden();
    $this->deleteJson($base.'/'.$system->id)->assertForbidden();
    $this->patchJson($base.'/'.$foreign->id, labelTemplate())->assertNotFound();
    $this->postJson($base, labelTemplate(['printer_type' => 'thermal']))->assertUnprocessable()->assertJsonValidationErrors('thermal_roll_size');
    $this->postJson($base, labelTemplate(['sheet_template' => 'unknown']))->assertUnprocessable()->assertJsonValidationErrors('sheet_template');
    $this->patch($base.'/'.$template->id, labelTemplate(['name' => 'Roll', 'printer_type' => 'thermal', 'thermal_roll_size' => '58x40']))->assertSessionHasNoErrors();
    expect($template->fresh()->thermal_roll_size)->toBe('58x40');
    $this->post($base.'/'.$system->id.'/duplicate')->assertSessionHasNoErrors();
    expect(PrintTemplate::query()->forOrganization($org)->count())->toBe(3);
    $this->post($base.'/'.$system->id.'/default')->assertSessionHasNoErrors();
    expect($system->fresh()->is_default)->toBeTrue()->and($template->fresh()->is_default)->toBeFalse();
    $this->delete($base.'/'.$template->id)->assertSessionHasNoErrors();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'items.view')->pluck('id'));
    $this->get($base)->assertForbidden();
    $this->get('/stickers/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('types', ['item'])->where('templates', [])->where('canViewTemplates', false));
});

it('renders authorized entity QR codes, exact content and shelf links, without trusting arbitrary URLs or exposing hidden entities', function (): void {
    [$user,$org] = stickerOwner();
    $location = Location::forceCreate(['organization_id' => $org->id, 'name' => 'Warehouse', 'code' => 'MAIN', 'type' => 'internal', 'icon' => 'house']);
    $floor = Floor::forceCreate(['organization_id' => $org->id, 'location_id' => $location->id, 'floor_number' => 1]);
    $room = Room::forceCreate(['organization_id' => $org->id, 'floor_id' => $floor->id, 'friendly_name' => 'Office', 'url' => 'print-office', 'icon' => 'house']);
    $type = EquipmentType::forceCreate(['organization_id' => $org->id, 'code' => 'cabinet', 'name' => 'Cabinet', 'icon' => 'archive']);
    $equipment = Equipment::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Cabinet', 'code' => 'CAB', 'type' => 'cabinet', 'equipment_type_id' => $type->id, 'parent_type' => 'room', 'parent_id' => $room->id]);
    $section = $equipment->equipmentSections()->forceCreate(['organization_id' => $org->id, 'section' => 'left']);
    $shelf = $section->shelfs()->forceCreate(['organization_id' => $org->id, 'order_position' => 1]);
    $container = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'PRINT-BOX', 'parent_type' => 'shelf', 'parent_id' => $shelf->id]);
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Tool', 'total_quantity' => '5.5000']);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'SERIAL-123']);
    $container->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '1.2500', 'serial_number_id' => $serial->id]);
    $shelf->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '0.5']);
    $foreign = Organization::factory()->create();
    $foreignItem = Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Foreign tool', 'total_quantity' => 1]);
    $base = '/stickers/'.$org->id;
    $this->actingAs($user)->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->component('stickers/Index')->has('types', 8));
    $this->getJson($base.'/entities?type=item&search=Tool')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $item->id);
    $records = [['type' => 'container', 'id' => $container->id], ['type' => 'shelf', 'id' => $shelf->id], ['type' => 'serial_number', 'id' => $serial->id], ['type' => 'equipment', 'id' => $equipment->id], ['type' => 'room', 'id' => $room->id], ['type' => 'floor', 'id' => $floor->id], ['type' => 'location', 'id' => $location->id]];
    $response = $this->postJson($base.'/prepare', ['records' => $records])->assertOk()->assertJsonCount(7, 'data')
        ->assertJsonPath('data.0.entity.items.0.quantity', '1.2500')->assertJsonPath('data.0.entity.items.0.serial_number', 'SERIAL-123')
        ->assertJsonPath('data.1.entity.items.0.quantity', '0.5000')->assertJsonPath('data.1.entity.containers.0.id', $container->id)->assertJsonPath('data.1.entity.containers.0.items.0.quantity', '1.2500');
    $data = $response->json('data');
    $qr = $response->json('qr');
    expect($data[0]['url'])->toContain('/container/box/print-box')->and($data[1]['url'])->toContain('/shelves/'.$shelf->id)->and($qr[$data[0]['url']]['dataUri'])->toStartWith('data:image/png;base64,')->and($qr[$data[0]['url']]['svg'])->toStartWith('<svg');
    $this->get($data[2]['url'])->assertRedirect('/items/'.$org->id.'/'.$item->id.'?section=serials&serial='.$serial->id);
    $this->postJson($base.'/prepare', ['records' => [['type' => 'item', 'id' => $foreignItem->id]]])->assertNotFound();
    $this->postJson($base.'/prepare', ['records' => [['type' => 'item', 'id' => $item->id, 'url' => 'https://example.com']]])->assertUnprocessable();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['containers.view', 'items.view'])->pluck('id'));
    $this->postJson($base.'/prepare', ['records' => [['type' => 'serial_number', 'id' => $serial->id]]])->assertForbidden();
    $this->postJson($base.'/prepare', ['records' => [['type' => 'container', 'id' => $container->id]]])->assertOk()->assertJsonPath('data.0.entity.items.0.serial_number', null);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'containers.view')->pluck('id'));
    $this->postJson($base.'/prepare', ['records' => [['type' => 'container', 'id' => $container->id]]])->assertOk()->assertJsonMissingPath('data.0.entity.items')->assertJsonMissingPath('data.0.entity.items_count');
});

it('embeds the current organization QR logo only when requested', function (): void {
    [$user,$org] = stickerOwner();
    // Use the same normalized PNG path as the organization logo editor.
    $image = imagecreatetruecolor(24, 24);
    imagefill($image, 0, 0, imagecolorallocate($image, 0, 90, 170));
    ob_start();
    imagepng($image);
    $logo = 'data:image/png;base64,'.base64_encode(ob_get_clean());
    $org->setExtraKey('qr_logo', $logo)->save();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Logo item', 'total_quantity' => 1]);
    $url = '/stickers/'.$org->id.'/prepare';
    $this->actingAs($user);
    $payload = ['records' => [['type' => 'item', 'id' => $item->id]]];
    $with = $this->postJson($url, [...$payload, 'include_logo' => true])->assertOk();
    $without = $this->postJson($url, [...$payload, 'include_logo' => false])->assertOk();
    $key = $with->json('data.0.url');
    expect($with->json('qr')[$key]['svg'])->toContain('<image')->and($without->json('qr')[$key]['svg'])->not->toContain('<image');
});

it('persists independent global organization and template print palettes, validates colors and enforces scope', function (): void {
    [$user, $org] = stickerOwner();
    $other = app(OrganizationWriter::class)->create($user, ['name' => 'Another organization']);
    $other->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['items.view', 'print_templates.view'])->pluck('id'));
    $global = route('system-settings.print-palette.update');
    $organization = route('organizations.print-palette.update', $org);
    $this->actingAs($user)->patchJson($global, ['accent_colors' => ['item' => '#AABBCC']])->assertForbidden();
    $this->patchJson($organization, ['accent_colors' => ['item' => '#112233']])->assertForbidden();
    foreach (['settings.view', 'settings.edit', 'organizations.view', 'organizations.edit'] as $name) {
        $user->globalPermissions()->attach(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
    }
    $this->patchJson($global, ['accent_colors' => ['bogus' => '#123456']])->assertUnprocessable()->assertJsonValidationErrors('accent_colors');
    $this->patchJson($global, ['accent_colors' => ['item' => 'red;display:none']])->assertUnprocessable()->assertJsonValidationErrors('accent_colors.item');
    $this->patch($global, ['accent_colors' => ['item' => '#AABBCC', 'container' => '#123456']])->assertRedirect(route('system-settings.index'));
    $this->get('/system-settings')->assertOk()->assertInertia(fn (Assert $page) => $page->where('printPalette.overrides.item', '#aabbcc')->where('canEditPrintPalette', true));
    $this->patch($organization, ['accent_colors' => ['item' => '#112233', 'container' => null]])->assertRedirect(route('organizations.show', $org));
    $this->get(route('organizations.show', $org))->assertOk()->assertInertia(fn (Assert $page) => $page->where('printPalette.overrides.item', '#112233')->where('printPalette.fallback.item', '#aabbcc'));
    $this->get('/stickers/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('palette.item', '#112233')->where('palette.container', '#123456'));
    $this->get('/stickers/'.$other->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('palette.item', '#aabbcc')->where('palette.container', '#123456'));
    $base = '/print-templates/'.$org->id;
    $input = labelTemplate(['color_schema' => 'type_colored', 'options' => ['show_image' => true, 'accent_colors' => ['item' => '#456DEF', 'container' => null]]]);
    $this->post($base, $input)->assertSessionHasNoErrors();
    $template = PrintTemplate::where('name', 'Desk labels')->sole();
    expect($template->options['accent_colors'])->toBe(['item' => '#456def']);
    $this->get($base)->assertOk()->assertInertia(fn (Assert $page) => $page->where('palette.item', '#112233')->where('templates.data.0.options.accent_colors.item', '#456def'));
    $this->get('/stickers/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('templates.0.options.accent_colors.item', '#456def'));
    $this->patchJson($base.'/'.$template->id, labelTemplate(['options' => ['accent_colors' => ['item' => 'url(https://example.test)']]]))->assertUnprocessable()->assertJsonValidationErrors('options.accent_colors.item');
    $this->patch($organization, ['accent_colors' => ['item' => null]])->assertRedirect();
    $this->get('/stickers/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('palette.item', '#aabbcc')->where('templates.0.options.accent_colors.item', '#456def'));
    $this->patch($global, ['accent_colors' => []])->assertRedirect();
    $this->get('/stickers/'.$other->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('palette.item', '#059669'));
});

it('allows palette-only changes to system templates without modifying protected recipe or crossing organizations', function (): void {
    [$user, $org] = stickerOwner();
    $system = PrintTemplate::forceCreate(['organization_id' => $org->id, 'name' => 'System preset', 'is_system' => true, 'is_default' => true, 'entity_types' => ['container']]);
    $system->setExtraKey('options', ['show_ean' => false, 'show_image' => true])->setExtraKey('items_config', [['id' => 'part', 'variant' => 'full', 'size' => 'large', 'copies' => 3]])->save();
    $foreignOrg = Organization::factory()->create();
    $foreign = PrintTemplate::forceCreate(['organization_id' => $foreignOrg->id, 'name' => 'Foreign preset', 'is_system' => true]);
    $base = '/print-templates/'.$org->id;
    $url = $base.'/'.$system->id.'/palette';
    $this->actingAs($user)->patchJson($url, ['accent_colors' => ['item' => 'red;visibility:hidden']])->assertUnprocessable()->assertJsonValidationErrors('accent_colors.item');
    $this->patchJson($base.'/'.$foreign->id.'/palette', ['accent_colors' => ['container' => '#123456']])->assertNotFound();
    $this->patch($url, ['accent_colors' => ['container' => '#AA1133', 'item' => null], 'name' => 'Modified', 'is_system' => false, 'items_config' => []])->assertRedirect($base);
    $system->refresh();
    expect($system->name)->toBe('System preset')->and($system->is_system)->toBeTrue()->and($system->is_default)->toBeTrue()->and($system->items_config[0]['copies'])->toBe(3)->and($system->options)->toMatchArray(['show_ean' => false, 'show_image' => true, 'accent_colors' => ['container' => '#aa1133']]);
    $this->get('/stickers/'.$org->id)->assertOk()->assertInertia(fn (Assert $page) => $page->where('templates.0.options.accent_colors.container', '#aa1133'));
    $this->patchJson($base.'/'.$system->id, labelTemplate())->assertForbidden();
    $this->deleteJson($base.'/'.$system->id)->assertForbidden();
    $this->patch($url, ['accent_colors' => []])->assertRedirect();
    expect($system->fresh()->options['accent_colors'])->toBe([]);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', ['print_templates.view'])->pluck('id'));
    $this->patchJson($url, ['accent_colors' => ['container' => '#123456']])->assertForbidden();
});
