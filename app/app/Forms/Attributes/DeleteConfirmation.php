<?php

namespace App\Forms\Attributes;

use Attribute;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;

/**
 * Presentation metadata only. Authorization and deletion rules belong to the
 * corresponding server-side action, never to this attribute.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DeleteConfirmation
{
    /** @param list<string> $noticeKeys */
    public function __construct(
        public string $titleKey,
        public string $descriptionKey,
        public array $noticeKeys = [],
        public string $icon = 'trash-2',
        public string $confirmLabelKey = 'access.delete',
        public string $cancelLabelKey = 'access.cancel',
        public ?string $passwordLabelKey = null,
    ) {}

    /** @param class-string<Model> $model */
    public static function forModel(string $model): ?self
    {
        $attribute = (new ReflectionClass($model))->getAttributes(self::class)[0] ?? null;

        return $attribute?->newInstance();
    }

    /** @return array{titleKey: string, descriptionKey: string, noticeKeys: list<string>, icon: string, confirmLabelKey: string, cancelLabelKey: string, passwordLabelKey: string|null} */
    public function toArray(): array
    {
        return [
            'titleKey' => $this->titleKey,
            'descriptionKey' => $this->descriptionKey,
            'noticeKeys' => $this->noticeKeys,
            'icon' => $this->icon,
            'confirmLabelKey' => $this->confirmLabelKey,
            'cancelLabelKey' => $this->cancelLabelKey,
            'passwordLabelKey' => $this->passwordLabelKey,
        ];
    }
}
