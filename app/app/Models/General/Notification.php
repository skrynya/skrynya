<?php

namespace App\Models\General;

use App\Enums\Notifications\NotificationType;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;

/**
 * @property int $id
 * @property int $user_id
 * @property NotificationType $type
 * @property string $icon
 * @property string $title
 * @property string $body
 * @property array<string, mixed>|null $extra
 * @property bool $is_read
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Table('notifications')]
#[Fillable(['type', 'icon', 'title', 'body', 'extra'])]
class Notification extends Model
{
    use HasExtraData, HasShortflakeId;

    protected $attributes = ['extra' => '{}', 'is_read' => false];

    protected function casts(): array
    {
        return ['type' => NotificationType::class, 'is_read' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function unread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    public function markAsRead(): void
    {
        $this->forceFill(['is_read' => true])->save();
    }

    public function markAsUnread(): void
    {
        $this->forceFill(['is_read' => false])->save();
    }
}
