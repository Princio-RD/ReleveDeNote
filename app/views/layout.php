<?php
/**
 * Layout commun : header, menu selon le rôle, contenu, footer.
 *
 * Variables attendues :
 * - $title    : titre du document
 * - $content  : HTML de la vue de contenu (déjà rendu)
 */
$user    = $_SESSION['user'] ?? null;
$role    = is_array($user) ? ($user['role'] ?? null) : null;
$login   = is_array($user) ? ($user['login'] ?? null) : null;
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$navLinks = [];
if ($role === 'ADMIN') {
	$navLinks = [
		['/', 'Tableau de bord'],
		['/etudiants', 'Étudiants'],
		['/classes', 'Classes'],
		['/matieres', 'Matières'],
		['/semestres', 'Semestres'],
		['/matieres-semestres', 'Matières par semestre'],
		['/inscriptions', 'Inscriptions'],
		['/notes', 'Notes'],
		['/moyennes', 'Moyennes'],
		['/releves', 'Relevés'],
		['/classement', 'Classement'],
		['/utilisateurs', 'Comptes'],
		['/profil', 'Profil'],
	];
} elseif ($role === 'ETUDIANT') {
	$navLinks = [
		['/mon-espace', 'Mon espace'],
		['/mon-espace/notes', 'Mes notes'],
		['/mon-espace/releve', 'Mon relevé'],
		['/mon-espace/rang', 'Mon rang'],
		['/profil', 'Profil'],
	];
} elseif ($role === 'ENSEIGNANT') {
	$navLinks = [
		['/enseignant/notes/ajouter', 'Ajouter une note'],
	];
}

$isActive = static function (string $path) use ($current): bool {
	return $path === '/'
		? $current === '/'
		: str_starts_with($current, $path);
};
?><!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= htmlspecialchars($title ?? 'Relevé de notes', ENT_QUOTES, 'UTF-8') ?> — Relevé de notes</title>
	<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
	<a class="skip-link" href="#contenu">Aller au contenu</a>

	<header class="site-header">
		<div class="wrap site-header__inner">
			<a class="brand" href="/">Relevé de notes</a>

			<?php if ($navLinks !== []): ?>
				<nav class="nav" aria-label="Navigation principale">
					<ul class="nav__list">
						<?php foreach ($navLinks as [$href, $label]): ?>
							<li>
								<a class="nav__link" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ($role !== null): ?>
				<div class="account">
					<?php if ($login !== null): ?>
						<span class="account__login"><?= htmlspecialchars((string) $login, ENT_QUOTES, 'UTF-8') ?></span>
					<?php endif; ?>
					<span class="account__role"><?= htmlspecialchars((string) $role, ENT_QUOTES, 'UTF-8') ?></span>
					<a class="account__logout" href="/logout">Se déconnecter</a>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<main id="contenu" class="wrap main">
		<?php foreach (\flash_get() as $message): ?>
			<div class="alert alert--<?= e($message['type']) ?>" role="alert">
				<?= e($message['message']) ?>
			</div>
		<?php endforeach; ?>

		<?= $content ?>
	</main>

	<footer class="site-footer">
		<div class="wrap">
			Relevé de notes — gestion de la scolarité
		</div>
	</footer>
</body>
</html>
