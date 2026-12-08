<?php
declare(strict_types=1);

function ui_icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="/assets/icons.svg#'.e($name).'"></use></svg>';
}
