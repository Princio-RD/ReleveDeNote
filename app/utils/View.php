<?php

namespace app\utils;

use app\config\Auth;
use app\models\PreferenceModel;
use Flight;

/**
 * Rendu des pages avec le layout commun.
 *
 * Les vues de contenu (app/views/*.php) ne contiennent que le HTML de la page ;
 * le header, le menu selon le rôle et le footer viennent de app/views/layout.php.
 *
 * Exemple : View::page('home', [], 'Tableau de bord');
 */
class View
{
	/**
	 * Affiche une vue dans le layout commun.
	 *
	 * @param string               $view  Chemin de la vue, sans extension (ex: 'errors/404')
	 * @param array<string, mixed> $data  Variables transmises à la vue et au layout
	 * @param string               $title Titre de l'onglet du navigateur
	 */
	public static function page(string $view, array $data = [], string $title = 'Relevé de notes'): void
	{
		$app = Flight::app();
		$id = Auth::id();
		$preferences = $id === null ? PreferenceModel::DEFAUT : (new PreferenceModel())->pourUtilisateur($id);
		$traductions = $preferences['langue'] === 'en' ? require dirname(__DIR__) . '/lang/en.php' : [];
		$tr = static fn (string $texte): string => $traductions[$texte] ?? $texte;
		$data['preferences'] = $preferences;
		$data['tr'] = $tr;

		ob_start();
		$app->render($view, $data);
		$content = ob_get_clean();
		unset($_SESSION['old_input']);

		$app->render('layout', array_merge($data, [
			'title'   => $tr($title),
			'content' => $content,
		]));
	}
}
