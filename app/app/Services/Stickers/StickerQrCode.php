<?php

namespace App\Services\Stickers;

use App\Services\Organizations\OrganizationPresentation;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Skrynya\Laravel\Organizations\Models\Organization;

final class StickerQrCode
{
    /** @return array<array-key,mixed> */
    public function render(Organization $org, string $url, int $size = 500, bool $includeLogo = true): array
    {
        $logo = $includeLogo ? OrganizationPresentation::qrLogo($org) : null;
        $builder = new Builder(data: $url, errorCorrectionLevel: ErrorCorrectionLevel::High, size: $size, margin: (int) ceil($size * 0.10), logoPath: $logo ?? '', logoResizeToWidth: (int) floor($size * 0.20), logoPunchoutBackground: true);
        $png = $builder->build(writer: new PngWriter);
        $svg = $builder->build(writer: new SvgWriter, writerOptions: [SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true]);

        return ['svg' => $svg->getString(), 'dataUri' => $png->getDataUri()];
    }
}
