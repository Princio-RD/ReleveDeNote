<?php

namespace app\controllers;

use app\models\NoteModel;
use flight\Engine;
use PDO;

final class NoteController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    private function autoriserAdmin(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (($_SESSION['user']['role'] ?? null) !== 'ADMIN') {
            $this->app->halt(403, 'Accès réservé à l’administration.');
            return false;
        }
        return true;
    }

    public function index(): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }
        $model = new NoteModel(new PDO($this->dsn));
        $this->app->render('notes/index', ['notes' => $model->lister()]);
    }

    public function formulaire(): void
    {
        if ($this->autoriserAdmin()) {
            $this->afficherFormulaire(new NoteModel(new PDO($this->dsn)));
        }
    }

    public function creer(): void
    {
        $this->enregistrer(null);
    }

    public function formulaireModification(string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }
        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        $model = new NoteModel(new PDO($this->dsn));
        $note = $id === false ? null : $model->trouver($id);
        if ($note === null) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $this->afficherFormulaire($model, array_map('strval', $note), [], true);
    }

    public function modifier(string $identifiant): void
    {
        $this->enregistrer($identifiant);
    }

    public function confirmerSuppression(string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        $model = new NoteModel(new PDO($this->dsn));
        $note = $id === false ? null : $model->trouver($id);
        if ($note === null) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        $this->app->render('notes/supprimer', [
            'note' => $note,
            'csrf' => $_SESSION['csrf_note'],
        ]);
    }

    public function supprimer(string $identifiant): void
    {
        if (!$this->autoriserAdmin() || !$this->verifierJeton($this->app->request()->data->csrf)) {
            return;
        }

        $id = filter_var($identifiant, FILTER_VALIDATE_INT);
        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        if ($id === false || !$model->supprimer($id)) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }

        $this->app->redirect('/notes', 303);
    }

    private function verifierJeton(mixed $jetonRecu): bool
    {
        $jeton = $_SESSION['csrf_note'] ?? '';
        if ($jeton === '' || !is_string($jetonRecu) || !hash_equals($jeton, $jetonRecu)) {
            $this->app->halt(403, 'Formulaire expiré. Ouvrez-le à nouveau.');
            return false;
        }
        return true;
    }

    private function enregistrer(?string $identifiant): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->verifierJeton($data->csrf)) {
            return;
        }

        $valeurs = [];
        foreach (['inscription', 'matiere_semestre', 'note', 'date_evaluation', 'type_evaluation'] as $champ) {
            $valeurs[$champ] = is_string($data->$champ) ? trim($data->$champ) : '';
        }

        $options = ['options' => ['min_range' => 1]];
        $inscription = filter_var($valeurs['inscription'], FILTER_VALIDATE_INT, $options);
        $matiereSemestre = filter_var($valeurs['matiere_semestre'], FILTER_VALIDATE_INT, $options);
        $note = filter_var(str_replace(',', '.', $valeurs['note']), FILTER_VALIDATE_FLOAT);
        $date = $valeurs['date_evaluation'];
        $type = $valeurs['type_evaluation'];

        $erreurs = [];
        if ($inscription === false || $matiereSemestre === false) {
            $erreurs[] = 'Sélectionnez une inscription et une matière-semestre.';
        }
        if ($note === false || !is_finite($note) || $note < 0 || $note > 20) {
            $erreurs[] = 'La note doit être comprise entre 0 et 20.';
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parties)
            || !checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1])) {
            $erreurs[] = 'Saisissez une date d’évaluation valide.';
        }
        if ($type === '') {
            $erreurs[] = 'Saisissez un type d’évaluation.';
        }

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new NoteModel($db);
        $id = $identifiant === null ? null : filter_var($identifiant, FILTER_VALIDATE_INT);
        if ($id === false || ($id !== null && $model->trouver($id) === null)) {
            $this->app->halt(404, 'Note introuvable.');
            return;
        }
        if ($erreurs === []) {
            $enregistree = $id === null
                ? $model->creer($inscription, $matiereSemestre, $note, $date, $type)
                : $model->modifier($id, $inscription, $matiereSemestre, $note, $date, $type);
            if (!$enregistree) {
                if ($id !== null && $model->trouver($id) === null) {
                    $this->app->halt(404, 'Note introuvable.');
                    return;
                }
                $erreurs[] = 'Choisissez une inscription et une matière-semestre existantes de la même année académique.';
            }
        }

        if ($erreurs !== []) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($model, $valeurs, $erreurs, $id !== null);
            return;
        }

        $this->app->redirect('/notes', 303);
    }

    private function afficherFormulaire(
        NoteModel $model, array $valeurs = [], array $erreurs = [], bool $modification = false
    ): void
    {
        $_SESSION['csrf_note'] ??= bin2hex(random_bytes(32));
        $this->app->render('notes/creer', [
            'inscriptions' => $model->inscriptions(),
            'matieresSemestres' => $model->matieresSemestres(),
            'csrf' => $_SESSION['csrf_note'],
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'titre' => $modification ? 'Modifier la note' : 'Ajouter une note',
        ]);
    }
}
