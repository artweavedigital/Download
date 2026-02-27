<?php
$items      = $module::$items ?? [];
$sort       = $module::$sort ?? 'date_desc';
$categories = $this->getData(['module', $this->getUrl(0), 'categories']) ?: [];

$formatDate = static function ($timestamp): string {
    $timestamp = (int) $timestamp;
    if ($timestamp <= 0) return '';
    $date = \PHP81_BC\strftime('%d/%m/%Y', $timestamp);
    return mb_detect_encoding($date, 'UTF-8', true) ? $date : utf8_encode($date);
};

$cleanContent = static function ($html): string {
    $html = (string) $html;
    $html = preg_replace('/^\s*!\s*texte\s*->\s*/iu', '', $html);
    $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Nettoyer le Markdown : titres, gras, italique, listes, liens, code
    $html = preg_replace('/^#{1,6}\s+/mu', '', $html);
    $html = preg_replace('/\*{1,2}(.+?)\*{1,2}/u', '$1', $html);
    $html = preg_replace('/~~(.+?)~~/u', '$1', $html);
    $html = preg_replace('/`([^`]+)`/u', '$1', $html);
    $html = preg_replace('/\[([^\]]+)\]\([^)]+\)/u', '$1', $html);
    $html = preg_replace('/^[-*+>]\s+/mu', '', $html);
    $html = preg_replace('/^\d+\.\s+/mu', '', $html);
    // Nettoyer le HTML résiduel
    $html = strip_tags($html);
    $html = preg_replace('/\s+/u', ' ', $html);
    return trim((string) $html);
};

$decodeText = static function ($value): string {
    return trim(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
};
?>

<div class="row">
    <div class="col12">
        <div class="download-header">
            <?php if (!empty($items)): ?>
                <div class="download-sort-options">
                    <label for="sortSelect">Trier par :</label>
                    <select name="sort" id="sortSelect" class="download-sort-select">
                        <option value="date_desc" <?= ($sort === 'date_desc') ? 'selected' : '' ?>>Date dernière mise à jour</option>
                        <option value="title_asc"  <?= ($sort === 'title_asc')  ? 'selected' : '' ?>>Titre (A-Z)</option>
                        <option value="title_desc" <?= ($sort === 'title_desc') ? 'selected' : '' ?>>Titre (Z-A)</option>
                    </select>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        var sortSelect = document.getElementById('sortSelect');
                        if (!sortSelect) return;
                        var getCookie = function (name) {
                            var match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
                            return match ? match[2] : null;
                        };
                        var savedSort = getCookie('download_sort');
                        if (savedSort && ['date_desc', 'title_asc', 'title_desc'].indexOf(savedSort) !== -1) {
                            sortSelect.value = savedSort;
                        }
                        sortSelect.addEventListener('change', function () {
                            var selectedSort = this.value;
                            var expireDate = new Date();
                            expireDate.setDate(expireDate.getDate() + 30);
                            document.cookie = 'download_sort=' + selectedSort + '; expires=' + expireDate.toUTCString() + '; path=/';
                            var currentUrl = window.location.href.replace(/[?&]_sort=[^&]*/, '');
                            var newUrl = currentUrl.indexOf('?') === -1
                                ? currentUrl + '?_sort=' + selectedSort
                                : currentUrl + '&_sort=' + selectedSort;
                            window.location.href = newUrl;
                        });
                    });
                </script>
            <?php endif; ?>
            <h2><?= count($items) ?> ressource(s) disponible(s)</h2>
        </div>

        <?php if (empty($items)): ?>
            <div class="no-items">
                <p>Aucune ressource disponible</p>
                <p>Essayez de modifier vos filtres ou revenez plus tard.</p>
            </div>
        <?php else: ?>
            <div class="row download-grid">
                <?php foreach ($items as $itemId => $item): ?>
                    <?php
                    $itemUrl      = helper::baseUrl() . $this->getUrl(0) . '/' . $itemId;
                    $dateLabel    = $formatDate($item['versionDate'] ?? 0);

                    $categoryId    = (string)($item['category'] ?? '');
                    $categoryLabel = $categoryId !== '' ? $decodeText($categories[$categoryId] ?? $categoryId) : '';

                    $versionLabel = $decodeText($item['version'] ?? '');
                    $resType      = (string)($item['ressourceType'] ?? 'file');
                    $titleLabel   = $decodeText($item['title'] ?? '');
                    $fileVersion  = $titleLabel . ($versionLabel !== '' ? ' – v' . $versionLabel : '');

                    $summaryText = $cleanContent($item['content'] ?? '');
                    $summaryText = helper::subword($summaryText, 0, 200);

                    $thumbSrc = '';
                    if (!empty($item['thumb'])) {
                        $thumb = $this->getThumb($item['thumb']);
                        if (file_exists($thumb) === false) {
                            $this->makeThumb($item['thumb'], null, self::THUMBS_WIDTH);
                        }
                        $thumbSrc = helper::baseUrl(false) . $thumb;
                    }
                    ?>
                    <div class="col3">
                        <article class="download-card">

                            <!-- MÉTA : date — [Catégorie] — fichier–version -->
                            <div class="download-cardMeta">
                                <?php if ($dateLabel !== ''): ?>
                                    <span class="download-metaDate"><?= htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if ($categoryLabel !== ''): ?>
                                    <span class="download-cardSep">—</span>
                                    <span class="download-metaCat"><?= htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?php if ($fileVersion !== ''): ?>
                                    <span class="download-cardSep">—</span>
                                    <span class="download-metaFile download-metaType-<?= htmlspecialchars($resType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fileVersion, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>

                            <!-- IMAGE -->
                            <?php if ($thumbSrc !== ''): ?>
                                <a href="<?= $itemUrl ?>" class="download-cardThumb">
                                    <img src="<?= $thumbSrc ?>" alt="<?= htmlspecialchars(basename((string)($item['thumb'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                </a>
                            <?php else: ?>
                                <a href="<?= $itemUrl ?>" class="download-cardThumb download-cardThumbEmpty">
                                    <span>Aperçu indisponible</span>
                                </a>
                            <?php endif; ?>

                            <!-- TITRE (après l'image) + résumé + bouton -->
                            <div class="download-cardBody">
                                <h3 class="download-cardTitle">
                                    <a href="<?= $itemUrl ?>"><?= htmlspecialchars(html_entity_decode((string)($item['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></a>
                                </h3>
                                <?php if ($summaryText !== ''): ?>
                                <p class="download-cardExcerpt"><?= htmlspecialchars($summaryText, ENT_QUOTES, 'UTF-8') ?>…</p>
                                <?php endif; ?>
                                <a href="<?= $itemUrl ?>" class="button download-cardBtn">Voir la fiche</a>
                            </div>

                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($module::$pages)): ?>
                <div class="download-pagination">
                    <?= $module::$pages ?>
                </div>
            <?php endif; ?>

            <?php if ($this->getData(['module', $this->getUrl(0), 'config', 'feeds'])): ?>
                <div class="download-rss">
                    <a type="application/rss+xml" href="<?= helper::baseUrl() . $this->getUrl(0) . '/rss' ?>">
                        <img src="module/download/ressource/feed-icon-16.gif" alt="RSS">
                        <?= $this->getData(['module', $this->getUrl(0), 'config', 'feedsLabel']) ?>
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
