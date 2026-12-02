<?php
declare(strict_types=1);

require __DIR__ . '/routes_pages.php';
require __DIR__ . '/routes_api.php';

/** @var Router $router */
RouterRegistration::pages($router);
ApiRoutes::register($router);
