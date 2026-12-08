<?php

declare(strict_types=1);

namespace app\controllers;

use app\middlewares\SecurityHeadersMiddleware;
use app\utils\View;
use Flight;

/**
 * Pages d'erreur rendues dans le layout commun (RG25).
 */
class ErrorController extends Controller
{
	public function interdit(): void
	{
		Flight::response()->status(403);
		View::page('errors/403', [], 'Accès interdit');
	}

	public function introuvable(): void
	{
		// La route notFound ne passe pas par le groupe de routes : on pose les en-têtes ici
		if ($this->app !== null) {
			(new SecurityHeadersMiddleware($this->app))->before([]);
		}

		if ($this->app !== null) {
			$this->app->response()->status(404);
		} else {
			Flight::response()->status(404);
		}
		http_response_code(404);
		View::page('errors/404', [], 'Page introuvable');
		exit;
	}
}
