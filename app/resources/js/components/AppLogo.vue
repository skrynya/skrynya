<script setup lang="ts">
defineProps<{ iconOnly?: boolean; compact?: boolean }>();
</script>

<template>
    <span
        v-if="iconOnly"
        class="app-logo app-logo-icon block size-9 shrink-0 select-none"
    >
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 80 80"
            width="80"
            height="80"
            role="img"
            aria-label="skryny4"
            class="size-full"
        >
            <rect width="80" height="80" rx="11" class="logo-mark" />
            <path
                class="logo-ornament"
                fill-rule="evenodd"
                d="M5 14H75Q76 14 76 15V27H4V15Q4 14 5 14ZM8 31H72V64Q72 65 71 65H9Q8 65 8 64ZM40 35 55 48 40 61 25 48Z"
            />
        </svg>
    </span>
    <span
        v-else
        class="app-logo block max-w-full select-none"
        :class="compact ? 'w-36' : 'w-40'"
    >
        <!-- Lettering outlined from Fixel Display SemiBold; SIL Open Font License 1.1. -->
        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 610 139"
            width="610"
            height="139"
            role="img"
            aria-label="skryny4"
            class="block h-auto w-full"
        >
            <g transform="translate(0 0) scale(1.7375)">
                <path
                    class="logo-mark"
                    fill-rule="nonzero"
                    d="M5 14H75Q76 14 76 15V27H4V15Q4 14 5 14ZM8 31H72V64Q72 65 71 65H9Q8 65 8 64Z"
                />
                <path
                    class="logo-ornament"
                    fill-rule="evenodd"
                    d="M40 34 56 48 40 62 24 48Zm0 6.4L31.3 48 40 55.6 48.7 48Z"
                />
                <path
                    class="logo-ornament"
                    fill-rule="nonzero"
                    d="M17.5 42.5 23 48 17.5 53.5 12 48Z M62.5 42.5 68 48 62.5 53.5 57 48Z"
                />
                <path
                    class="logo-ornament"
                    fill-rule="nonzero"
                    d="M40 44 44 48 40 52 36 48Z"
                />
            </g>
            <g
                class="logo-wordmark"
                transform="translate(169 87) scale(0.099 -0.099)"
            >
                <path
                    d="M269 -10Q200 -10 137.5 8.5Q75 27 25 65L87 154Q123 125 172.0 108.0Q221 91 269 91Q313 91 336.0 106.0Q359 121 359 148Q359 166 348.0 177.5Q337 189 316.0 197.0Q295 205 265.5 212.5Q236 220 198 232Q170 240 143.0 250.0Q116 260 94.5 276.0Q73 292 60.0 315.5Q47 339 47 373Q47 446 101.0 488.0Q155 530 246 530Q303 530 358.5 513.0Q414 496 456 464L397 377Q366 400 323.0 414.5Q280 429 239 429Q199 429 180.0 415.5Q161 402 161 379Q161 353 192.0 339.0Q223 325 288 309Q321 301 355.0 290.5Q389 280 416.0 263.0Q443 246 460.5 219.0Q478 192 478 151Q478 114 463.0 84.0Q448 54 420.5 33.0Q393 12 354.5 1.0Q316 -10 269 -10Z"
                    transform="translate(0 0)"
                />
                <path
                    d="M75 720H199V301H207L417 520H557L317 279L563 0H414L207 246H199V0H75Z"
                    transform="translate(502.939 0)"
                />
                <path
                    d="M75 520H173Q178 505 182.5 484.0Q187 463 188 446Q218 481 261.5 500.5Q305 520 359 520H371V400Q356 406 338 406Q270 406 234.5 371.0Q199 336 199 276V0H75Z"
                    transform="translate(1065.88 0)"
                />
                <path
                    d="M156 -201Q135 -201 108.5 -197.0Q82 -193 60 -182V-76Q78 -85 95.5 -90.5Q113 -96 132 -96Q164 -96 189.0 -77.0Q214 -58 234 -23L9 520H141L294 121H301L428 520H554L363 -29Q352 -61 336.0 -91.5Q320 -122 296.0 -146.5Q272 -171 237.5 -186.0Q203 -201 156 -201Z"
                    transform="translate(1451.82 0)"
                />
                <path
                    d="M75 520H173Q178 504 182.5 481.0Q187 458 189 441Q226 486 275.5 508.0Q325 530 379 530H382Q474 530 522.0 478.5Q570 427 570 332V0H446V306Q446 363 421.0 392.5Q396 422 341 422H337Q274 422 236.5 383.0Q199 344 199 281V0H75Z"
                    transform="translate(2003.76 0)"
                />
                <path
                    d="M156 -201Q135 -201 108.5 -197.0Q82 -193 60 -182V-76Q78 -85 95.5 -90.5Q113 -96 132 -96Q164 -96 189.0 -77.0Q214 -58 234 -23L9 520H141L294 121H301L428 520H554L363 -29Q352 -61 336.0 -91.5Q320 -122 296.0 -146.5Q272 -171 237.5 -186.0Q203 -201 156 -201Z"
                    transform="translate(2633.7 0)"
                />
                <path
                    d="M369 130H17V228L317 700H489V237H576V130H489V0H369ZM369 237V580H357L144 248V237Z"
                    transform="translate(3185.64 0)"
                />
            </g>
            <g
                class="logo-tagline"
                transform="translate(174 130) scale(0.018 -0.018)"
            >
                <path
                    d="M16 700H150L259 150H265L409 700H520L666 150H671L785 700H919L759 0H591L469 476H462L339 0H171Z"
                    transform="translate(0 0)"
                />
                <path
                    d="M245 700H417L663 0H523L469 165H193L139 0H-2ZM435 273 335 569H327L226 273Z"
                    transform="translate(1101.67 0)"
                />
                <path
                    d="M84 700H352Q469 700 534.5 642.5Q600 585 600 485V475Q600 407 567.0 357.5Q534 308 476 284L648 0H493L349 255H215V0H84ZM336 358Q403 358 436.0 388.0Q469 418 469 470V480Q469 531 436.0 559.5Q403 588 337 588H212V358Z"
                    transform="translate(1930.33 0)"
                />
                <path
                    d="M84 700H516V584H215V409H496V299H215V116H526V0H84Z"
                    transform="translate(2761 0)"
                />
                <path
                    d="M84 700H215V415H509V700H640V0H509V299H215V0H84Z"
                    transform="translate(3507.67 0)"
                />
                <path
                    d="M41 353Q41 430 66.5 496.0Q92 562 138.0 610.0Q184 658 247.5 685.0Q311 712 386 712H393Q468 712 531.5 685.0Q595 658 641.0 610.0Q687 562 712.5 496.5Q738 431 738 354V346Q738 269 712.5 203.5Q687 138 641.0 90.0Q595 42 531.5 15.0Q468 -12 393 -12H386Q311 -12 247.5 15.5Q184 43 138.5 91.0Q93 139 67.0 205.0Q41 271 41 347ZM177 347Q177 293 192.5 248.5Q208 204 236.0 172.5Q264 141 302.5 123.5Q341 106 387 106H394Q439 106 477.0 123.5Q515 141 543.0 172.5Q571 204 586.5 248.5Q602 293 602 347V353Q602 407 586.5 451.5Q571 496 543.5 528.0Q516 560 477.5 577.5Q439 595 393 595H386Q341 595 302.5 577.5Q264 560 236.0 528.0Q208 496 192.5 451.5Q177 407 177 353Z"
                    transform="translate(4398.33 0)"
                />
                <path
                    d="M360 -12Q294 -12 241.0 6.5Q188 25 151.0 60.5Q114 96 94.0 147.5Q74 199 74 264V700H206V272Q206 193 248.0 151.0Q290 109 360 109Q430 109 471.5 151.0Q513 193 513 272V700H645V264Q645 197 624.5 145.5Q604 94 567.0 59.0Q530 24 477.5 6.0Q425 -12 360 -12Z"
                    transform="translate(5344 0)"
                />
                <path
                    d="M308 -11Q230 -11 158.0 13.0Q86 37 31 88L98 192Q142 150 200.0 129.5Q258 109 314 109Q371 109 403.5 131.0Q436 153 436 191Q436 215 423.5 231.0Q411 247 390.0 259.0Q369 271 341.5 280.0Q314 289 284 298Q242 310 199.5 325.0Q157 340 123.5 364.0Q90 388 68.5 423.5Q47 459 47 511Q47 561 66.5 598.5Q86 636 119.0 661.5Q152 687 195.0 699.5Q238 712 284 712Q359 712 424.0 689.5Q489 667 539 625L470 522Q433 557 382.0 574.0Q331 591 285 591Q234 591 204.5 570.0Q175 549 175 513Q175 492 187.0 477.0Q199 462 219.5 450.5Q240 439 267.5 430.5Q295 422 326 413Q370 401 413.5 385.5Q457 370 491.5 345.5Q526 321 547.5 285.5Q569 250 569 198Q569 147 548.5 108.0Q528 69 492.5 42.5Q457 16 409.5 2.5Q362 -11 308 -11Z"
                    transform="translate(6229.67 0)"
                />
                <path
                    d="M84 700H516V584H215V409H496V299H215V116H526V0H84Z"
                    transform="translate(6997.33 0)"
                />
                <path d="" transform="translate(7744 0)" />
                <path
                    d="M85 700H272L441 265H450L619 700H806V0H678V540H671L496 95H395L220 540H213V0H85Z"
                    transform="translate(8176.67 0)"
                />
                <path
                    d="M245 700H417L663 0H523L469 165H193L139 0H-2ZM435 273 335 569H327L226 273Z"
                    transform="translate(9233.33 0)"
                />
                <path
                    d="M84 700H231L521 203H529V700H656V0H522L220 521H212V0H84Z"
                    transform="translate(10062 0)"
                />
                <path
                    d="M245 700H417L663 0H523L469 165H193L139 0H-2ZM435 273 335 569H327L226 273Z"
                    transform="translate(10969.7 0)"
                />
                <path
                    d="M370 -10Q297 -10 236.5 16.5Q176 43 132.5 90.5Q89 138 65.0 203.5Q41 269 41 347V352Q41 430 67.0 495.5Q93 561 139.0 609.0Q185 657 248.0 684.0Q311 711 386 711H388Q484 711 556.5 669.0Q629 627 676 555L570 488Q541 540 498.5 567.5Q456 595 396 595H394Q345 595 305.0 577.0Q265 559 236.5 527.0Q208 495 192.5 450.5Q177 406 177 352V346Q177 292 192.5 248.0Q208 204 236.5 172.5Q265 141 305.0 123.5Q345 106 394 106H396Q437 106 470.0 117.0Q503 128 526.0 147.5Q549 167 561.5 193.0Q574 219 574 248V262H418V372H696V0H601Q595 11 590.5 33.5Q586 56 584 77Q551 38 495.0 14.0Q439 -10 377 -10Z"
                    transform="translate(11798.3 0)"
                />
                <path
                    d="M84 700H516V584H215V409H496V299H215V116H526V0H84Z"
                    transform="translate(12717 0)"
                />
                <path
                    d="M84 700H352Q469 700 534.5 642.5Q600 585 600 485V475Q600 407 567.0 357.5Q534 308 476 284L648 0H493L349 255H215V0H84ZM336 358Q403 358 436.0 388.0Q469 418 469 470V480Q469 531 436.0 559.5Q403 588 337 588H212V358Z"
                    transform="translate(13463.7 0)"
                />
            </g>
        </svg>
    </span>
</template>

<style scoped>
.app-logo {
    --logo-mark: var(--workspace-custom-accent, #174da6);
    --logo-outline: var(--workspace-custom-light-text, transparent);
    --logo-ornament: var(--workspace-logo-ornament, #ffd347);
    --logo-wordmark: #172a4d;
    --logo-tagline: var(--workspace-custom-light-text, #174da6);
}
:global(.dark .app-logo) {
    --logo-mark: var(--workspace-custom-accent, #3976cb);
    --logo-outline: var(--workspace-custom-dark-text, transparent);
    --logo-wordmark: #f6f9ff;
    --logo-tagline: var(--workspace-custom-dark-text, #ffdd79);
}
:global(.dark .app-logo-icon) {
    --logo-mark: var(--workspace-custom-accent, #174da6);
}
.logo-mark {
    fill: var(--logo-mark);
    stroke: var(--logo-outline);
    stroke-width: 0.7;
}
.logo-ornament {
    fill: var(--logo-ornament);
}
.logo-wordmark {
    fill: var(--logo-wordmark);
}
.logo-tagline {
    fill: var(--logo-tagline);
}
</style>
