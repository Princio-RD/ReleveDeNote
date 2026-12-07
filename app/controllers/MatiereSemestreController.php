<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\MatiereModel;
use app\models\MatiereSemestreModel;
use app\models\SemestreModel;
use app\utils\View;
use PDOException;

/**
 * Matières associées aux semestres, avec coefficient (TODO.md 4.5,
 * RG05, RG06, RG07). La page affiche la maquette d'un semestre.
 */
class MatiereSemestreController extends Controller
{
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
			$modifie = $model->parId((int) $_GET['modifier']);
		}

		View::page('matieres-semestres/index', [
			'semestres' => $semestres,
			'matieres' => (new MatiereModel())->toutes(),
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
			flash('error', $erreur);
			redirect_to('/matieres-semestres?semestre=' . $idSemestre);
		}

		if ($id > 0) {
			$model->modifier($id, $idMatiere, $idSemestre, (float) $coefficient);
			flash('success', 'Matière du semestre modifiée.');
		} else {
			$model->creer($idMatiere, $idSemestre, (float) $coefficient);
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

		try {
			(new MatiereSemestreModel())->supprimer((int) ($_POST['id'] ?? 0));
			flash('success', 'Matière retirée du semestre.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : des notes existent pour cette matière.');
		}

		redirect_to('/matieres-semestres?semestre=' . $idSemestre);
	}
}
