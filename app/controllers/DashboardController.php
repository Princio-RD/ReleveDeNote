<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\StatistiquesModel;
use app\utils\View;
use Flight;

/**
 * Tableau de bord administrateur (TODO.md 4.6).
 */
class DashboardController extends Controller
{
	public function index(): void
	{
		if (!Auth::check()) {
			Flight::render('accueil-public');
			return;
		}
		$destination = match (Auth::role()) {
			'ETUDIANT' => '/mon-espace',
			'ENSEIGNANT' => '/enseignant/notes/ajouter',
			default => null,
		};
		if ($destination !== null) {
			Flight::redirect($destination);
			return;
		}
		Auth::requireRole('ADMIN');

		$model = new StatistiquesModel();
		$annees = $model->anneesInscription();
		$annee = trim((string) ($_GET['annee'] ?? ''));
		if ($annee === '' || !in_array($annee, $annees, true)) {
			$annee = $annees[0] ?? '';
		}

		View::page('home', array_merge($model->totaux(), [
			'annees' => $annees,
			'anneeSelectionnee' => $annee,
			'effectifs' => $annee === '' ? [] : $model->effectifsParClasse($annee),
			'suivi' => $model->suiviEvaluations($annee, (new \DateTimeImmutable('now', new \DateTimeZone('Africa/Nairobi')))->format('Y-m-d')),
			'alertes' => $model->alertes($annee),
		]), 'Tableau de bord');
	}
}
