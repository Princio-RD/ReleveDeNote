<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\JournalModel;
use app\models\ClasseModel;
use app\utils\View;
use PDOException;

/**
 * Référentiel des classes (TODO.md 4.2, RG02, RG07).
 */
class ClasseController extends Controller
{
	public function confirmerSuppression(string $identifiant): void
	{
		Auth::requireRole('ADMIN');
		$id = filter_var($identifiant, FILTER_VALIDATE_INT);
		$model = new ClasseModel();
		$classe = $id === false ? null : $model->parId((int) $id);
		if ($classe === null) {
			(new ErrorController($this->app))->introuvable();
			return;
		}
		View::page('confirm-suppression', [
			'titre' => 'Supprimer la classe',
			'element' => $classe['libelle'],
			'action' => '/classes/supprimer',
			'id' => (int) $classe['id_classe'],
			'champ' => 'id',
		], 'Confirmer la suppression');
	}
	public function index(): void
	{
		Auth::requireRole('ADMIN');

		$model = new ClasseModel();
		$alerteParametre = $_GET['alerte_places'] ?? '';
		$alertePlaces = $alerteParametre === '1';
		$annee = $_GET['annee'] ?? '';
		$idClasseBrute = $_GET['classe'] ?? '';
		$idClasseAlerte = $idClasseBrute === ''
			? null
			: filter_var($idClasseBrute, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if (($alerteParametre !== '' && $alerteParametre !== '1')
			|| !is_string($annee) || ($alertePlaces && !preg_match('/^\d{4}-\d{4}$/D', $annee))
			|| ($idClasseAlerte !== null && $idClasseAlerte === false)) {
			$this->app->halt(400, 'Filtres de classe invalides.');
			return;
		}

		$modifie = null;
		if (isset($_GET['modifier']) === true) {
			$id = filter_var($_GET['modifier'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$modifie = $id === false ? null : $model->parId($id);
			if ($modifie === null) {
				(new ErrorController($this->app))->introuvable();
			}
		}

		View::page('classes/index', [
			'classes' => $alertePlaces
				? $model->avecPlacesFaibles($annee, ClasseModel::SEUIL_PLACES_FAIBLES, $idClasseAlerte)
				: $model->toutes(),
			'alertePlaces' => $alertePlaces,
			'anneeAlerte' => $annee,
			'modifie' => $modifie,
		], 'Classes');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$id = (int) ($_POST['id'] ?? 0);
		$libelle = trim((string) ($_POST['libelle'] ?? ''));
		$capaciteBrute = $_POST['capacite'] ?? '';
		$capaciteValide = is_string($capaciteBrute);
		$capaciteBrute = $capaciteValide ? trim($capaciteBrute) : '';
		$capacite = $capaciteBrute === ''
			? null
			: filter_var($capaciteBrute, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$model = new ClasseModel();

		$erreur = null;

		if ($libelle === '') {
			$erreur = 'Le libellé est obligatoire.';
		} elseif (!$capaciteValide || ($capaciteBrute !== '' && $capacite === false)) {
			$erreur = 'La capacité doit être un nombre entier supérieur à zéro.';
		} elseif ($model->libellePris($libelle, $id) === true) {
			$erreur = 'Cette classe existe déjà.';
		}

		if ($erreur !== null) {
			flash_input($_POST);
			flash('error', $erreur);
			redirect_to('/classes');
		}

		if ($id > 0 && $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		if ($id > 0) {
			$model->modifier($id, $libelle, $capacite === false ? null : $capacite);
			flash('success', 'Classe modifiée.');
		} else {
			$model->creer($libelle, $capacite === false ? null : $capacite);
			flash('success', 'Classe ajoutée.');
		}

		redirect_to('/classes');
	}

	public function supprimer(): void
	{
		Auth::requireRole('ADMIN');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$model = new ClasseModel();
		$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		if ($id === false || $model->parId($id) === null) {
			(new ErrorController($this->app))->introuvable();
		}

		try {
			if (!(new JournalModel())->supprimer(fn () => $model->supprimer($id), 'classe', $id, Auth::id())) {
				(new ErrorController($this->app))->introuvable();
				return;
			}
			flash('success', 'Classe supprimée.');
		} catch (PDOException $exception) {
			flash('error', 'Suppression impossible : cette classe a des inscriptions.');
		}

		redirect_to('/classes');
	}
}
