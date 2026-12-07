<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Totaux affichés sur le tableau de bord.
 */
class StatistiquesModel extends Model
{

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

	public function anneesInscription(): array
	{
		return $this->pdo->query(
			'SELECT DISTINCT anne_academique FROM inscription
			 ORDER BY anne_academique DESC'
		)->fetchAll(PDO::FETCH_COLUMN);
	}

	public function effectifsParClasse(string $annee): array
	{
		$requete = $this->pdo->prepare(
			'SELECT c.libelle, COUNT(i.id_inscription) AS effectif
			 FROM classe c
			 LEFT JOIN inscription i ON i.id_classe = c.id_classe
			   AND i.anne_academique = :annee
			 GROUP BY c.id_classe, c.libelle
			 HAVING COUNT(i.id_inscription) > 0
			 ORDER BY c.libelle'
		);
		$requete->execute(['annee' => $annee]);
		return $requete->fetchAll();
	}
}
