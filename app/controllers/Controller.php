<?php

declare(strict_types=1);

namespace app\controllers;

use flight\Engine;

/**
 * Classe de base des contrôleurs Princio.
 *
 * Flight crée le contrôleur avec `new $classe($engine)`, d'où ce constructeur.
 */
abstract class Controller
{
	protected ?Engine $app;

	public function __construct(?Engine $app = null)
	{
		$this->app = $app;
	}
}
