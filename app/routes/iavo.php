<?php

use app\controllers\InscriptionController;
use app\controllers\NoteController;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */
/** @var string $dsn */

$inscriptions = new InscriptionController($app, $dsn);
$router->get('/inscriptions', [$inscriptions, 'index']);
$router->get('/inscriptions/creer', [$inscriptions, 'formulaire']);
$router->post('/inscriptions/creer', [$inscriptions, 'creer']);
$router->get('/inscriptions/@id:[1-9][0-9]*/modifier', [$inscriptions, 'formulaireModification']);
$router->post('/inscriptions/@id:[1-9][0-9]*/modifier', [$inscriptions, 'modifier']);
$router->get('/inscriptions/@id:[1-9][0-9]*/supprimer', [$inscriptions, 'confirmerSuppression']);
$router->post('/inscriptions/@id:[1-9][0-9]*/supprimer', [$inscriptions, 'supprimer']);

$router->get('/notes', [new NoteController($app, $dsn), 'index']);
