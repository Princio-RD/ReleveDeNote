<?php

use app\models\InscriptionModel;

require_once __DIR__ . '/../models/InscriptionModel.php';

$router->get('/inscriptions', function () use ($app, $dsn) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (($_SESSION['user']['role'] ?? null) !== 'ADMIN') {
        $app->halt(403, 'Accès réservé à l’administration.');
        return;
    }

    $query = $app->request()->query;
    $classe = $query->classe === null || $query->classe === ''
        ? null
        : filter_var($query->classe, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $annee = $query->annee === '' ? null : $query->annee;
    if ($classe === false || ($annee !== null && (!is_string($annee) || !preg_match('/^\d{4}-\d{4}$/D', $annee)))) {
        $app->halt(400, 'Filtres d’inscription invalides.');
        return;
    }

    $model = new InscriptionModel(new PDO($dsn));
    $app->render('inscriptions/index', [
        'inscriptions' => $model->lister($classe, $annee),
        'classes' => $model->classes(),
        'annees' => $model->annees(),
        'classeSelectionnee' => $classe,
        'anneeSelectionnee' => $annee,
    ]);
});
