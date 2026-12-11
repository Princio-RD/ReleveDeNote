<?php

use app\controllers\InscriptionController;
use app\controllers\NoteController;
use app\controllers\ReleveController;
use app\controllers\ClassementController;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */
/** @var string $dsn */

$inscriptions = new InscriptionController($app, $dsn);
$router->get('/inscriptions', [$inscriptions, 'index']);
$router->get('/inscriptions/@id:[1-9][0-9]*', [$inscriptions, 'detail']);
$router->get('/inscriptions/creer', [$inscriptions, 'formulaire']);
$router->post('/inscriptions/creer', [$inscriptions, 'creer']);
$router->get('/inscriptions/@id:[1-9][0-9]*/modifier', [$inscriptions, 'formulaireModification']);
$router->post('/inscriptions/@id:[1-9][0-9]*/modifier', [$inscriptions, 'modifier']);
$router->post('/inscriptions/@id:[1-9][0-9]*/statut', [$inscriptions, 'changerStatut']);
$router->get('/inscriptions/@id:[1-9][0-9]*/supprimer', [$inscriptions, 'confirmerSuppression']);
$router->post('/inscriptions/@id:[1-9][0-9]*/supprimer', [$inscriptions, 'supprimer']);

$notes = new NoteController($app, $dsn);
$router->get('/notes', [$notes, 'index']);
$router->get('/notes/creer', [$notes, 'formulaire']);
$router->post('/notes/creer', [$notes, 'creer']);
$router->get('/notes/@id:[1-9][0-9]*/modifier', [$notes, 'formulaireModification']);
$router->post('/notes/@id:[1-9][0-9]*/modifier', [$notes, 'modifier']);
$router->get('/notes/@id:[1-9][0-9]*/supprimer', [$notes, 'confirmerSuppression']);
$router->post('/notes/@id:[1-9][0-9]*/supprimer', [$notes, 'supprimer']);
$router->post('/notes/@id:[1-9][0-9]*/restaurer', [$notes, 'restaurer']);
$router->get('/notes/lot', [$notes, 'saisieEnLot']);
$router->post('/notes/lot', [$notes, 'saisieEnLot']);

$releves = new ReleveController($app, $dsn);
$router->get('/releves', [$releves, 'index']);
$router->get('/releves/inscriptions/@id:[1-9][0-9]*', [$releves, 'semestre']);
$router->get('/releves/inscriptions/@id:[1-9][0-9]*/annuel', [$releves, 'annuel']);
$router->get('/mon-espace/releve', [$releves, 'personnel']);

$router->get('/classement', [new ClassementController($app, $dsn), 'index']);
