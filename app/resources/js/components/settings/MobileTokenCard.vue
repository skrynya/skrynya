<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { __, getCurrentLocale } from '@/composables/useTranslation';
import type { MobileToken } from '@/types/mobile-tokens';

defineProps<{ token: MobileToken }>();
defineEmits<{ revoke: [] }>();

function formatDate(value: string | null, fallback: string) {
    return value
        ? new Intl.DateTimeFormat(getCurrentLocale(), {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(value))
        : __(fallback);
}
</script>

<template>
    <article class="rounded-xl border border-border bg-card p-4 shadow-xs">
        <div class="flex min-w-0 items-center gap-3">
            <span
                class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-tint/15 text-brand"
            >
                <DynamicIcon name="smartphone" class="size-5" />
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="font-semibold break-words text-card-foreground">
                    {{ token.name }}
                </h3>
                <Badge
                    :variant="token.expired ? 'secondary' : 'outline'"
                    :class="
                        token.expired
                            ? ''
                            : 'border-emerald-600/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                    "
                >
                    {{
                        __(
                            'mobile_tokens.' +
                                (token.expired ? 'expired' : 'active'),
                        )
                    }}
                </Badge>
            </div>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="shrink-0 gap-2 text-destructive hover:text-destructive"
                :aria-label="__('mobile_tokens.revoke') + ': ' + token.name"
                :title="__('mobile_tokens.revoke')"
                @click="$emit('revoke')"
            >
                <DynamicIcon name="log-out" class="size-4" />
                <span class="hidden sm:inline">{{
                    __('mobile_tokens.revoke')
                }}</span>
            </Button>
        </div>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div v-if="token.created_at">
                <dt class="text-xs text-muted-foreground">
                    {{ __('mobile_tokens.created_at') }}
                </dt>
                <dd class="break-words text-card-foreground">
                    {{ formatDate(token.created_at, 'mobile_tokens.never') }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">
                    {{ __('mobile_tokens.last_used_at') }}
                </dt>
                <dd class="break-words text-card-foreground">
                    {{ formatDate(token.last_used_at, 'mobile_tokens.never') }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted-foreground">
                    {{ __('mobile_tokens.expires_at') }}
                </dt>
                <dd class="break-words text-card-foreground">
                    {{
                        formatDate(
                            token.expires_at,
                            'mobile_tokens.no_expiration',
                        )
                    }}
                </dd>
            </div>
        </dl>
    </article>
</template>
