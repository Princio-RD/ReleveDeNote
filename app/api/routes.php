<?php

use app\api\v1\InscriptionControllerV1;
use app\models\InscriptionModel;
use flight\net\Router;

$router->group('/api/v1', function (Router $router): void {
    $api = new InscriptionControllerV1(new InscriptionModel(db()));

    $router->get('/inscriptions', [$api, 'lister']);
    $router->get('/inscriptions/@id:[1-9][0-9]*', [$api, 'lire']);
});
