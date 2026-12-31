<?php

use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\Container;
use App\Models\User;
use App\Services\Organizations\OrganizationWriter;
use App\Services\Stickers\PrintTemplateWriter;
use App\Services\Stickers\StickerPdfRenderer;
use Illuminate\Support\Facades\Storage;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Tests\Support\ApiContractShape;

function apiStickerOwner(): array
{
    $names = ['items.view', 'serial_numbers.view', 'containers.view', 'print_templates.view'];
    foreach ($names as $name) {
        OrganizationPermission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
    $user = User::factory()->create();
    $org = app(OrganizationWriter::class)->create($user, ['name' => 'Sticker API']);
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::whereIn('name', $names)->pluck('id'));

    return [$user, $org];
}

function apiStickerTemplate(Organization $org): PrintTemplate
{
    return app(PrintTemplateWriter::class)->save($org, [
        'name' => 'Mobile QR', 'description' => 'Labels', 'entity_types' => ['item'], 'is_default' => true,
        'printer_type' => 'thermal', 'sheet_template' => 'standard_cut', 'thermal_roll_size' => '58x40',
        'color_schema' => 'type_colored', 'barcode_type' => 'qr',
        'options' => ['show_image' => false, 'accent_colors' => ['item' => '#123456']],
        'items_config' => [['id' => 'main', 'variant' => 'basic', 'size' => 'thermal', 'copies' => 1]],
    ]);
}

it('exposes scoped print context and templates with documented pagination and protects access', function (): void {
    [$user, $org] = apiStickerOwner();
    $foreign = Organization::factory()->create();
    $other = apiStickerTemplate($foreign);
    $template = apiStickerTemplate($org);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id;
    $this->getJson($base.'/stickers')->assertUnauthorized();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $context = $this->getJson($base.'/stickers')->assertOk()->assertJsonPath('data.types', ['item', 'serial_number', 'container'])->assertJsonPath('capabilities.canViewTemplates', true);
    ApiContractShape::assert($context, '/organizations/{organization}/stickers');
    $page = $this->getJson($base.'/print-templates?per_page=1&search=Mobile')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.id', $template->id);
    ApiContractShape::assert($page, '/organizations/{organization}/print-templates');
    $detail = $this->getJson($base.'/print-templates/'.$template->id)->assertOk()->assertJsonPath('data.options.accent_colors.item', '#123456');
    ApiContractShape::assert($detail, '/organizations/{organization}/print-templates/{template}');
    $this->getJson($base.'/print-templates/'.$other->id)->assertNotFound();
    $this->getJson($base.'/stickers?organization_id='.$foreign->id)->assertConflict();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'items.view')->pluck('id'));
    $this->getJson($base.'/print-templates')->assertForbidden();
    $this->getJson($base.'/stickers')->assertOk()->assertJsonPath('capabilities.canViewTemplates', false);
});

it('prepares QR codes using canonical web URLs and returns only authorized content and API media references', function (): void {
    [$user, $org] = apiStickerOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Mobile tool', 'total_quantity' => '3.5000']);
    $serial = SerialNumber::forceCreate(['organization_id' => $org->id, 'item_id' => $item->id, 'serial_number' => 'SN-001']);
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Mobile box', 'code' => 'MOBILE-BOX']);
    $box->items()->attach($item->id, ['organization_id' => $org->id, 'quantity' => '1.5000', 'serial_number_id' => $serial->id]);
    $foreign = Organization::factory()->create();
    $foreignItem = Item::forceCreate(['organization_id' => $foreign->id, 'name' => 'Mobile tool', 'total_quantity' => 1]);
    Storage::fake('local');
    $path = 'inventory/items/'.$org->id.'/'.$item->id.'/'.str_repeat('a', 8).'-aaaa-aaaa-aaaa-'.str_repeat('a', 12).'.webp';
    Storage::disk('local')->put($path, 'fixture');
    $item->forceFill(['image' => $path])->save();
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/stickers';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->getJson($base.'/entities?type=item&search=Mobile')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $item->id)->assertJsonMissingPath('data.0.entity');
    ApiContractShape::assert($response, '/organizations/{organization}/stickers/entities');
    expect($response->json('data.0.image'))->toStartWith('/api/v1/organizations/'.$org->id.'/items/'.$item->id.'/images/image');
    expect($response->json('data.0.url'))->toStartWith(rtrim(config('app.url'), '/').'/items/');
    $records = [['type' => 'item', 'id' => $item->id], ['type' => 'container', 'id' => $box->id]];
    $prepared = $this->postJson($base.'/prepare', ['records' => $records, 'include_logo' => false])->assertOk()
        ->assertJsonPath('data.1.entity.items.0.quantity', '1.5000')
        ->assertJsonPath('data.1.entity.items.0.serial_number', 'SN-001');
    ApiContractShape::assert($prepared, '/organizations/{organization}/stickers/prepare', 'post');
    expect($prepared->json('data.0.qr_svg'))->toStartWith('<svg');
    $this->postJson($base.'/prepare', ['records' => [['type' => 'item', 'id' => $foreignItem->id]]])->assertNotFound();
    $this->postJson($base.'/prepare', ['records' => [['type' => 'item', 'id' => $item->id, 'url' => 'https://example.test']]])->assertUnprocessable();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'containers.view')->pluck('id'));
    $this->postJson($base.'/prepare', ['records' => [['type' => 'item', 'id' => $item->id]]])->assertForbidden();
    $this->postJson($base.'/prepare', ['records' => [['type' => 'container', 'id' => $box->id]]])->assertOk()->assertJsonMissingPath('data.0.entity.items');
});

it('validates PDF requests and passes only authorized server-derived data and template options to the renderer', function (): void {
    [$user, $org] = apiStickerOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Mobile PDF', 'total_quantity' => 1]);
    $box = Container::forceCreate(['organization_id' => $org->id, 'friendly_name' => 'Box', 'code' => 'MOBILE-PDF-BOX']);
    $template = apiStickerTemplate($org);
    $foreign = Organization::factory()->create();
    $other = apiStickerTemplate($foreign);
    $base = 'http://api.skrynya.test/api/v1/organizations/'.$org->id.'/stickers/pdf';
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $payload = ['records' => [['type' => 'item', 'id' => $item->id, 'copies' => 2]], 'template_id' => $template->id, 'settings' => ['show_image' => false, 'custom_footer_note' => 'Note', 'skipped_slots' => [1, 3]]];
    $this->mock(StickerPdfRenderer::class, function ($mock) use ($org, $item, $template): void {
        $mock->shouldReceive('render')->once()->withArgs(function (array $job) use ($org, $item, $template): bool {
            expect($job['items'][0]['id'])->toBe($item->id)
                ->and($job['items'][0]['copies'])->toBe(2)
                ->and($job['items'][0]['url'])->toContain('/items/'.$org->id.'/')
                ->and($job['template']['id'])->toBe($template->id)
                ->and($job['settings']->show_image)->toBeFalse()
                ->and($job['qr'][$job['items'][0]['url']]['svg'])->toStartWith('<svg');

            return true;
        })->andReturn('%PDF-1.4 fixture');
    });
    $pdf = $this->postJson($base, $payload)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'attachment; filename="stickers.pdf"');
    expect($pdf->getContent())->toStartWith('%PDF-');
    $this->postJson($base, [...$payload, 'template_id' => $other->id])->assertNotFound();
    $this->postJson($base, [...$payload, 'records' => [['type' => 'container', 'id' => $box->id]]])->assertUnprocessable();
    $this->postJson($base, [...$payload, 'records' => array_fill(0, 7, ['type' => 'item', 'id' => $item->id, 'copies' => 99])])->assertUnprocessable();
    $this->postJson($base, [...$payload, 'settings' => ['accent_colors' => ['item' => 'url(https://example.test)']]])->assertUnprocessable();
    $this->postJson($base, [...$payload, 'settings' => ['html' => '<script/>']])->assertTooManyRequests();
    $this->travel(61)->seconds();
    $this->postJson($base, [...$payload, 'settings' => ['html' => '<script/>']])->assertUnprocessable();
    $org->roles()->firstOrFail()->permissions()->sync(OrganizationPermission::where('name', 'items.view')->pluck('id'));
    $this->postJson($base, $payload)->assertForbidden();
});

it('renders a real two-page thermal PDF through the same server-side sticker engine', function (): void {
    if (! is_executable((string) config('stickers.chromium_binary')) || ! is_executable((string) config('stickers.node_binary')) || ! is_file(base_path('bootstrap/sticker-renderer/render.mjs'))) {
        $this->markTestSkipped('Build the sticker renderer and install Chromium for real PDF verification.');
    }
    [$user, $org] = apiStickerOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Тестовий предмет', 'total_quantity' => 1]);
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->postJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/stickers/pdf', [
        'records' => [['type' => 'item', 'id' => $item->id, 'copies' => 2]],
        'settings' => ['printer_type' => 'thermal', 'thermal_roll_size' => '58x40', 'show_image' => false],
    ])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $pdf = $response->getContent();
    expect($pdf)->toStartWith('%PDF-');
    expect(preg_match_all('~/Type\s*/Page\b~', $pdf))->toBe(2);
    expect(preg_match('~/MediaBox\s*\[0\s+0\s+([\d.]+)\s+([\d.]+)\]~', $pdf, $m))->toBe(1);
    expect(abs((float) $m[1] - 58 * 72 / 25.4))->toBeLessThan(1.0)
        ->and(abs((float) $m[2] - 40 * 72 / 25.4))->toBeLessThan(1.0);
});

it('renders a real A4 precut PDF with locally embedded authorized photos and no extra pages', function (): void {
    if (! is_executable((string) config('stickers.chromium_binary')) || ! is_executable((string) config('stickers.node_binary')) || ! is_file(base_path('bootstrap/sticker-renderer/render.mjs'))) {
        $this->markTestSkipped('Build the sticker renderer and install Chromium for real PDF verification.');
    }
    [$user, $org] = apiStickerOwner();
    $item = Item::forceCreate(['organization_id' => $org->id, 'name' => 'Фото предмета', 'total_quantity' => 1]);
    Storage::fake('local');
    $image = imagecreatetruecolor(16, 16);
    imagefill($image, 0, 0, imagecolorallocate($image, 40, 80, 150));
    ob_start();
    imagewebp($image);
    $bytes = ob_get_clean();
    $path = 'inventory/items/'.$org->id.'/'.$item->id.'/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.webp';
    Storage::disk('local')->put($path, $bytes);
    $item->forceFill(['image' => $path])->save();
    $this->withToken($user->createToken('mobile', ['mobile'], now()->addHour())->plainTextToken);
    $response = $this->postJson('http://api.skrynya.test/api/v1/organizations/'.$org->id.'/stickers/pdf', [
        'records' => [['type' => 'item', 'id' => $item->id, 'copies' => 2]],
        'settings' => ['sheet_template' => 'avery_l7163', 'show_image' => true, 'start_offset' => 2],
        'include_logo' => false,
    ])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $pdf = $response->getContent();
    expect($pdf)->toStartWith('%PDF-')
        ->and(preg_match_all('~/Type\s*/Page\b~', $pdf))->toBe(1)
        ->and(preg_match('~/Subtype\s*/Image\b~', $pdf))->toBe(1)
        ->and(preg_match('~/MediaBox\s*\[0\s+0\s+([\d.]+)\s+([\d.]+)\]~', $pdf, $m))->toBe(1);
    expect(abs((float) $m[1] - 210 * 72 / 25.4))->toBeLessThan(1.0)
        ->and(abs((float) $m[2] - 297 * 72 / 25.4))->toBeLessThan(1.0);
});
