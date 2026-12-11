<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\MatiereModel;
use app\models\JournalModel;
use app\models\MatiereSemestreModel;
use app\models\SemestreModel;
use app\models\UtilisateurModel;
use app\utils\View;
use PDOException;

/**
 * Matières associées aux semestres, avec coefficient (TODO.md 4.5,
 * RG05, RG06, RG07). La page affiche la maquette d'un semestre.
 */
class MatiereSemestreController extends Controller
{
	public function confirmerSuppression(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new MatiereSemestreModel();
		$ligne = $id === false ? null : $model->parId((int) $id);
		if ($ligne === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		View::page('confirm-suppression', [
			'titre' => 'Retirer la matière du semestre',
			'element' => 'Association n°' . (int) $ligne['id_matiere_semestre'],
			'action' => '/matieres-semestres/supprimer',
			'id' => (int) $ligne['id_matiere_semestre'],
			'champ' => 'id',
			'id_semestre' => (int) $ligne['id_semestre'],
		], 'Confirmer la suppression');
	}
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new MatiereSemestreModel();
		$semestres = (new SemestreModel())->tous();

		$idSemestre = (int) ($_GET['semestre'] ?? 0);
		if ($idSemestre === 0 && $semestres !== []) {
			$idSemestre = (int) $semestres[0]['id_semestre'];
		}

		$lignes = $idSemestre > 0 ? $model->parSemestre($idSemestre) : [];

		$total = 0.0;
		foreach ($lignes as $ligne) {
			$total += (float) $ligne['coefficient'];
		}

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$id = filter_var($_GET['modifier'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$modifie = $id === false ? null : $model->parId($id);
			if ($modifie === null) {
				(new ErrorController($this->app))->introuvable();
			}
		}

		View::page('matieres-semestres/index', [
			'semestres' => $semestres,
			'matieres' => (new MatiereModel())->toutes(),
			'enseignants' => (new UtilisateurModel())->enseignants(),
			'lignes' => $lignes,
			'total' => $total,
			'idSemestre' => $idSemestre,
			'modifie' => $modifie,
		], 'Matières par semestre');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$idMatiere = (int) ($_POST['id_matiere'] ?? 0);
		$idSemestre = (int) ($_POST['id_semestre'] ?? 0);
		$idEnseignant = (int) ($_POST['id_enseignant'] ?? 0);
		$idEnseignant = $idEnseignant > 0 ? $idEnseignant : null;
		$coefficient = trim((string) ($_POST['coefficient'] ?? ''));
		$model = new MatiereSemestreModel();

		$erreur = null;

		if ($idMatiere === 0 || $idSemestre === 0) {
			$erreur = 'Choisissez une matière et un semestre.';
		} elseif (is_numeric($coefficient) === false || (float) $coefficient <= 0) {
			$erreur = 'Le coefficient doit être un nombre supérieur à 0 (RG06).';
		} elseif ($model->existe($idMatiere, $idSemestre, $id) === true) {
			// RG05 : une matière n'apparaît qu'une fois dans un semestre
			$erreur = 'Cette matière est déjà associée à ce semestre.';
		}

		if ($erreur !== null) {
			flash_input($_POST);
			flash('error', $erreur);
			redirect_to('/matieres-semestres?semestre=' . $idSemestre);
		}

		if ($id > 0 && $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		if ($id > 0) {
			$model->modifier($id, $idMatiere, $idSemestre, (float) $coefficient, $idEnseignant);
			flash('success', 'Matière du semestre modifiée.');
		} else {
			$model->creer($idMatiere, $idSemestre, (float) $coefficient, $idEnseignant);
			flash('success', 'Matière ajoutée au semestre.');
		}

		redirect_to('/matieres-semestres?semestre=' . $idSemestre);
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$idSemestre = (int) ($_POST['id_semestre'] ?? 0);
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$model = new MatiereSemestreModel();
		if ($id === false || $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		try {
			if (!(new JournalModel())->supprimer(fn () => $model->supprimer($id), 'matiere_semestre', $id, Auth::id())) {
				(new ErrorController($this->app))->introuvable();
				return;
			}
			flash('success', 'Matière retirée du semestre.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : des notes existent pour cette matière.');
		}

		redirect_to('/matieres-semestres?semestre=' . $idSemestre);
	}
}
