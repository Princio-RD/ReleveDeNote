<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\NoteModel;
use app\utils\NoteValidation;
use app\utils\View;
use flight\Engine;
use PDO;

final class EnseignantNoteController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    public function formulaire(): void
    {
        $idEnseignant = $this->idEnseignant();
        $model = $this->model();
        $matieresSemestres = $model->matieresSemestres($idEnseignant);
        $source = $this->app->request()->query;
        $idMatiereSemestre = $this->lireIdentifiant($source->matiere_semestre);
        $erreurs = [];
        $matiereSelectionnee = null;

        if ($source->matiere_semestre !== null && $source->matiere_semestre !== '') {
            $matiereSelectionnee = $idMatiereSemestre === false
                ? null
                : $this->chercherAffectation($matieresSemestres, $idMatiereSemestre);
            if ($matiereSelectionnee === null) {
                $erreurs[] = 'Cette matière-semestre n’est pas attribuée à votre compte.';
            }
        }

        $this->afficher(
            $matieresSemestres,
            $matiereSelectionnee,
            $matiereSelectionnee === null ? [] : $model->inscriptions(null, $matiereSelectionnee['annee']),
            [],
            $erreurs
        );
    }

    public function enregistrer(): void
    {
        $idEnseignant = $this->idEnseignant();
        if (csrf_check() === false) {
            Auth::forbidden();
        }

        $model = $this->model();
        $matieresSemestres = $model->matieresSemestres($idEnseignant);
        $data = $this->app->request()->data;
        $idMatiereSemestre = $this->lireIdentifiant($data->matiere_semestre);
        $matiereSelectionnee = $idMatiereSemestre === false
            ? null
            : $this->chercherAffectation($matieresSemestres, $idMatiereSemestre);
        $inscriptions = $matiereSelectionnee === null
            ? []
            : $model->inscriptions(null, $matiereSelectionnee['annee']);
        $idInscription = $this->lireIdentifiant($data->inscription);
        $noteSaisie = is_string($data->note) ? trim($data->note) : '';
        $date = is_string($data->date_evaluation) ? trim($data->date_evaluation) : '';
        $type = is_string($data->type_evaluation) ? trim($data->type_evaluation) : '';
        $erreurs = [];

        if ($matiereSelectionnee === null) {
            $erreurs[] = 'Choisissez une matière-semestre attribuée à votre compte.';
        }

        $inscriptionsEligibles = array_column($inscriptions, null, 'id_inscription');
        if ($idInscription === false || !isset($inscriptionsEligibles[$idInscription])) {
            $erreurs[] = 'Choisissez un étudiant inscrit pour cette année académique.';
        }

        $note = NoteValidation::lireNote($noteSaisie);
        if ($note === false) {
            $erreurs[] = 'La note doit être comprise entre 0 et 20.';
        }
        $erreurs = array_merge($erreurs, NoteValidation::validerEvaluation($date, $type));

        $valeurs = [
            'matiere_semestre' => is_scalar($data->matiere_semestre) ? (string) $data->matiere_semestre : '',
            'inscription' => is_scalar($data->inscription) ? (string) $data->inscription : '',
            'note' => $noteSaisie,
            'date_evaluation' => $date,
            'type_evaluation' => $type,
        ];

        if ($erreurs === [] && !$model->creer($idInscription, $idMatiereSemestre, $note, $date, $type, $idEnseignant)) {
            $erreurs[] = 'L’inscription et la matière-semestre ne correspondent pas à la même année. Rechargez le formulaire.';
        }

        if ($erreurs !== []) {
            $this->app->response()->status(422);
            $this->afficher($matieresSemestres, $matiereSelectionnee, $inscriptions, $valeurs, $erreurs);
            return;
        }

        flash('success', 'Note enregistrée.');
        $this->app->redirect('/enseignant/notes/ajouter', 303);
    }

    private function idEnseignant(): int
    {
        Auth::requireRole('ENSEIGNANT');
        $identifiant = filter_var(
            Auth::user()['id_enseignant'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($identifiant === false) {
            Auth::forbidden();
        }

        return $identifiant;
    }

    private function model(): NoteModel
    {
        $db = new PDO($this->dsn, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec('PRAGMA foreign_keys = ON');

        return new NoteModel($db);
    }

    private function lireIdentifiant(mixed $value): int|false
    {
        if (!is_scalar($value) || (string) $value === '') {
            return false;
        }

        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }

    private function chercherAffectation(array $affectations, int $id): ?array
    {
        foreach ($affectations as $affectation) {
            if ((int) $affectation['id_matiere_semestre'] === $id) {
                return $affectation;
            }
        }

        return null;
    }

    private function afficher(
        array $matieresSemestres,
        ?array $matiereSelectionnee,
        array $inscriptions,
        array $valeurs,
        array $erreurs
    ): void {
        View::page('enseignant/ajouter-note', [
            'matieresSemestres' => $matieresSemestres,
            'matiereSelectionnee' => $matiereSelectionnee,
            'inscriptions' => $inscriptions,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
        ], 'Ajouter une note');
    }
}
