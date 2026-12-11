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

	public function suiviEvaluations(string $annee, string $date): array
	{
		$requete = $this->pdo->prepare(
			"SELECT COUNT(n.id_note) AS evaluations,
			        COUNT(CASE WHEN n.date_evaluation = :date THEN 1 END) AS evaluations_du_jour
			 FROM inscription i
			 JOIN note n ON n.id_inscription = i.id_inscription AND n.deleted_at IS NULL
			 WHERE i.anne_academique = :annee"
		);
		$requete->execute(['annee' => $annee, 'date' => $date]);
		$totaux = $requete->fetch();

		$attente = $this->pdo->prepare(
			'SELECT COUNT(*) FROM inscription i
			 WHERE i.anne_academique = :annee
			   AND i.statut IN (\'brouillon\', \'validee\')
			   AND NOT EXISTS (SELECT 1 FROM note n WHERE n.id_inscription = i.id_inscription AND n.deleted_at IS NULL)'
		);
		$attente->execute(['annee' => $annee]);

		$evolution = $this->pdo->prepare(
			'SELECT substr(n.date_evaluation, 1, 7) AS mois, COUNT(*) AS effectif
			 FROM note n JOIN inscription i ON i.id_inscription = n.id_inscription
			 WHERE i.anne_academique = :annee AND n.deleted_at IS NULL
			 GROUP BY mois ORDER BY mois'
		);
		$evolution->execute(['annee' => $annee]);

		return $totaux + ['attente' => (int) $attente->fetchColumn(), 'evolution' => $evolution->fetchAll()];
	}

	public function effectifsParClasse(string $annee): array
	{
		$requete = $this->pdo->prepare(
			'SELECT c.libelle, COUNT(i.id_inscription) AS effectif
			 FROM classe c
			 LEFT JOIN inscription i ON i.id_classe = c.id_classe
			   AND i.anne_academique = :annee
			   AND i.statut IN (\'validee\', \'cloturee\')
			 GROUP BY c.id_classe, c.libelle
			 HAVING COUNT(i.id_inscription) > 0
			 ORDER BY c.libelle'
		);
		$requete->execute(['annee' => $annee]);
		return $requete->fetchAll();
	}

	public function alertes(string $annee): array
	{
		$classes = $annee === ''
			? []
			: (new ClasseModel())->avecPlacesFaibles($annee, ClasseModel::SEUIL_PLACES_FAIBLES);

		$inscriptionsEnRetard = $this->pdo->prepare(
			'SELECT COUNT(*) FROM inscription
			 WHERE statut = \'brouillon\'
			   AND datetime(date_creation) <= datetime(\'now\', :age)'
		);
		$inscriptionsEnRetard->execute([
			'age' => '-' . InscriptionModel::DELAI_BROUILLON_RETARD . ' days',
		]);

		return [
			'classes' => $classes,
			'inscriptions' => (int) $inscriptionsEnRetard->fetchColumn(),
		];
	}
}
