<?php
declare(strict_types=1);

namespace Vote\Controller;

use PDO;
use Vote\View\Renderer;

abstract class AbstractController
{
    public function __construct(
        protected readonly PDO $pdo,
        protected readonly Renderer $view
    ) {
    }
}

