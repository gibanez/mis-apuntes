<?php

declare(strict_types=1);

return array_merge(
    require __DIR__ . '/User/Infrastructure/definitions.php',
    require __DIR__ . '/Auth/Infrastructure/definitions.php',
    require __DIR__ . '/Page/Infrastructure/definitions.php',
    require __DIR__ . '/Inquiry/Infrastructure/definitions.php',
    require __DIR__ . '/Career/Infrastructure/definitions.php',
    require __DIR__ . '/Ai/Infrastructure/definitions.php',
    require __DIR__ . '/Search/Infrastructure/definitions.php'
);
