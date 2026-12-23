<?php

declare(strict_types=1);

use Btw\Ecommerce\App;
use Btw\Ecommerce\Support\Request;

/**
 * Front controller. Every web request (friendly URLs included) ends up here.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$app = new App();
$app->run(Request::capture());
