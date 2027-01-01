<?php

use Illuminate\Support\Facades\DB;

it('classifies hexadecimal colors in PostgreSQL without altering the original values', function () {
    foreach ([
        ['#FF0000', 'red'], ['#ff8000', 'orange'], ['#ffff00', 'yellow'],
        ['#00ff00', 'green'], ['#00ffff', 'cyan'], ['#0000ff', 'blue'],
        ['#9900ff', 'purple'], ['#ff00ff', 'pink'], ['#804000', 'brown'],
        ['#ffffff', 'white'], ['#737373', 'gray'], ['#111111', 'black'],
        ['#ffcccc', 'pink'], ['#123', null], ['invalid', null], [null, null],
    ] as [$color, $family]) {
        expect(DB::selectOne('SELECT skrynya_color_family(?) AS family', [$color])->family)->toBe($family);
    }
});
