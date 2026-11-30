<?php
declare(strict_types=1);

/**
 * Front controller — every request is routed through this file.
 */
define('BASE_PATH', dirname(__DIR__));

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    exit('This application requires PHP 8.2 or newer.');
}

require BASE_PATH . '/core/autoload.php';

Core\App::run();
