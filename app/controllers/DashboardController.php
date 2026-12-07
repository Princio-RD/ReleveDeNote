<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\StatistiquesModel;
use app\utils\View;

/**
 * Tableau de bord administrateur (TODO.md 4.6).
 */
class DashboardController extends Controller
{
	public function index(): void
	{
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
		]), 'Tableau de bord');
	}
}
