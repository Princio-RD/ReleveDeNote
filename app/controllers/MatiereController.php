<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\JournalModel;
use app\models\MatiereModel;
use app\utils\View;
use PDOException;

/**
 * Référentiel des matières (TODO.md 4.3, RG03, RG07).
 */
class MatiereController extends Controller
{
	public function fiche(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$model = new MatiereModel();
		$matiere = $model->parId((int) $identifiant);
		if ($matiere === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}

		View::page('matieres/fiche', [
			'matiere' => $matiere,
			'semestres' => $model->semestres((int) $identifiant),
		], $matiere['libelle']);
	}

	public function confirmerSuppression(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new MatiereModel();
		$matiere = $id === false ? null : $model->parId((int) $id);
		if ($matiere === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		View::page('confirm-suppression', [
			'titre' => 'Supprimer la matière',
			'element' => $matiere['libelle'],
			'action' => '/matieres/supprimer',
			'id' => (int) $matiere['id_matiere'],
			'champ' => 'id',
		], 'Confirmer la suppression');
	}
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new MatiereModel();

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$id = filter_var($_GET['modifier'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$modifie = $id === false ? null : $model->parId($id);
			if ($modifie === null) {
				(new ErrorController($this->app))->introuvable();
			}
		}

		View::page('matieres/index', [
			'matieres' => $model->toutes(),
			'modifie' => $modifie,
		], 'Matières');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$libelle = trim((string) ($_POST['libelle'] ?? ''));
		$model = new MatiereModel();

		$erreur = null;

		if ($libelle === '') {
			$erreur = 'Le libellé est obligatoire.';
		} elseif ($model->libellePris($libelle, $id) === true) {
			$erreur = 'Cette matière existe déjà.';
		}

		if ($erreur !== null) {
			flash_input($_POST);
			flash('error', $erreur);
			redirect_to('/matieres');
		}

		if ($id > 0 && $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		if ($id > 0) {
			$model->modifier($id, $libelle);
			flash('success', 'Matière modifiée.');
		} else {
			$model->creer($libelle);
			flash('success', 'Matière ajoutée.');
		}

		redirect_to('/matieres');
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$model = new MatiereModel();
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false || $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		try {
			if (!(new JournalModel())->supprimer(fn () => $model->supprimer($id), 'matiere', $id, Auth::id())) {
				(new ErrorController($this->app))->introuvable();
				return;
			}
			flash('success', 'Matière supprimée.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : cette matière est utilisée dans un semestre ou une note.');
		}

		redirect_to('/matieres');
	}
}
