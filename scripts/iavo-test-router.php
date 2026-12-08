<?php

// Routeur du serveur de test local. Lancer depuis la racine du projet.
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    http_response_code(403);
    exit;
}

$baseTest = getenv('IAVO_TEST_DB');
if ($baseTest === false || !is_file($baseTest)) {
    http_response_code(500);
    exit('Base SQLite de test introuvable.');
}

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Flight::app();
$app->path(dirname(__DIR__));
$app->set('flight.views.path', dirname(__DIR__) . '/app/views');
$router = $app->router();
$dsn = 'sqlite:' . $baseTest;
\app\utils\SchemaScolarite::actualiser(new PDO($dsn));

session_name('IAVOTESTSESSID');
session_start();
$_SESSION['user'] = ['role' => 'ADMIN'];

require dirname(__DIR__) . '/app/routes/iavo.php';
$app->start();
