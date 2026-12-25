import { computed, ref, shallowRef, watch, watchPostEffect } from 'vue';
import type { Ref } from 'vue';
import {
    clampSelection,
    cropRect,
    drawCrop,
    initialCrop,
    outputSize,
    panCrop,
} from './imageCrop';
import type { CropSelection } from './imageCrop';

const PREVIEW_SIZE = 640;
const KEYBOARD_STEP = 0.025;
const FAST_KEYBOARD_STEP = 0.1;

type Options = {
    source: Readonly<Ref<ImageBitmap>>;
    aspectRatio: Readonly<Ref<number>>;
    initial: Readonly<Ref<CropSelection | undefined>>;
};
type Drag = {
    pointer: number;
    x: number;
    y: number;
    width: number;
    height: number;
    initial: CropSelection;
};

export function useImageCrop({ source, aspectRatio, initial }: Options) {
    const normalize = (value: CropSelection) =>
        clampSelection(source.value, aspectRatio.value, value);
    const selection = ref(normalize(initial.value ?? initialCrop()));
    const canvas = shallowRef<HTMLCanvasElement>();
    const imagePreview = computed(() =>
        outputSize(aspectRatio.value, PREVIEW_SIZE),
    );
    const rect = computed(() =>
        cropRect(source.value, aspectRatio.value, selection.value),
    );
    let drag: Drag | null = null;

    watch([source, aspectRatio, initial], () => {
        drag = null;
        selection.value = normalize(initial.value ?? initialCrop());
    });

    // Render after the canvas attributes have been patched, at most once per frame.
    watchPostEffect((onCleanup) => {
        const target = canvas.value;
        if (!target) return;
        const image = source.value;
        const area = rect.value;
        const size = imagePreview.value;
        const frame = requestAnimationFrame(() =>
            drawCrop(target, image, area, size),
        );
        onCleanup(() => cancelAnimationFrame(frame));
    });

    function setZoom(zoom: number) {
        if (Number.isFinite(zoom))
            selection.value = normalize({ ...selection.value, zoom });
    }

    function reset() {
        drag = null;
        selection.value = normalize(initialCrop());
    }

    function startDrag(event: PointerEvent) {
        if (!event.isPrimary || event.button !== 0 || drag) return;
        const target = event.currentTarget as HTMLCanvasElement;
        const { width, height } = target.getBoundingClientRect();
        if (!width || !height) return;
        target.setPointerCapture(event.pointerId);
        drag = {
            pointer: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            width,
            height,
            initial: { ...selection.value },
        };
    }

    function moveDrag(event: PointerEvent) {
        if (!drag || drag.pointer !== event.pointerId) return;
        selection.value = panCrop(
            source.value,
            aspectRatio.value,
            drag.initial,
            (event.clientX - drag.x) / drag.width,
            (event.clientY - drag.y) / drag.height,
        );
    }

    function stopDrag(event: PointerEvent) {
        if (drag?.pointer === event.pointerId) drag = null;
    }

    function keyboard(event: KeyboardEvent) {
        const step = event.shiftKey ? FAST_KEYBOARD_STEP : KEYBOARD_STEP;
        let dx = 0;
        let dy = 0;
        switch (event.key) {
            case 'ArrowLeft':
                dx = step;
                break;
            case 'ArrowRight':
                dx = -step;
                break;
            case 'ArrowUp':
                dy = step;
                break;
            case 'ArrowDown':
                dy = -step;
                break;
            default:
                return;
        }
        event.preventDefault();
        selection.value = panCrop(
            source.value,
            aspectRatio.value,
            selection.value,
            dx,
            dy,
        );
    }

    return {
        selection,
        canvas,
        imagePreview,
        setZoom,
        reset,
        startDrag,
        moveDrag,
        stopDrag,
        keyboard,
    };
}
