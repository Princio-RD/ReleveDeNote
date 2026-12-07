<?php

namespace app\controllers;

use app\models\InscriptionModel;
use flight\Engine;
use PDO;

final class InscriptionController
{
    public function __construct(private Engine $app, private string $dsn)
    {
    }

    public function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (($_SESSION['user']['role'] ?? null) !== 'ADMIN') {
            $this->app->halt(403, 'Accès réservé à l’administration.');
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
}
