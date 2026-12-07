<?php

use app\controllers\InscriptionController;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */
/** @var string $dsn */

$router->get('/inscriptions', [new InscriptionController($app, $dsn), 'index']);
