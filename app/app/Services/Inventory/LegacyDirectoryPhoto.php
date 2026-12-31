<?php

namespace App\Services\Inventory;

use App\Models\General\DirectoryPhoto;
use App\Models\General\Person;
use App\Models\Storage\Vehicle;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Restore-era private photos remain encrypted and are served only through the entity's authorized media route. */
final class LegacyDirectoryPhoto
{
    public static function revision(Model $entity): ?string
    {
        if (! $entity instanceof Person && ! $entity instanceof Vehicle) {
            return null;
        }

        /** @var DirectoryPhoto|null $photo */
        $photo = $entity->relationLoaded('directoryPhoto')
            ? $entity->getRelation('directoryPhoto')
            : $entity->directoryPhoto()->first();

        return $photo !== null && $photo->organization_id === $entity->organization_id ? $photo->revision : null;
    }

    public static function response(Model $entity): StreamedResponse
    {
        abort_unless($entity instanceof Person || $entity instanceof Vehicle, 404);
        $photo = self::query($entity)->whereNotNull('ciphertext')->first();
        abort_unless($photo !== null && $photo->ciphertext !== null, 404);
        $kind = $entity instanceof Person ? 'person' : 'vehicle';
        $prefix = "skrynya-directory-photo-v1\0".$kind."\0".$entity->getKey()."\0";
        try {
            $payload = Crypt::decryptString($photo->ciphertext);
        } catch (DecryptException) {
            abort(404);
        }
        abort_unless(str_starts_with($payload, $prefix), 404);
        $jpeg = substr($payload, strlen($prefix));
        abort_unless(strlen($jpeg) === $photo->raster_bytes && strlen($jpeg) <= 262144, 404);
        $info = @getimagesizefromstring($jpeg);
        abort_unless($info !== false && $info[2] === IMAGETYPE_JPEG && $info[0] === $photo->width && $info[1] === $photo->height, 404);

        return response()->stream(static function () use ($jpeg): void {
            echo $jpeg;
        }, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Called only during an explicit image replacement/clear inside the entity write transaction. */
    public static function clear(Model $entity): void
    {
        if (! $entity instanceof Person && ! $entity instanceof Vehicle) {
            return;
        }
        self::query($entity)->whereNotNull('ciphertext')->update([
            'ciphertext' => null, 'width' => null, 'height' => null, 'raster_bytes' => null,
            'revision' => (string) Str::uuid(),
        ]);
        $entity->unsetRelation('directoryPhoto');
    }

    /** @return Builder<DirectoryPhoto> */
    private static function query(Person|Vehicle $entity): Builder
    {
        return DirectoryPhoto::query()->where('organization_id', $entity->organization_id)
            ->where($entity instanceof Person ? 'person_id' : 'vehicle_id', $entity->getKey());
    }
}
