<?php
$postPath = ['module', $this->getUrl(0), 'posts', $this->getUrl(1)];
$post = $this->getData($postPath) ?: [];

$thumbPath = '';
if (!empty($post['thumb'])) {
    $thumbPath = $this->getThumb($post['thumb']);
    if (file_exists($thumbPath) === false) {
        $this->makeThumb($post['thumb'], null, self::THUMBS_WIDTH);
    }
}

$authorLabel = html_entity_decode((string)($post['author'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$licenseKey  = (string)($post['license'] ?? 'none');
$licenseLabel = $module::$licenses[$licenseKey] ?? ($module::$licenses['none'] ?? 'Non définie');

/* ── Convertisseur Markdown → HTML (minimal, sans dépendance) ── */
function dlMarkdownToHtml(string $text): string {
    // Nettoyer le préfixe legacy Zwii
    $text = preg_replace('/^\s*!\s*texte\s*->\s*/iu', '', $text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Détecter si le contenu est déjà du HTML (anciens articles TinyMCE)
    if (preg_match('/<(p|div|h[1-6]|ul|ol|li|br|strong|em|a)\b/i', $text)) {
        return $text;
    }

    $lines   = explode("\n", $text);
    $html    = '';
    $inList  = false;
    $inCode  = false;
    $codeBuffer = '';

    foreach ($lines as $line) {
        $raw = rtrim($line);

        // Bloc de code ```
        if (strpos($raw, '```') === 0) {
            if (!$inCode) {
                $inCode = true;
                $codeBuffer = '';
            } else {
                $html .= '<pre><code>' . htmlspecialchars($codeBuffer, ENT_QUOTES, 'UTF-8') . '</code></pre>' . "\n";
                $inCode = false;
                $codeBuffer = '';
            }
            continue;
        }
        if ($inCode) {
            $codeBuffer .= $raw . "\n";
            continue;
        }

        // Fermer liste si ligne vide ou non-liste
        $isList = preg_match('/^(\s*[-*+]|\s*\d+\.) /', $raw);
        if ($inList && !$isList) {
            $html .= "</ul>\n";
            $inList = false;
        }

        // Ligne vide
        if ($raw === '') {
            continue;
        }

        // Titres
        if (preg_match('/^(#{1,6})\s+(.+)$/', $raw, $m)) {
            $lvl = min(strlen($m[1]) + 1, 6); // h2-h6 sous l'h1 du titre de page
            $html .= "<h{$lvl}>" . dlMdInline($m[2]) . "</h{$lvl}>\n";
            continue;
        }

        // Ligne horizontale
        if (preg_match('/^[-*_]{3,}$/', $raw)) {
            $html .= "<hr>\n";
            continue;
        }

        // Blockquote
        if (preg_match('/^>\s*(.*)$/', $raw, $m)) {
            $html .= '<blockquote>' . dlMdInline($m[1]) . "</blockquote>\n";
            continue;
        }

        // Liste non ordonnée
        if ($isList && preg_match('/^\s*[-*+]\s+(.+)$/', $raw, $m)) {
            if (!$inList) { $html .= "<ul>\n"; $inList = true; }
            $html .= '<li>' . dlMdInline($m[1]) . "</li>\n";
            continue;
        }

        // Liste ordonnée
        if ($isList && preg_match('/^\s*\d+\.\s+(.+)$/', $raw, $m)) {
            if (!$inList) { $html .= "<ol>\n"; $inList = true; }
            $html .= '<li>' . dlMdInline($m[1]) . "</li>\n";
            continue;
        }

        // Paragraphe
        $html .= '<p>' . dlMdInline($raw) . "</p>\n";
    }

    if ($inList) $html .= "</ul>\n";
    if ($inCode) $html .= '<pre><code>' . htmlspecialchars($codeBuffer, ENT_QUOTES, 'UTF-8') . '</code></pre>' . "\n";

    return $html;
}

function dlMdInline(string $text): string {
    // Échapper d'abord
    $t = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    // Code inline `...`
    $t = preg_replace('/`([^`]+)`/', '<code>$1</code>', $t);
    // Gras **...**
    $t = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t);
    // Italique *...*
    $t = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $t);
    // Barré ~~...~~
    $t = preg_replace('/~~(.+?)~~/', '<del>$1</del>', $t);
    // Lien [texte](url)
    $t = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $t);
    // Saut de ligne  (2 espaces fin de ligne)
    $t = preg_replace('/  $/', '<br>', $t);
    return $t;
}

$contentHtml = dlMarkdownToHtml((string)($post['content'] ?? ''));
?>

<div class="row">
	<div class="col3 itemInfo">

		<!-- IMAGE -->
		<?php if (!empty($thumbPath)): ?>
		<div class="itemInfo-thumb">
			<img class="downloadItemPicture" src="<?php echo helper::baseUrl(false) . $thumbPath; ?>" alt="<?php echo htmlspecialchars(basename($thumbPath), ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
		</div>
		<?php endif; ?>

		<!-- VERSION -->
		<?php if (!empty($post['version'])): ?>
		<div class="itemInfo-row">
			<span class="itemInfo-label">Version</span>
			<span class="itemInfo-value">n°<?php echo htmlspecialchars((string)$post['version'], ENT_QUOTES, 'UTF-8'); ?></span>
		</div>
		<?php endif; ?>

		<!-- DATE -->
		<?php if (!empty($post['versionDate'])): ?>
		<div class="itemInfo-row">
			<span class="itemInfo-label">Date</span>
			<span class="itemInfo-value"><?php
				echo mb_detect_encoding(\PHP81_BC\strftime('%d %B %Y', (int)$post['versionDate']), 'UTF-8', true)
					? \PHP81_BC\strftime('%d %B %Y', (int)$post['versionDate'])
					: utf8_encode(\PHP81_BC\strftime('%d %B %Y', (int)$post['versionDate']));
			?></span>
		</div>
		<?php endif; ?>

		<!-- AUTEUR -->
		<div class="itemInfo-row">
			<span class="itemInfo-label">Auteur</span>
			<span class="itemInfo-value"><?php echo $authorLabel ?: '—'; ?></span>
		</div>

		<!-- LICENCE -->
		<div class="itemInfo-row">
			<span class="itemInfo-label">Licence</span>
			<span class="itemInfo-value"><?php echo htmlspecialchars($licenseLabel, ENT_QUOTES, 'UTF-8'); ?></span>
		</div>

		<!-- TÉLÉCHARGEMENTS -->
		<?php if (!empty($post['file'])): ?>
		<div class="itemInfo-row">
			<span class="itemInfo-label">Téléchargements</span>
			<span class="itemInfo-value itemInfo-stat" id="downloadStats"><?php echo (int) $module::$statSum; ?></span>
		</div>
		<?php endif; ?>

		<!-- BOUTON TÉLÉCHARGER -->
		<?php if (($post['ressourceType'] ?? 'file') !== 'content'): ?>
		<div class="itemInfo-btn">
			<?php
			$href   = '';
			$target = '_self';
			switch ($post['ressourceType']) {
				case 'url':
					$href   = (string)($post['url'] ?? '');
					$target = '_blank';
					break;
				case 'file':
				default:
					$href   = helper::baseUrl() . $this->getUrl(0) . '/downloadFile/' . $this->getUrl(1);
					$target = '_self';
					break;
			}
			echo template::button('downloadItemFile', [
				'href'   => $href,
				'value'  => 'Télécharger',
				'target' => $target
			]);
			?>
		</div>
		<?php endif; ?>

	</div>

	<div class="col9">
		<div class="row">
			<div class="col12 itemContent">
				<?php echo $contentHtml; ?>
			</div>
		</div>
		<div class="row verticalAlignMiddle">
			<div class="col12 downloadDate">
				<?php echo $module::$itemSignature . ' - '; ?>
				<i class="far fa-calendar-alt"></i>
				<?php
				$date = mb_detect_encoding(\PHP81_BC\strftime('%d %B %Y', (int)($post['versionDate'] ?? 0)), 'UTF-8', true)
					? \PHP81_BC\strftime('%d %B %Y', (int)($post['versionDate'] ?? 0))
					: utf8_encode(\PHP81_BC\strftime('%d %B %Y', (int)($post['versionDate'] ?? 0)));
				$heure = mb_detect_encoding(\PHP81_BC\strftime('%H:%M', (int)($post['versionDate'] ?? 0)), 'UTF-8', true)
					? \PHP81_BC\strftime('%H:%M', (int)($post['versionDate'] ?? 0))
					: utf8_encode(\PHP81_BC\strftime('%H:%M', (int)($post['versionDate'] ?? 0)));
				echo $date . ' à ' . $heure;
				?>

				<?php if (
					$this->getUser('password') === $this->getInput('ZWII_USER_PASSWORD')
					and (
						(
							$this->getData(array_merge($postPath, ['editConsent'])) === $module::EDIT_OWNER
							and (
								$this->getData(array_merge($postPath, ['userId'])) === $this->getUser('id')
								or $this->getUser('role') === self::ROLE_ADMIN
							)
						)
						or (
							(
								$this->getData(array_merge($postPath, ['editConsent'])) === self::ROLE_ADMIN
								or $this->getData(array_merge($postPath, ['editConsent'])) === self::ROLE_MODERATOR
							)
							and $this->getUser('role') >= $this->getData(array_merge($postPath, ['editConsent']))
						)
						or (
							$this->getData(array_merge($postPath, ['editConsent'])) === $module::EDIT_ALL
							and $this->getUser('role') >= $module::$actions['config']
						)
					)
				): ?>
					<a href="<?php echo helper::baseUrl() . $this->getUrl(0) . '/edit/' . $this->getUrl(1); ?>">
						<?php echo template::ico('pencil'); ?> Éditer
					</a>
				<?php endif; ?>

				<?php if ($this->getData(['module', $this->getUrl(0), 'config', 'feeds'])): ?>
					<div id="rssFeed">
						<a type="application/rss+xml" href="<?php echo helper::baseUrl() . $this->getUrl(0) . '/rss'; ?> ">
							<img src="module/download/ressource/feed-icon-16.gif" alt="RSS" />
							<?php echo '<p>' . $this->getData(['module', $this->getUrl(0), 'config', 'feedsLabel']) . '</p>'; ?>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<div class="row">
	<div class="col9">
		<?php if ($this->getData(array_merge($postPath, ['commentClose']))): ?>
			<p>Cet item ne reçoit pas de commentaire.</p>
		<?php else: ?>
			<h3 id="comment">
				<?php $commentsNb = $module::$nbCommentsApproved; ?>
				<?php $s = $commentsNb === 1 ? '' : 's'; ?>
				<?php echo $commentsNb > 0 ? $commentsNb . ' commentaire' . $s : 'Pas encore de commentaire'; ?>
			</h3>
			<?php echo template::formOpen('downloadItemForm'); ?>
			<?php echo template::text('downloadItemCommentShow', [
				'placeholder' => 'Rédiger un commentaire...',
				'readonly'    => true
			]); ?>
			<div id="downloadItemCommentWrapper" class="displayNone">
				<?php if ($this->getUser('password') === $this->getInput('ZWII_USER_PASSWORD')): ?>
					<?php echo template::text('downloadItemUserName', [
						'label'    => 'Nom',
						'readonly' => true,
						'value'    => $module::$editCommentSignature
					]); ?>
					<?php echo template::hidden('downloadItemUserId', [
						'value' => $this->getUser('id')
					]); ?>
				<?php else: ?>
					<div class="row">
						<div class="col9">
							<?php echo template::text('downloadItemAuthor', ['label' => 'Nom']); ?>
						</div>
						<div class="col1 textAlignCenter verticalAlignBottom">
							<div id="downloadItemOr">Ou</div>
						</div>
						<div class="col2 verticalAlignBottom">
							<?php echo template::button('downloadItemLogin', [
								'href'  => helper::baseUrl() . 'user/login/' . str_replace('/', '_', $this->getUrl()) . '__comment',
								'value' => 'Connexion'
							]); ?>
						</div>
					</div>
				<?php endif; ?>

				<?php echo template::textarea('downloadItemContent', [
					'label'     => 'Commentaire avec maximum ' . $this->getData(array_merge($postPath, ['commentMaxlength'])) . ' caractères',
					'class'     => 'editorWysiwygComment',
					'noDirty'   => true,
					'maxlength' => $this->getData(array_merge($postPath, ['commentMaxlength']))
				]); ?>
				<div id="downloadItemContentAlarm"> </div>

				<?php if ($this->getUser('password') !== $this->getInput('ZWII_USER_PASSWORD')): ?>
					<div class="row">
						<div class="col12">
							<?php echo template::captcha('downloadItemCaptcha', [
								'limit' => $this->getData(['config', 'connect', 'captchaStrong']),
								'type'  => $this->getData(['config', 'connect', 'captchaType'])
							]); ?>
						</div>
					</div>
				<?php endif; ?>

				<div class="row">
					<div class="col2 offset8">
						<?php echo template::button('downloadItemCommentHide', [
							'class' => 'buttonGrey',
							'value' => 'Annuler'
						]); ?>
					</div>
					<div class="col2">
						<?php echo template::submit('downloadItemSubmit', [
							'value' => 'Envoyer',
							'ico'   => ''
						]); ?>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<div class="row">
			<div class="col12">
				<?php foreach ($module::$comments as $commentId => $comment): ?>
					<div class="block">
						<h4>
							<?php echo $module::$commentsSignature[$commentId]; ?> —
							<?php echo mb_detect_encoding(\PHP81_BC\strftime('%d %B %Y - %H:%M', (int)$comment['createdOn']), 'UTF-8', true)
								? \PHP81_BC\strftime('%d %B %Y - %H:%M', (int)$comment['createdOn'])
								: utf8_encode(\PHP81_BC\strftime('%d %B %Y - %H:%M', (int)$comment['createdOn'])); ?>
						</h4>
						<div class="downloadCommentContent"><?php echo $comment['content']; ?></div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</div>
<?php echo $module::$pages; ?>
