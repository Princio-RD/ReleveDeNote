<?php
/**
 * @var bool $valide
 * @var string $token
 * @var string $email
 */
?>
<section class="card">
	<h1>Confirmer l’adresse e-mail</h1>
	<?php if ($valide): ?>
		<p>Confirmer l’adresse <?= e($email) ?> comme identifiant de connexion ?</p>
		<form method="post" action="/verifier-email">
			<?= csrf_field() ?>
			<input type="hidden" name="token" value="<?= e($token) ?>">
			<button class="btn" type="submit">Confirmer mon adresse</button>
		</form>
	<?php else: ?>
		<p class="alert alert--error" role="alert">Ce lien est invalide, expiré ou a déjà été utilisé.</p>
		<a class="btn" href="<?= \app\config\Auth::check() ? '/verification' : '/login' ?>">Continuer</a>
	<?php endif; ?>
</section>
