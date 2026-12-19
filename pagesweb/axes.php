<?php
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once $dateDbConnect;
require_once __DIR__ . '/track_visitor.php';
require_once __DIR__ . '/csrf_helper.php';

$pageCss = CSS_DIR . 'axes.css';

$axesBaseUrl = BASE_URL . 'pagesweb/axes/';
$printUrl = BASE_URL . 'pagesweb/axes_print.php';

$axes = [
    'participation' => [
        'title' => 'Axe Participation',
        'label' => 'Participation',
        'intro' => 'Renforcer la présence effective des femmes dans les mécanismes de paix, les espaces de décision et les institutions de sécurité.',
        'summary' => 'La participation se veut non seulement la présence des femmes, mais plus encore une présence accrue, en ordre utile et significative dans les instances de prise des décisions et dans les mécanismes de maintien de la paix. Elle trouve son fondement dans les articles 1, 2, 3 et 4 de la Résolution 1325, qui recommande au Secrétaire Général et aux États membres de faire participer les femmes sur un pied d’égalité avec les hommes aux instances décisionnelles dans le domaine de la paix et de la sécurité.',
        'context' => 'Cet axe qui comporte 3 objectifs vise à augmenter la participation des femmes à tous les niveaux de prise de décision dans les processus de paix et de sécurité.',
        'objectives' => [
            [
                'title' => 'Objectif 1',
                'lead' => 'Accroître à 40% la participation des femmes et filles dans les instances de prise de décisions dans les mécanismes et initiatives de paix.',
                'detail' => 'Au cours de la période de mise en œuvre du Plan d’action national de 2e génération, les femmes ont représenté une moyenne de 21% dans les mécanismes et initiatives de paix, notamment dans les provinces de l’Est. Le relèvement de cette représentativité à 40% permettrait de renforcer la voix des femmes dans l’adoption des résolutions issues du règlement des conflits.'
            ],
            [
                'title' => 'Objectif 2',
                'lead' => 'Accroître de 20% le taux de participation des femmes et filles dans les services de sécurité.',
                'detail' => 'Le rapport d’évaluation de la mise en œuvre du Plan d’action national renseigne une moyenne de 3% pour la représentativité des femmes dans les postes de service de sécurité. Avec une telle faible représentativité, il est peu probable que les décisions prises intègrent correctement les besoins spécifiques des femmes.'
            ],
            [
                'title' => 'Objectif 3',
                'lead' => 'Accroître à 35% le taux de participation des femmes et des filles dans les instances de prise de décision des institutions publiques et privées au niveau national, à 20% aux niveaux provincial et local et à 40% au sein de la magistrature.',
                'detail' => 'Le rapport d’évaluation du PAN 2 révèle que les femmes occupent actuellement 33% des postes au sein du gouvernement national, 4% comme gouverneures des provinces, entre 10 et 20% au sein des gouvernements provinciaux, 13,6% à l’Assemblée Nationale, 17,6% au Sénat et 25% dans la magistrature. La présence des femmes dans la magistrature constitue un atout important dans la lutte contre l’impunité des violations graves des droits des femmes.'
            ]
        ]
    ],
    'prevention' => [
        'title' => 'Axe Prévention',
        'label' => 'Prévention',
        'intro' => 'Prévenir les conflits, réduire les risques de violences et promouvoir l’inclusion des femmes dans les mécanismes de prévention et de consolidation de la paix.',
        'summary' => 'Cet axe vise à prévenir la survenance des conflits et de toutes formes de violations des droits des femmes, des jeunes femmes et des petites filles avant, pendant et après les conflits armés. Il vise aussi à promouvoir l’inclusion des femmes dans les efforts de prévention des conflits, de résolution des conflits et de consolidation de la paix.',
        'context' => 'La prévention est pensée ici comme un travail institutionnel, communautaire et social combinant normes, sensibilisation, dispositifs d’alerte et réduction des facteurs de risque.',
        'objectives' => [
            ['title' => 'Objectif 1', 'lead' => 'Assurer la vulgarisation de la Résolution 1325, d’autres instruments juridiques pertinents de prévention des violences contre les femmes et les filles, ainsi que le PAN 1325 de la 3e génération du CSNU.', 'detail' => 'La diffusion de ces textes est essentielle pour leur appropriation par les institutions, les communautés et les organisations chargées de leur mise en œuvre.'],
            ['title' => 'Objectif 2', 'lead' => 'Promouvoir la masculinité positive auprès des acteurs clés.', 'detail' => 'Cet objectif vise à transformer les comportements et représentations sociales qui nourrissent les violences et les discriminations.'],
            ['title' => 'Objectif 3', 'lead' => 'Mettre en place des mécanismes communautaires d’alerte précoce, de dialogue permanent et de résolution pacifique des conflits.', 'detail' => 'La prévention locale repose sur une veille active, la médiation et des espaces de dialogue inclusifs au plus près des communautés.'],
            ['title' => 'Objectif 4', 'lead' => 'Contribuer à réduire le taux d’enrôlement des enfants-soldats au sein des groupes armés.', 'detail' => 'La protection de l’enfance et l’action communautaire sont ici intégrées à la prévention des conflits.'],
            ['title' => 'Objectif 5', 'lead' => 'Renforcer le contrôle et la réduction de la circulation des armes légères et de petit calibre.', 'detail' => 'La réduction des armes en circulation contribue directement à diminuer l’intensité et la fréquence des violences dans les zones fragiles.'],
            ['title' => 'Objectif 6', 'lead' => 'Lutter contre l’exclusion des communautés dans l’exploitation des ressources naturelles.', 'detail' => 'La prévention passe aussi par une gouvernance inclusive des ressources afin de réduire les tensions économiques et sociales.']
        ]
    ],
    'protection' => [
        'title' => 'Axe Protection',
        'label' => 'Protection',
        'intro' => 'Garantir la protection des droits des femmes, des filles et des personnes vulnérables pendant et après les conflits.',
        'summary' => 'Cet axe vise à assurer aux femmes, filles et autres personnes vulnérables la protection de leurs droits pendant et après les conflits, ainsi que le respect et la promotion de leurs droits.',
        'context' => 'L’axe protection renforce à la fois la réponse institutionnelle, l’accès à la justice et la lutte contre les violences graves liées aux conflits.',
        'objectives' => [
            ['title' => 'Objectif 1', 'lead' => 'Assurer le respect des droits des femmes et des filles pendant et après les conflits.', 'detail' => 'Le cadre d’action doit renforcer la prévention, la réponse et la garantie des droits fondamentaux dans les contextes de crise.'],
            ['title' => 'Objectif 2', 'lead' => 'Lutter contre l’impunité des violences sexuelles et violences basées sur le genre faites aux femmes et filles pendant et après les conflits armés.', 'detail' => 'La justice, la prise en charge des survivantes et la redevabilité des auteurs constituent des leviers centraux de cet objectif.'],
            ['title' => 'Objectif 3', 'lead' => 'Appuyer la lutte contre la traite des personnes.', 'detail' => 'La protection contre les réseaux de traite et d’exploitation doit être renforcée en lien avec les mécanismes judiciaires et communautaires.']
        ]
    ],
    'relevement' => [
        'title' => 'Axe Relèvement',
        'label' => 'Relèvement',
        'intro' => 'Intégrer le genre dans la reconstruction et soutenir l’autonomisation socio-économique des femmes affectées par les conflits.',
        'summary' => 'L’axe relèvement vise à intégrer la dimension genre dans les projets de reconstruction pendant et après les conflits, en vue d’assurer l’autonomisation socio-économique des femmes victimes de conflits pour le rétablissement de la stabilité et d’une paix durable.',
        'context' => 'Le relèvement ne se limite pas à la reconstruction matérielle. Il concerne aussi l’accès aux opportunités, aux ressources et aux politiques publiques favorables à la résilience des femmes et des filles.',
        'objectives' => [
            ['title' => 'Objectif 1', 'lead' => 'Poursuivre l’intégration de la dimension genre dans la gestion des politiques et programmes de relèvement.', 'detail' => 'Les programmes de relèvement doivent intégrer des leur conception les besoins différenciés des femmes, des filles et des autres groupes vulnérables.'],
            ['title' => 'Objectif 2', 'lead' => 'Assurer l’autonomisation socio-économique des femmes et des filles victimes des conflits.', 'detail' => 'Le soutien aux activités génératrices de revenus, à la formation et à l’accès aux services de base est un levier majeur pour restaurer l’autonomie durable.'],
            ['title' => 'Objectif 3', 'lead' => 'Mobiliser les ressources financières nécessaires en faveur des politiques et programmes de relèvement post-conflit au niveau national et provincial.', 'detail' => 'La pérennité des actions de relèvement dépend d’un financement structure, visible et aligné avec les priorités définies dans le PAN 1325.']
        ]
    ],
    'gestion' => [
        'title' => 'Axe Gestion des Conflits Émergents et Aide Humanitaire',
        'label' => 'Gestion',
        'intro' => 'Structurer une réponse adaptée aux nouveaux risques, aux urgences humanitaires et aux formes émergentes de violence.',
        'summary' => 'Cet axe développe les objectifs relatifs à la gestion des conflits émergents, à la réponse humanitaire, à la lutte contre le blanchiment des capitaux et la criminalité urbaine, ainsi qu’à la protection contre le cyber-harcèlement et la traite des personnes.',
        'context' => 'Il complète les autres axes en prenant en compte les dynamiques nouvelles qui fragilisent la sécurité des femmes et des filles dans les contextes contemporains.',
        'objectives' => [
            ['title' => 'Objectif 1', 'lead' => 'Renforcer la réponse aux conflits émergents et aux situations humanitaires qui affectent les femmes et les filles.', 'detail' => 'La réponse humanitaire doit rester sensible au genre, rapide et coordonnée avec les mécanismes de protection.'],
            ['title' => 'Objectif 2', 'lead' => 'Prendre en compte les nouvelles formes de criminalité et de violence dans les politiques de sécurité humaine.', 'detail' => 'Cet objectif élargit le champ d’action aux risques urbains, financiers et numériques qui touchent de manière différenciée les femmes et les filles.']
        ]
    ]
];

$aliases = [
    'relvement' => 'relevement',
    'relevement' => 'relevement',
    // anciens liens générés à partir des titres de la page d'accueil
    'gestiondesconflitsmergentsetlaidehumanitaire' => 'gestion',
    'gestiondesconflitsemergentsetlaidehumanitaire' => 'gestion'
];

$requestedAxe = strtolower(trim((string) ($_GET['axe'] ?? '')));
$selectedKey = null;

if ($requestedAxe !== '') {
    $normalizedKey = $aliases[$requestedAxe] ?? $requestedAxe;
    if (isset($axes[$normalizedKey])) {
        $selectedKey = $normalizedKey;
    }
}

$selectedAxis = $selectedKey !== null ? $axes[$selectedKey] : null;
$selectedObjectives = $selectedAxis['objectives'] ?? [];

if ($selectedAxis !== null) {
    $pageTitle = $selectedAxis['title'] . ' – PAN 1325 | SN1325';
    $pageDescription = $selectedAxis['intro'];
    $pageUrl = $axesBaseUrl . '?axe=' . rawurlencode($selectedKey);
} else {
    $pageTitle = 'Axes stratégiques du Plan d\'Action National 1325 | SN1325';
    $pageDescription = 'Les cinq axes du Plan d\'Action National 1325 de troisième génération en RDC : participation, prévention, protection, relèvement, gestion des conflits émergents et aide humanitaire.';
    $pageUrl = $axesBaseUrl;
}

$SKIP_PAGE_TITLE = true;
require_once $headerPath;
?>

<section class="site-page-hero">
  <div class="container">
    <div class="site-page-heading">
      <span><?= $selectedAxis ? 'Axe stratégique' : 'Axes stratégiques' ?></span>
      <h1><?= $selectedAxis ? htmlspecialchars($selectedAxis['title']) : 'Axes stratégiques du Plan d’action national 1325' ?></h1>
      <p class="lead"><?= $selectedAxis ? htmlspecialchars($selectedAxis['intro']) : 'Les cinq priorités du PAN 1325 structurent l’action nationale autour de la participation, la prévention, la protection, le relèvement et la réponse humanitaire.' ?></p>
    </div>
  </div>
</section>

<section class="axes-shell section">
  <div class="container">
    <div class="axes-topbar-card">
      <div>
        <span class="section-kicker">Plan d’action national</span>
        <h2>Priorités stratégiques</h2>
        <p>Cadre de mise en œuvre de l’agenda Femmes, Paix et Sécurité en République Démocratique du Congo.</p>
      </div>
      <div class="axes-actions">
        <a href="<?= htmlspecialchars($axesBaseUrl) ?>" class="btn btn-outline-primary">Voir l’ensemble</a>
        <a href="<?= htmlspecialchars($printUrl) ?>" class="btn btn-primary" target="_blank" rel="noopener">Imprimer / Télécharger</a>
      </div>
    </div>

    <div class="axes-map-container">
      <div class="axes-map">
        <svg id="axesMap" width="100%" height="340" viewBox="0 0 1000 340" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Carte des axes">
          <a href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=participation"><g class="<?= $selectedKey === 'participation' ? 'is-active' : '' ?>" data-axe="participation" transform="translate(100,170)"><circle class="node" r="60" /><foreignObject x="-60" y="-60" width="120" height="120"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Participation</div></foreignObject></g></a>
          <a href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=prevention"><g class="<?= $selectedKey === 'prevention' ? 'is-active' : '' ?>" data-axe="prevention" transform="translate(300,80)"><rect class="node" x="-70" y="-40" width="140" height="80" rx="12" /><foreignObject x="-70" y="-40" width="140" height="80"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Prévention</div></foreignObject></g></a>
          <a href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=protection"><g class="<?= $selectedKey === 'protection' ? 'is-active' : '' ?>" data-axe="protection" transform="translate(500,170)"><circle class="node" r="60" /><foreignObject x="-60" y="-60" width="120" height="120"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Protection</div></foreignObject></g></a>
          <a href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=relevement"><g class="<?= $selectedKey === 'relevement' ? 'is-active' : '' ?>" data-axe="relevement" transform="translate(700,80)"><rect class="node" x="-70" y="-40" width="140" height="80" rx="12" /><foreignObject x="-70" y="-40" width="140" height="80"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Relèvement</div></foreignObject></g></a>
          <a href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=gestion"><g class="<?= $selectedKey === 'gestion' ? 'is-active' : '' ?>" data-axe="gestion" transform="translate(900,170)"><circle class="node" r="60" /><foreignObject x="-60" y="-60" width="120" height="120"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Gestion</div></foreignObject></g></a>
          <line x1="160" y1="170" x2="240" y2="100" stroke="#d7e4f2" stroke-width="4" />
          <line x1="340" y1="100" x2="420" y2="170" stroke="#d7e4f2" stroke-width="4" />
          <line x1="560" y1="170" x2="640" y2="100" stroke="#d7e4f2" stroke-width="4" />
          <line x1="760" y1="100" x2="840" y2="170" stroke="#d7e4f2" stroke-width="4" />
        </svg>
      </div>
    </div>

    <?php if ($selectedAxis): ?>
      <div class="axes-detail-layout">
        <aside class="axes-sidebar-card">
          <span class="section-kicker">Axes disponibles</span>
          <div class="axes-sidebar-list">
            <?php foreach ($axes as $key => $axis): ?>
              <a class="axes-sidebar-link <?= $selectedKey === $key ? 'is-active' : '' ?>" href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=<?= htmlspecialchars($key) ?>">
                <strong><?= htmlspecialchars($axis['label']) ?></strong>
                <span><?= count($axis['objectives']) ?> objectifs</span>
              </a>
            <?php endforeach; ?>
          </div>
        </aside>

        <article class="axes-detail">
          <span class="section-kicker">Détail de l’axe</span>
          <h2><?= htmlspecialchars($selectedAxis['title']) ?></h2>
          <p><?= htmlspecialchars($selectedAxis['summary']) ?></p>
          <div class="axes-context-panel">
            <strong>Lecture stratégique</strong>
            <p><?= htmlspecialchars($selectedAxis['context']) ?></p>
          </div>

          <div class="objectives">
            <h3>Objectifs opérationnels</h3>
            <ul>
              <?php foreach ($selectedObjectives as $objective): ?>
                <li><?= htmlspecialchars($objective['lead']) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="axes-objective-grid">
            <?php foreach ($selectedObjectives as $objective): ?>
              <article class="objective-card">
                <span class="objective-eyebrow"><?= htmlspecialchars($objective['title']) ?></span>
                <h3><?= htmlspecialchars($objective['lead']) ?></h3>
                <p><?= htmlspecialchars($objective['detail']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        </article>
      </div>
    <?php else: ?>
      <div class="axes-grid">
        <?php foreach ($axes as $key => $axis): ?>
          <article class="axes-card">
            <div class="card-icon"><?= strtoupper(substr($axis['label'], 0, 1)) ?></div>
            <div class="card-content">
              <h3 class="card-title"><?= htmlspecialchars($axis['title']) ?></h3>
              <p class="card-description"><?= htmlspecialchars($axis['intro']) ?></p>
              <div class="card-actions">
                <a class="btn btn-primary" href="<?= htmlspecialchars($axesBaseUrl) ?>?axe=<?= htmlspecialchars($key) ?>">Voir le détail</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once $footerPath; ?>
