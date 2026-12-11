<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\JournalModel;
use app\utils\NoteValidation;
use app\utils\View;
use DateTimeImmutable;
use DateTimeZone;

final class JournalController extends Controller
{
	public function index(): void
	{
		Auth::requireRole('ADMIN');
		$this->app->response()->header('Cache-Control', 'no-store');
		$filtres = [];
		foreach (['action', 'utilisateur', 'date'] as $champ) {
			$valeur = $_GET[$champ] ?? '';
			$filtres[$champ] = is_string($valeur) ? trim($valeur) : '';
		}

		if (($filtres['action'] !== '' && !isset(JournalModel::ACTIONS[$filtres['action']]))
			|| ($filtres['utilisateur'] !== '' && !filter_var($filtres['utilisateur'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))
			|| ($filtres['date'] !== '' && !NoteValidation::dateValide($filtres['date']))) {
			flash('error', 'Vérifiez les filtres du journal.');
			redirect_to('/admin/journal');
		}

		$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
		$resultat = (new JournalModel())->page($filtres, $page);
		$utc = new DateTimeZone('UTC');
		$fuseau = new DateTimeZone(JournalModel::FUSEAU);
		foreach ($resultat['evenements'] as $index => $evenement) {
			$resultat['evenements'][$index]['date_affichee'] = (new DateTimeImmutable($evenement['date_utc'], $utc))
				->setTimezone($fuseau)->format('d/m/Y H:i:s');
		}
		View::page('admin/journal', $resultat + ['filtres' => $filtres, 'actions' => JournalModel::ACTIONS], 'Journal des actions sensibles');
	}
}
