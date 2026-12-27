<?php

use App\Services\Items\Search\SearchKeyboardLayout;

it('preserves the source and corrects English and Ukrainian keyboard layouts', function (): void {
    expect(SearchKeyboardLayout::variants('фззду'))->toBe(['фззду', 'apple'])
        ->and(SearchKeyboardLayout::variants('APPLE'))->toBe(['APPLE', 'фззду'])
        ->and(SearchKeyboardLayout::variants('vslm'))->toBe(['vslm', 'мідь'])
        ->and(SearchKeyboardLayout::variants('z,kerj'))->toBe(['z,kerj', 'яблуко'])
        ->and(SearchKeyboardLayout::variants('apple мідь'))->toBe(['apple мідь'])
        ->and(SearchKeyboardLayout::variants('100%'))->toBe(['100%'])
        ->and(SearchKeyboardLayout::variants('123456'))->toBe(['123456'])
        ->and(SearchKeyboardLayout::variants('ab'))->toBe(['ab']);
});
