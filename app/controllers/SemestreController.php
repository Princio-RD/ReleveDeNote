<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\JournalModel;
use app\models\SemestreModel;
use app\utils\View;
use PDOException;

/**
 * Référentiel des semestres (TODO.md 4.4, RG04, RG07).
 */
class SemestreController extends Controller
{
	public function confirmerSuppression(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new SemestreModel();
		$semestre = $id === false ? null : $model->parId((int) $id);
		if ($semestre === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		View::page('confirm-suppression', [
			'titre' => 'Supprimer le semestre',
			'element' => $semestre['libelle'] . ' — ' . $semestre['annee_academique'],
			'action' => '/semestres/supprimer',
			'id' => (int) $semestre['id_semestre'],
			'champ' => 'id',
		], 'Confirmer la suppression');
	}
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new SemestreModel();

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$id = filter_var($_GET['modifier'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$modifie = $id === false ? null : $model->parId($id);
			if ($modifie === null) {
				(new ErrorController($this->app))->introuvable();
			}
		}

		View::page('semestres/index', [
			'semestres' => $model->tous(),
			'modifie' => $modifie,
		], 'Semestres');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$libelle = trim((string) ($_POST['libelle'] ?? ''));
		$annee = trim((string) ($_POST['annee_academique'] ?? ''));
		$model = new SemestreModel();

		$erreur = null;

		if ($libelle === '' || $annee === '') {
			$erreur = 'Le libellé et l\'année académique sont obligatoires.';
		} elseif (preg_match('/^(\d{4})-(\d{4})$/', $annee, $morceaux) !== 1) {
			$erreur = 'L\'année académique doit être au format AAAA-AAAA (ex. 2025-2026).';
		} elseif ((int) $morceaux[2] !== (int) $morceaux[1] + 1) {
			$erreur = 'Les deux années doivent se suivre (ex. 2025-2026).';
		} elseif ($model->libelleAnneePris($libelle, $annee, $id) === true) {
			$erreur = 'Ce semestre existe déjà pour cette année académique.';
		}

		if ($erreur !== null) {
			flash_input($_POST);
			flash('error', $erreur);
			redirect_to('/semestres');
		}

		if ($id > 0 && $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		if ($id > 0) {
			$model->modifier($id, $libelle, $annee);
			flash('success', 'Semestre modifié.');
		} else {
			$model->creer($libelle, $annee);
			flash('success', 'Semestre ajouté.');
		}

		redirect_to('/semestres');
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$model = new SemestreModel();
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false || $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		try {
			if (!(new JournalModel())->supprimer(fn () => $model->supprimer($id), 'semestre', $id, Auth::id())) {
				(new ErrorController($this->app))->introuvable();
				return;
			}
			flash('success', 'Semestre supprimé.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : ce semestre a des matières associées.');
		}

		redirect_to('/semestres');
	}
}
