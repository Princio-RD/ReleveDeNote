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

    public function index(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (($_SESSION['user']['role'] ?? null) !== 'ADMIN') {
            $this->app->halt(403, 'Accès réservé à l’administration.');
            return;
        }

        $model = new NoteModel(new PDO($this->dsn));
        $this->app->render('notes/index', ['notes' => $model->lister()]);
    }
}
