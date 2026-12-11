<?php

declare(strict_types=1);

namespace app\utils;

use PDO;

final class SchemaScolarite
{
	public static function actualiser(PDO $db): void
	{
		$colonnes = $db->query('PRAGMA table_info(note)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$colonnesClasse = $db->query('PRAGMA table_info(classe)')->fetchAll(PDO::FETCH_COLUMN, 1);
		if ($colonnes === []) {
			return;
		}
		$colonnesUtilisateur = $db->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_COLUMN, 1);
		$ajoutsUtilisateur = [
			'email' => "TEXT NOT NULL DEFAULT ''",
			'nom_affiche' => "TEXT NOT NULL DEFAULT ''",
			'email_verified_at' => 'TEXT',
			'pending_email' => 'TEXT',
			'email_verification_token_hash' => 'TEXT',
			'email_verification_expires_at' => 'INTEGER',
			'email_verification_last_sent_at' => 'INTEGER',
		];
		$ancienProfil = $db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'profil_utilisateur'")->fetchColumn();
		$historiqueExiste = $db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'historique_inscription'")->fetchColumn();
		$preferencesExistent = $db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'preference_utilisateur'")->fetchColumn();
		if (in_array('deleted_at', $colonnes, true) && in_array('coefficient_saisi', $colonnes, true)
			&& in_array('statut', $colonnesInscription, true)
			&& in_array('date_creation', $colonnesInscription, true)
			&& in_array('nbr_etudiant', $colonnesClasse, true)
			&& array_diff(array_keys($ajoutsUtilisateur), $colonnesUtilisateur) === []
			&& $ancienProfil === false && $historiqueExiste !== false && $preferencesExistent !== false
			&& $db->query('SELECT 1 FROM inscription WHERE date_creation IS NULL LIMIT 1')->fetchColumn() === false) {
			return;
		}

		$db->exec('PRAGMA busy_timeout = 3000');
		$db->exec('BEGIN IMMEDIATE');
		try {
			$db->exec(file_get_contents(dirname(__DIR__, 2) . '/scripts/migrations/preferences-utilisateur.sql'));
			$colonnes = $db->query('PRAGMA table_info(note)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('deleted_at', $colonnes, true)) {
				$db->exec('ALTER TABLE note ADD COLUMN deleted_at TEXT');
			}
			if (!in_array('coefficient_saisi', $colonnes, true)) {
				$db->exec('ALTER TABLE note ADD COLUMN coefficient_saisi REAL CHECK (coefficient_saisi > 0)');
				$db->exec('UPDATE note SET coefficient_saisi = (
					SELECT coefficient FROM matiere_semestre WHERE id_matiere_semestre = note.id_matiere_semestre
				)');
			}
			$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('statut', $colonnesInscription, true)) {
				$db->exec("ALTER TABLE inscription ADD COLUMN statut TEXT NOT NULL DEFAULT 'validee'
					CHECK (statut IN ('brouillon', 'validee', 'cloturee', 'annulee'))");
			}
			$colonnesInscription = $db->query('PRAGMA table_info(inscription)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('date_creation', $colonnesInscription, true)) {
				$db->exec('ALTER TABLE inscription ADD COLUMN date_creation TEXT');
			}
			$db->exec('UPDATE inscription SET date_creation = CURRENT_TIMESTAMP WHERE date_creation IS NULL');
			$colonnesClasse = $db->query('PRAGMA table_info(classe)')->fetchAll(PDO::FETCH_COLUMN, 1);
			if (!in_array('nbr_etudiant', $colonnesClasse, true)) {
				$db->exec('ALTER TABLE classe ADD COLUMN nbr_etudiant INTEGER CHECK (nbr_etudiant >= 0)');
			}
			$colonnesUtilisateur = $db->query('PRAGMA table_info(utilisateur)')->fetchAll(PDO::FETCH_COLUMN, 1);
			foreach ($ajoutsUtilisateur as $nom => $definition) {
				if (!in_array($nom, $colonnesUtilisateur, true)) {
					$db->exec('ALTER TABLE utilisateur ADD COLUMN ' . $nom . ' ' . $definition);
				}
			}

			if ($db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'profil_utilisateur'")->fetchColumn() !== false) {
				$db->exec("UPDATE utilisateur AS u
					SET email = COALESCE(NULLIF(u.email, ''), p.email),
					    nom_affiche = COALESCE(NULLIF(u.nom_affiche, ''), p.nom_affiche)
					FROM profil_utilisateur p WHERE p.id_utilisateur = u.id_utilisateur");
				$db->exec('DROP TABLE profil_utilisateur');
			}
			$db->exec("CREATE TABLE IF NOT EXISTS historique_inscription (
				id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
				id_inscription INTEGER NOT NULL,
				ancien_statut TEXT CHECK (ancien_statut IS NULL OR ancien_statut IN ('brouillon', 'validee', 'cloturee', 'annulee')),
				nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('brouillon', 'validee', 'cloturee', 'annulee')),
				moyenne REAL CHECK (moyenne IS NULL OR moyenne BETWEEN 0 AND 20),
				id_utilisateur INTEGER,
				date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
				FOREIGN KEY (id_inscription) REFERENCES inscription(id_inscription) ON DELETE CASCADE,
				FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
			)");
			$db->exec('CREATE INDEX IF NOT EXISTS idx_historique_inscription_date
				ON historique_inscription (id_inscription, date_changement, id_historique)');
			$db->exec("UPDATE utilisateur SET email = lower(nom_utilisateur)
				WHERE email = '' AND email_verified_at IS NOT NULL AND instr(nom_utilisateur, '@') > 1");
			$db->exec('COMMIT');
		} catch (\Throwable $exception) {
			$db->exec('ROLLBACK');
			throw $exception;
		}
	}
}
