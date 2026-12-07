<?php

use app\middlewares\SecurityHeadersMiddleware;
use app\utils\View;
use flight\Engine;
use flight\net\Router;

/**
 * Routes de Princio : squelette, pages d'erreur, puis authentification,
 * référentiels, comptes et tableau de bord (TODO.md section 4).
 *
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) {

	$router->get('/', function () {
		View::page('home', [], 'Tableau de bord');
	});

	// Pages d'erreur accessibles directement (test et retour utilisateur)
	$router->get('/403', function () {
		\Flight::response()->status(403);
		View::page('errors/403', [], 'Accès interdit');
	});

	$router->get('/404', function () {
		\Flight::response()->status(404);
		View::page('errors/404', [], 'Page introuvable');
	});

}, [ SecurityHeadersMiddleware::class ]);

// Route inexistante : page 404 dans le layout commun (RG25)
$app->map('notFound', function () use ($app) {
	(new SecurityHeadersMiddleware($app))->before([]);
	$app->response()->status(404);
	View::page('errors/404', [], 'Page introuvable');
});
