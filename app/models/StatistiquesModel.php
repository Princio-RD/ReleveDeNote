<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Totaux affichés sur le tableau de bord.
 */
class StatistiquesModel
{
	private PDO $pdo;

	public function __construct()
	{
		$this->pdo = db();
	}

	/**
	 * @return array{etudiants: int, classes: int, matieres: int, semestres: int}
	 */
	public function totaux(): array
	{
		$compter = function (string $table): int {
			return (int) $this->pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
		};

		return [
			'etudiants' => $compter('etudiant'),
			'classes' => $compter('classe'),
			'matieres' => $compter('matiere'),
			'semestres' => $compter('semestre'),
		];
	}
}
