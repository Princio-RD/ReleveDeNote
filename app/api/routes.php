<?php

use app\api\v1\InscriptionControllerV1;
use app\api\v2\InscriptionControllerV2;
use flight\net\Router;

$router->group('/api/v1', function (Router $router): void {
    $api = new InscriptionControllerV1();

    $router->get('/inscriptions', [$api, 'lister']);
    $router->get('/inscriptions/@id:[1-9][0-9]*', [$api, 'lire']);
    $router->post('/inscriptions', [$api, 'creer']);
    $router->put('/inscriptions/@id:[1-9][0-9]*', [$api, 'modifier']);
    $router->delete('/inscriptions/@id:[1-9][0-9]*', [$api, 'supprimer']);
});

$router->group('/api/v2', function (Router $router): void {
    $api = new InscriptionControllerV2();

    $router->get('/inscriptions', [$api, 'lister']);
    $router->get('/inscriptions/@id:[1-9][0-9]*', [$api, 'lire']);
    $router->post('/inscriptions', [$api, 'creer']);
    $router->put('/inscriptions/@id:[1-9][0-9]*', [$api, 'modifier']);
    $router->delete('/inscriptions/@id:[1-9][0-9]*', [$api, 'supprimer']);
});
