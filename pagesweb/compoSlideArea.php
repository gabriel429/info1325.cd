<!-- Slider Area -->

<?php
try {
    require_once __DIR__ . '/../configUrl.php';
    require_once __DIR__ . '/../defConstLiens.php';
    require_once $dateDbConnect;
    require_once __DIR__ . '/actualites_helper.php';

    ensure_actualites_schema($pdo);

    $featuredStmt = $pdo->query("
        SELECT *
        FROM actualites
        WHERE statut = 'publie' AND a_la_une = 1
        ORDER BY date_pub DESC, id DESC
        LIMIT 3
    ");
    $featuredNews = $featuredStmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($featuredNews) < 3) {
        $excludeIds = array_map(static function ($row) {
            return (int)$row['id'];
        }, $featuredNews);
        $limit = 3 - count($featuredNews);
        $sql = "
            SELECT *
            FROM actualites
            WHERE statut = 'publie'
        ";

        if (!empty($excludeIds)) {
            $sql .= ' AND id NOT IN (' . implode(',', $excludeIds) . ')';
        }

        $sql .= " ORDER BY date_pub DESC, id DESC LIMIT " . (int)$limit;
        $featuredNews = array_merge($featuredNews, $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    }

    $teaserStmt = $pdo->query("
        SELECT *
        FROM actualites
        WHERE statut = 'publie'
        ORDER BY a_la_une DESC, date_pub DESC, id DESC
        LIMIT 3
    ");
    $heroTeasers = $teaserStmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query('SELECT * FROM slides WHERE active = 1 ORDER BY `position` ASC');
    $manualSlides = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $featuredNews = [];
    $heroTeasers = [];
    $manualSlides = [];
}

if (!function_exists('slideImagePath')) {
    function slideImagePath(array $row, int $pos): string
    {
        if (!empty($row['image'])) {
            return IMG_DIR . 'slider/' . rawurlencode($row['image']);
        }

        $candidates = ["slider{$pos}.jpg", "slider{$pos}.png", "slider{$pos}.jpeg", "slider{$pos}.webp", "slider{$pos}.gif", "slider.jpg", "slider.png"];
        foreach ($candidates as $candidate) {
            if (file_exists(__DIR__ . '/../img/' . $candidate)) {
                return IMG_DIR . $candidate;
            }
        }

        return IMG_DIR . 'banner3.png';
    }
}

if (!function_exists('renderHeroTeasers')) {
    function renderHeroTeasers(array $heroTeasers, ?array $activeNews = null): void
    {
        if (empty($heroTeasers)) {
            return;
        }
        ?>
        <div class="hero-teaser-strip" aria-label="Actualités mises en avant">
            <?php foreach ($heroTeasers as $teaserIndex => $teaser): ?>
                <?php
                $teaserText = actualite_summary($teaser, 96);
                if ($teaserText === '') {
                    $teaserText = (string)($teaser['titre'] ?? '');
                }
                $activeId = (int)($activeNews['id'] ?? 0);
                $teaserIsActive = $activeId > 0
                    ? (int)($teaser['id'] ?? 0) === $activeId
                    : $teaserIndex === 0;
                ?>
                <a class="hero-teaser <?= $teaserIsActive ? 'is-active' : '' ?>" href="<?= htmlspecialchars(actualite_url($teaser), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <span><?= htmlspecialchars($teaserText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
    }
}

?>

<section class="slider">
    <div class="hero-slider">
        <?php if (!empty($featuredNews) || !empty($manualSlides)): ?>
            <?php foreach ($featuredNews as $news): $featuredImage = actualite_image_url($news['imgMise'] ?? null); ?>
                <div class="single-slider featured-news-slide has-hero-teasers">
                    <div class="slide-backdrop" style="background-image:url('<?= htmlspecialchars($featuredImage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>')" aria-hidden="true"></div>
                    <img class="slide-image" src="<?= htmlspecialchars($featuredImage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="" aria-hidden="true" decoding="async">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-7">
                                <div class="text hero-slide-copy">
                                    <span class="hero-slide-eyebrow">Actualité à la une</span>
                                    <h2 class="slide-title"><?= htmlspecialchars($news['titre']) ?></h2>
                                    <div class="hero-slide-meta"><?= htmlspecialchars(actualite_published_label($news['date_pub'] ?? null)) ?></div>
                                    <p class="hero-slide-summary"><?= htmlspecialchars(actualite_summary($news, 170)) ?></p>
                                    <div class="button hero-slide-actions">
                                        <a href="<?= htmlspecialchars(actualite_url($news)) ?>" class="btn">En savoir plus</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php renderHeroTeasers($heroTeasers, $news); ?>
                </div>
            <?php endforeach; ?>

            <?php foreach ($manualSlides as $slide): $img = slideImagePath($slide, (int)($slide['position'] ?? 1)); ?>
                <div class="single-slider featured-news-slide manual-hero-slide has-hero-teasers">
                    <div class="slide-backdrop" style="background-image:url('<?= htmlspecialchars($img, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>')" aria-hidden="true"></div>
                    <img class="slide-image" src="<?= htmlspecialchars($img, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="" aria-hidden="true" decoding="async">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-lg-7">
                                <div class="text hero-slide-copy">
                                    <?php if (!empty($slide['title'])): ?>
                                        <span class="hero-slide-eyebrow">SN1325</span>
                                        <h2 class="slide-title"><?= htmlspecialchars($slide['title']) ?></h2>
                                    <?php endif; ?>
                                    <?php if (!empty($slide['subtitle'])): ?>
                                        <p class="hero-slide-summary"><?= nl2br(htmlspecialchars($slide['subtitle'])) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($slide['btn_text'])): ?>
                                        <?php
                                        $manualButtonText = trim((string)$slide['btn_text']);
                                        if (function_exists('mb_strtolower')) {
                                            $manualButtonCompare = mb_strtolower($manualButtonText, 'UTF-8');
                                        } else {
                                            $manualButtonCompare = strtolower($manualButtonText);
                                        }
                                        if ($manualButtonCompare === 'lire') {
                                            $manualButtonText = 'En savoir plus';
                                        }
                                        ?>
                                        <div class="button hero-slide-actions">
                                            <a href="<?= htmlspecialchars($slide['btn_url'] ?: '#') ?>" class="btn"><?= htmlspecialchars($manualButtonText) ?></a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php renderHeroTeasers($heroTeasers); ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="single-slider" style="background-image:url('<?= IMG_DIR ?>femme.jpg')">
                <div class="container"><div class="row align-items-center"><div class="col-lg-7"><div class="text hero-slide-copy"><span class="hero-slide-eyebrow">SN1325</span><h2 class="slide-title">La RDC, cas prioritaire pour l'application de la Résolution 1325</h2></div></div></div></div>
            </div>
            <div class="single-slider" style="background-image:url('<?= IMG_DIR ?>ministre.jpeg')">
                <div class="container"><div class="row align-items-center"><div class="col-lg-7"><div class="text hero-slide-copy"><span class="hero-slide-eyebrow">SN1325</span><h2 class="slide-title">République Démocratique du Congo</h2><p class="hero-slide-summary">Participation effective des femmes à la prévention et à la résolution des conflits en RDC.</p><div class="button hero-slide-actions"><a href="https://genre.gouv.cd/" class="btn">MINGENRE</a></div></div></div></div></div>
            </div>
            <div class="single-slider" style="background-image:url('<?= IMG_DIR ?>banner3.png')">
                <div class="container"><div class="row align-items-center"><div class="col-lg-7"><div class="text hero-slide-copy"><span class="hero-slide-eyebrow">Résolution 1325</span><h2 class="slide-title">Un cadre national pour l'agenda Femmes, Paix et Sécurité</h2><div class="button hero-slide-actions"><a href="<?= URL_CONTACT ?>" class="btn primary">Contacter le Secrétariat</a></div></div></div></div></div>
            </div>
            <div class="single-slider" style="background-image:url('<?= IMG_DIR ?>PAN.png')">
                <div class="container"><div class="row align-items-center"><div class="col-lg-7"><div class="text hero-slide-copy"><span class="hero-slide-eyebrow">Plan d'Action National</span><h2 class="slide-title">Vulgarisation du PAN 1325 de troisième génération</h2><div class="button hero-slide-actions"><a href="pagesweb/Plan d'Action National 3eme génération_125445.pdf" class="btn primary">Consulter</a></div></div></div></div></div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- End Slider Area -->
