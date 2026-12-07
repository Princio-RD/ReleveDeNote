<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Classe de base des modèles.
 *
 * Tous les modèles partagent la même connexion PDO, fournie par db()
 * (app/utils/helpers.php) : une seule connexion SQLite par requête.
 */
abstract class Model
{
	protected PDO $pdo;

	public function __construct()
	{
		$this->pdo = db();
	}
}
