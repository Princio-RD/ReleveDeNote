<?php
$user = $_SESSION['user'] ?? null;
$role = is_array($user) ? ($user['role'] ?? null) : null;
$login = is_array($user) ? ($user['login'] ?? null) : null;
$nomProfil = ($user['nom_affiche'] ?? '') ?: ($login ?? 'Utilisateur');
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$isActive = static function (string $path) use ($current): bool {
	return $path === '/' ? $current === '/' : str_starts_with($current, $path);
};

$initials = 'SC';
if ($login !== null) {
	$parts = preg_split('/[.\s_-]+/u', $nomProfil) ?: [];
	$initials = mb_strtoupper(mb_substr($parts[0] ?? 'S', 0, 1) . mb_substr($parts[1] ?? 'C', 0, 1));
}

$iconPaths = [
	'/' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
	'/etudiants' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1"/><path d="M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>',
	'/classes' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 1 4 17.5z"/><path d="M4 6h13M8 10h8m-8 4h8"/>',
	'/matieres' => '<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v18H6.5A2.5 2.5 0 0 1 4 17.5z"/><path d="M8 7h8m-8 4h8m-8 4h5"/>',
	'/semestres' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18m-13 4h3m-3 4h7"/>',
	'/matieres-semestres' => '<path d="M4 4h7v7H4zM15 4h5v5h-5zM15 13h5v7h-5zM4 15h7v5H4z"/>',
	'/inscriptions' => '<path d="M8 4h12M8 10h12M8 16h12"/><path d="m3 4 1 1 2-2m-3 7 1 1 2-2m-3 7 1 1 2-2"/>',
	'/notes' => '<path d="M4 4h16v16H4z"/><path d="m8 15 2-5 2 5m-3.5-1h3m3.5-5v6m0-6h2a2 2 0 0 1 0 4h-2"/>',
	'/moyennes' => '<path d="M4 19V5m0 14h17"/><path d="m7 15 4-4 3 2 6-7"/><path d="M17 6h3v3"/>',
	'/releves' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5m-9 4h5m-5 4h5"/>',
	'/classement' => '<path d="M8 20h8m-4-4v4"/><path d="M4 4h16v11H4z"/><path d="m7 12 3-3 2 2 4-4"/>',
	'/utilisateurs' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1m2-12h5m-2.5-2.5v5"/>',
	'/admin/journal' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
	'/mon-espace' => '<path d="m3 11 9-8 9 8v9h-6v-6H9v6H3z"/>',
	'/mon-espace/notes' => '<path d="m12 3 2.6 5.3 5.9.9-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.2 5.9-.9z"/>',
	'/mon-espace/releve' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5m-9 4h5m-5 4h5"/>',
	'/mon-espace/rang' => '<path d="M4 19V5m0 14h17"/><path d="M8 16v-4m5 4V8m5 8v-7"/>',
	'/enseignant/notes/ajouter' => '<path d="M12 5v14m-7-7h14"/><circle cx="12" cy="12" r="9"/>',
];

$navGroups = [];
if ($role === 'ADMIN') {
	$navGroups = [
		['Vue générale', [['/', 'Tableau de bord']]],
		['Chaîne académique', [
			['/etudiants', 'Étudiants'],
			['/classes', 'Classes'],
			['/matieres', 'Matières'],
			['/semestres', 'Semestres'],
			['/matieres-semestres', 'Matières & coefficients'],
			['/inscriptions', 'Inscriptions'],
			['/notes', 'Notes'],
			['/moyennes', 'Moyennes'],
			['/releves', 'Relevés'],
			['/classement', 'Classement'],
		]],
		['Administration', [
			['/utilisateurs', 'Comptes et rôles'],
			['/admin/journal', 'Journal des actions'],
		]],
	];
} elseif ($role === 'ETUDIANT') {
	$navGroups = [['Mon espace', [
		['/mon-espace', 'Mon espace'],
		['/mon-espace/notes', 'Mes notes'],
		['/mon-espace/releve', 'Mon relevé'],
		['/mon-espace/rang', 'Mon rang'],
	]]];
} elseif ($role === 'ENSEIGNANT') {
	$navGroups = [['Enseignement', [
		['/enseignant/notes/ajouter', 'Ajouter une note'],
	]]];
}
?>
<!DOCTYPE html>
<html lang="<?= e($preferences['langue']) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($title ?? 'IT-University', ENT_QUOTES, 'UTF-8') ?> — Scolaris</title>
	<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
	<a class="skip-link" href="#contenu"><?= e($tr('Aller au contenu')) ?></a>
	<?php if ($role === null): ?>
		<main id="contenu" class="auth-layout">
			<div class="alert alert--info" data-etat-reseau role="status" aria-live="polite" hidden></div>
			<?php foreach (\flash_get() as $message): ?>
				<div class="alert alert--<?= e($message['type']) ?>" role="<?= $message['type'] === 'success' ? 'status' : 'alert' ?>">
					<?= e($tr($message['message'])) ?>
				</div>
			<?php endforeach; ?>
			<?= $content ?>
		</main>
	<?php else: ?>
		<div class="app-shell">
			<aside class="sidebar">
				<div class="sidebar__top">
					<a class="brand" href="<?= $role === 'ADMIN' ? '/' : ($role === 'ENSEIGNANT' ? '/enseignant/notes/ajouter' : '/mon-espace') ?>">
						<span class="brand__mark" aria-hidden="true">
							<svg viewBox="0 0 24 24" focusable="false"><path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c3.5 2.5 8.5 2.5 12 0v-5m4-2v7"/></svg>
						</span>
						<span>
							<strong>Scolaris</strong>
							<small><?= $role === 'ADMIN' ? 'IT-University' : ($role === 'ENSEIGNANT' ? 'IT-University · Enseignant' : 'IT-University · Étudiant') ?></small>
						</span>
					</a>

					<nav class="sidebar-nav" aria-label="<?= e($tr('Navigation principale')) ?>">
						<?php foreach ($navGroups as [$groupLabel, $links]): ?>
							<div class="sidebar-nav__group">
								<span class="sidebar-nav__label"><?= e($tr($groupLabel)) ?></span>
								<?php foreach ($links as [$href, $label]): ?>
									<a class="sidebar-nav__link<?= $isActive($href) ? ' is-active' : '' ?>" href="<?= e($href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>>
										<svg class="sidebar-nav__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><?= $iconPaths[$href] ?? '<circle cx="12" cy="12" r="8"/>' ?></svg>
										<span><?= e($tr($label)) ?></span>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</nav>
				</div>

				<div class="sidebar__account">
					<?php if ($role !== 'ENSEIGNANT'): ?>
						<a class="profile-link" href="/profil">
							<span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
							<span>
								<strong><?= e($nomProfil) ?></strong>
								<small><?= e((string) $role) ?></small>
							</span>
						</a>
					<?php else: ?>
						<div class="profile-link">
							<span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
							<span>
								<strong><?= e($nomProfil) ?></strong>
								<small><?= e((string) $role) ?></small>
							</span>
						</div>
					<?php endif; ?>
					<a class="sidebar-nav__link" href="/verification"><?= e($tr('Adresse e-mail')) ?></a>
					<a class="sidebar-nav__link" href="/preferences"><?= e($tr('Préférences')) ?></a>
					<form class="sidebar__logout-form" method="post" action="/logout">
						<?= csrf_field() ?>
						<button class="sidebar-nav__link sidebar-nav__logout" type="submit">
							<svg class="sidebar-nav__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
							<span><?= e($tr('Déconnexion')) ?></span>
						</button>
					</form>
				</div>
			</aside>

			<main id="contenu" class="app-main">
				<div class="alert alert--info" data-etat-reseau role="status" aria-live="polite" hidden></div>
				<?php foreach (\flash_get() as $message): ?>
					<div class="alert alert--<?= e($message['type']) ?>" role="<?= $message['type'] === 'success' ? 'status' : 'alert' ?>">
						<?= e($tr($message['message'])) ?>
					</div>
				<?php endforeach; ?>
				<?= $content ?>
			</main>
		</div>
	<?php endif; ?>
	<script src="/assets/formulaires.js" nonce="<?= e((string) Flight::get('csp_nonce')) ?>" defer></script>
</body>
</html>
