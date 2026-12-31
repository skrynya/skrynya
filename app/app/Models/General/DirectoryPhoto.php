<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property int|null $person_id
 * @property int|null $vehicle_id
 * @property string $revision
 * @property string|null $ciphertext
 * @property int|null $width
 * @property int|null $height
 * @property int|null $raster_bytes
 */
#[Table('directory_photos')]
#[Hidden(['ciphertext'])]
final class DirectoryPhoto extends Model
{
    public $timestamps = false;
}
