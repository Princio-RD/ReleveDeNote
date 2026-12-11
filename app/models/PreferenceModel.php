<?php

declare(strict_types=1);

namespace app\models;

final class PreferenceModel extends Model
{
	public const DEFAUT = ['langue' => 'fr', 'notifications' => true];
	public const LANGUES = ['fr' => 'Français', 'en' => 'English'];

	public function pourUtilisateur(int $id): array
	{
		$requete = $this->pdo->prepare('SELECT langue, notifications FROM preference_utilisateur WHERE id_utilisateur = ?');
		$requete->execute([$id]);
		$ligne = $requete->fetch();
		return $ligne === false ? self::DEFAUT : ['langue' => $ligne['langue'], 'notifications' => (bool) $ligne['notifications']];
	}

	public function enregistrer(int $id, string $langue, bool $notifications): void
	{
		$this->pdo->prepare(
			'INSERT INTO preference_utilisateur (id_utilisateur, langue, notifications) VALUES (?, ?, ?)
			 ON CONFLICT (id_utilisateur) DO UPDATE SET langue = excluded.langue, notifications = excluded.notifications'
		)->execute([$id, $langue, (int) $notifications]);
	}
}
