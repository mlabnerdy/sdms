<?php
declare(strict_types=1);

/**
 * public/index.php - FRONT CONTROLLER.
 *
 * Every request enters here (see .htaccess). It loads the application,
 * then lets the router decide which controller / page script answers.
 */

require __DIR__ . '/../app/bootstrap.php';

$router = require BASE_PATH . '/routes/web.php';
$router->dispatch(request_path());
