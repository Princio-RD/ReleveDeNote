<?php

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class JournalModel
{
	public const FUSEAU = 'Africa/Nairobi';
	public const ACTIONS = [
		'connexion_echouee' => 'Connexion échouée',
		'archivage' => 'Archivage',
		'suppression' => 'Suppression définitive',
		'changement_role' => 'Changement de rôle',
	];

	private PDO $db;

	public function __construct(?PDO $db = null)
	{
		$this->db = $db ?? db();
		if ($this->db->query("SELECT 1 FROM sqlite_schema WHERE type = 'table' AND name = 'audit_log'")->fetchColumn() === false) {
			$this->db->exec(file_get_contents(dirname(__DIR__, 2) . '/scripts/migrations/audit-log.sql'));
		}
	}

	public function connexionEchouee(?int $compte): void
	{
		$this->enregistrer('connexion_echouee', null, $compte === null ? null : 'utilisateur', $compte);
	}

	public function supprimer(callable $operation, string $cible, int $id, ?int $acteur, bool $archiver = false): bool
	{
		return $this->transaction(function () use ($operation, $cible, $id, $acteur, $archiver): bool {
			if (!$operation()) {
				return false;
			}
			$this->enregistrer($archiver ? 'archivage' : 'suppression', $acteur, $cible, $id);
			return true;
		});
	}

	public function changementRole(int $acteur, int $cible, string $avant, string $apres): void
	{
		$this->enregistrer('changement_role', $acteur, 'utilisateur', $cible, $avant, $apres);
	}

	public function transaction(callable $operation): mixed
	{
		$this->db->exec('BEGIN IMMEDIATE');
		try {
			$resultat = $operation();
			$this->db->exec('COMMIT');
			return $resultat;
		} catch (\Throwable $erreur) {
			$this->db->exec('ROLLBACK');
			throw $erreur;
		}
	}

	private function enregistrer(string $action, ?int $acteur, ?string $cible, ?int $id, ?string $avant = null, ?string $apres = null): void
	{
		$this->db->prepare(
			'INSERT INTO audit_log (action, id_acteur, type_cible, id_cible, ancien_role, nouveau_role)
			 VALUES (?, ?, ?, ?, ?, ?)'
		)->execute([$action, $acteur, $cible, $id, $avant, $apres]);
	}

	public function page(array $filtres, int $page): array
	{
		$conditions = [];
		$parametres = [];
		if ($filtres['action'] !== '') {
			$conditions[] = 'j.action = :action';
			$parametres['action'] = $filtres['action'];
		}
		if ($filtres['utilisateur'] !== '') {
			$conditions[] = "(j.id_acteur = :utilisateur OR (j.type_cible = 'utilisateur' AND j.id_cible = :utilisateur))";
			$parametres['utilisateur'] = (int) $filtres['utilisateur'];
		}
		if ($filtres['date'] !== '') {
			$debut = new DateTimeImmutable($filtres['date'], new DateTimeZone(self::FUSEAU));
			$utc = new DateTimeZone('UTC');
			$conditions[] = 'j.date_utc >= :debut AND j.date_utc < :fin';
			$parametres['debut'] = $debut->setTimezone($utc)->format('Y-m-d H:i:s');
			$parametres['fin'] = $debut->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
		}

		$where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
		$compte = $this->db->prepare('SELECT COUNT(*) FROM audit_log j' . $where);
		$compte->execute($parametres);
		$total = (int) $compte->fetchColumn();
		$pages = max(1, (int) ceil($total / 25));
		$page = min(max(1, $page), $pages);
		$requete = $this->db->prepare(
			'SELECT j.*, a.nom_utilisateur AS acteur, c.nom_utilisateur AS compte
			 FROM audit_log j
			 LEFT JOIN utilisateur a ON a.id_utilisateur = j.id_acteur
			 LEFT JOIN utilisateur c ON c.id_utilisateur = j.id_cible AND j.type_cible = \'utilisateur\''
			. $where . ' ORDER BY j.date_utc DESC, j.id_evenement DESC LIMIT 25 OFFSET :offset'
		);
		foreach ($parametres as $cle => $valeur) {
			$requete->bindValue(':' . $cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
		}
		$requete->bindValue(':offset', ($page - 1) * 25, PDO::PARAM_INT);
		$requete->execute();
		return ['evenements' => $requete->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages];
	}
}
