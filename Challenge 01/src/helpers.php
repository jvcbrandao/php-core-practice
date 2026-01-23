<?php

declare(strict_types=1);

function format_name(string $first, string $last): string
{
    return strtoupper($last) . ', ' . $first;
}
