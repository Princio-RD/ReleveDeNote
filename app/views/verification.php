<?php
/**
 * @var array{email: string, email_verified_at: ?string, pending_email: ?string} $profile
 * @var bool $estVerifie
 */
$adresse = $profile['pending_email'] ?? '';
if ($adresse === '' && !$estVerifie && filter_var($profile['email'], FILTER_VALIDATE_EMAIL) !== false) {
	$adresse = $profile['email'];
}
?>
<h1>Vérification de l’adresse e-mail</h1>

<?php if ($estVerifie && $profile['pending_email'] === null): ?>
	<p class="alert alert--success" role="status">Adresse actuelle vérifiée : <?= e($profile['email']) ?>.</p>
	<p>Pour la modifier, saisissez la nouvelle adresse et confirmez-la avec le lien reçu.</p>
<?php else: ?>
	<p class="alert alert--info" role="status">
		<?php if ($adresse !== ''): ?>
			Confirmez <?= e($adresse) ?> pour accéder aux autres fonctions.
		<?php else: ?>
			Saisissez une adresse e-mail valide pour accéder aux autres fonctions.
		<?php endif; ?>
	</p>
<?php endif; ?>

<?php if ($estVerifie && $profile['pending_email'] !== null): ?>
	<p>Nouvelle adresse en attente : <?= e($profile['pending_email']) ?>. L’identifiant actuel reste actif jusqu’à confirmation.</p>
<?php endif; ?>

<section class="card">
	<form method="post" action="/verification/demander">
		<?= csrf_field() ?>
		<div class="field">
			<label for="email">Adresse e-mail à vérifier</label>
			<input id="email" name="email" type="email"
				value="<?= e(old_input('email', $adresse)) ?>"
				maxlength="254" autocomplete="email" required>
		</div>
		<button class="btn" type="submit">
			<?= $adresse !== '' ? 'Envoyer ou renvoyer le lien' : 'Envoyer le lien de vérification' ?>
		</button>
	</form>
</section>

<p class="muted">L’envoi est simulé. Le lien apparaît dans le fichier local <code>app/log/email-verification.log</code>.</p>
