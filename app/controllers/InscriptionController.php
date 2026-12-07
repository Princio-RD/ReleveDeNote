<?php

namespace app\controllers;

use app\models\InscriptionModel;
use flight\Engine;
use PDO;
use PDOException;

final class InscriptionController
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

        $query = $this->app->request()->query;
        $classe = $query->classe === null || $query->classe === ''
            ? null
            : filter_var($query->classe, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $annee = $query->annee === '' ? null : $query->annee;
        if ($classe === false || ($annee !== null && (!is_string($annee) || !preg_match('/^\d{4}-\d{4}$/D', $annee)))) {
            $this->app->halt(400, 'Filtres d’inscription invalides.');
            return;
        }

        $model = new InscriptionModel(new PDO($this->dsn));
        $this->app->render('inscriptions/index', [
            'inscriptions' => $model->lister($classe, $annee),
            'classes' => $model->classes(),
            'annees' => $model->annees(),
            'classeSelectionnee' => $classe,
            'anneeSelectionnee' => $annee,
        ]);
    }

    public function formulaire(): void
    {
        if ($this->autoriserAdmin()) {
            $this->afficherFormulaire(new InscriptionModel(new PDO($this->dsn)));
        }
    }

    public function creer(): void
    {
        if (!$this->autoriserAdmin()) {
            return;
        }

        $data = $this->app->request()->data;
        $jeton = $_SESSION['csrf_inscription'] ?? '';
        if ($jeton === '' || !is_string($data->csrf) || !hash_equals($jeton, $data->csrf)) {
            $this->app->halt(403, 'Formulaire expiré. Ouvrez-le à nouveau.');
            return;
        }

        $options = ['options' => ['min_range' => 1]];
        $etudiant = filter_var($data->etudiant, FILTER_VALIDATE_INT, $options);
        $classe = filter_var($data->classe, FILTER_VALIDATE_INT, $options);
        $annee = is_string($data->annee) ? trim($data->annee) : '';

        $db = new PDO($this->dsn);
        $db->exec('PRAGMA foreign_keys = ON');
        $model = new InscriptionModel($db);
        $erreur = null;
        if ($etudiant === false || $classe === false || !preg_match('/^\d{4}-\d{4}$/D', $annee)
            || (int) substr($annee, 5) !== (int) substr($annee, 0, 4) + 1) {
            $erreur = 'Sélectionnez un étudiant, une classe et deux années consécutives au format AAAA-AAAA.';
        } else {
            try {
                if (!$model->creer($etudiant, $classe, $annee)) {
                    $erreur = 'Cet étudiant est déjà inscrit pour cette année académique.';
                }
            } catch (PDOException $exception) {
                if (($exception->errorInfo[2] ?? '') !== 'FOREIGN KEY constraint failed') {
                    throw $exception;
                }
                $erreur = 'L’étudiant ou la classe sélectionnée n’existe plus.';
            }
        }

        if ($erreur !== null) {
            $this->app->response()->status(422);
            $this->afficherFormulaire($model, $erreur, $etudiant ?: null, $classe ?: null, $annee);
            return;
        }

        $this->app->redirect('/inscriptions', 303);
    }

    private function afficherFormulaire(
        InscriptionModel $model,
        ?string $erreur = null,
        ?int $etudiantSelectionne = null,
        ?int $classeSelectionnee = null,
        string $annee = ''
    ): void {
        $_SESSION['csrf_inscription'] ??= bin2hex(random_bytes(32));
        $this->app->render('inscriptions/creer', [
            'etudiants' => $model->etudiants(),
            'classes' => $model->classes(),
            'csrf' => $_SESSION['csrf_inscription'],
            'erreur' => $erreur,
            'etudiantSelectionne' => $etudiantSelectionne,
            'classeSelectionnee' => $classeSelectionnee,
            'annee' => $annee,
        ]);
    }
}
