<?php

declare(strict_types=1);

function fixture(string $name): string
{
    return (string) file_get_contents(__DIR__ . '/Fixtures/' . $name);
}
