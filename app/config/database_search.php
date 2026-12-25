<?php

// Search every configured UI locale, independently of the current locale.
// Adding a locale also requires updating the explicit migration index selectors.
return [
    'locales' => array_keys((require __DIR__.'/locales.php')['available']),
];
