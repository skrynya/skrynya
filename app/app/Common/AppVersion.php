<?php

namespace App\Common;

interface AppVersion
{
    /** Calendar release version (year.month.release); null until the first release. */
    public const ?string VERSION = null;
}
