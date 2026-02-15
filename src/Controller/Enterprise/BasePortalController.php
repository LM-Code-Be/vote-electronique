<?php
declare(strict_types=1);

namespace Vote\Controller\Enterprise;

use Vote\Controller\AbstractController;

abstract class BasePortalController extends AbstractController
{
    protected function portalContext(): array
    {
        require_once APP_ROOT . '/app/notification_service.php';

        return [
            'maintenance' => app_is_maintenance(),
            'notifications' => notifications_active($this->pdo, 3),
        ];
    }
}

