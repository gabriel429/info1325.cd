<?php
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
// Minimal printable page: reuse header for styles then content and auto-print
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Axes stratégiques du PAN 1325 – Impression</title>
  <link rel="icon" type="image/png" href="<?= asset_url(IMG_DIR . 'favicon.png') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
  <style>
    /* Couleurs et polices reprises de css/theme.css (fiche autonome, sans le CSS du site) */
    :root {
      --navy: #0f2742; --primary: #164e87; --primary-hover: #0f3a66; --primary-soft: #e7eef7;
      --accent: #f2b84b; --ink: #1d2430; --muted: #5a6575; --surface-alt: #f5f7fb; --border: #e3e8ef;
      --font-heading: 'Poppins', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
      --font-body: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--surface-alt); color: var(--ink); font-family: var(--font-body); font-size: 16px; line-height: 1.65; }
    h1, h2, h4 { font-family: var(--font-heading); color: var(--navy); margin: 0; }
    p { margin: 0 0 14px; }
    .toolbar { position: sticky; top: 0; z-index: 2; background: rgba(255,255,255,.96); border-bottom: 1px solid var(--border); }
    .toolbar-inner, .sheet { max-width: 900px; margin: 0 auto; }
    .toolbar-inner { display: flex; gap: 10px; justify-content: flex-end; padding: 12px 20px; }
    .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 8px 18px; border-radius: 999px; border: 1px solid var(--primary); font: 600 14px/1.2 var(--font-heading); text-decoration: none; cursor: pointer; transition: background-color .2s, color .2s; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover { background: var(--primary-hover); border-color: var(--primary-hover); }
    .btn-outline { background: #fff; color: var(--primary); }
    .btn-outline:hover { background: var(--primary-soft); }
    .btn:focus-visible, .axes-map a:focus-visible { outline: 2px solid var(--primary); outline-offset: 3px; }
    .sheet { margin: 24px auto 40px; background: #fff; border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 6px 18px rgba(15,39,66,.08); overflow: hidden; }
    .sheet-head { background: var(--navy); color: #fff; padding: 28px 36px 30px; }
    .sheet-brand { display: flex; align-items: center; gap: 14px; margin-bottom: 22px; }
    .sheet-brand img { height: 52px; width: auto; }
    .eyebrow { display: inline-flex; align-items: center; gap: 10px; font: 600 12px/1.2 var(--font-heading); letter-spacing: .12em; text-transform: uppercase; color: var(--accent); }
    .eyebrow::before { content: ""; width: 24px; height: 3px; border-radius: 3px; background: var(--accent); }
    .sheet-head h1 { margin-top: 10px; color: #fff; font-size: clamp(24px, 3vw, 32px); font-weight: 700; line-height: 1.2; }
    .sheet-head p { margin: 10px 0 0; color: rgba(255,255,255,.82); }
    .sheet-body { padding: 8px 36px 32px; }
    .axes-map { display: block; width: 100%; height: auto; margin: 18px 0 6px; }
    .axes-map .node { fill: #fff; stroke: var(--primary); stroke-width: 2px; transition: fill .2s; }
    .axes-map a:hover .node, .axes-map g.clicked .node { fill: var(--primary-soft); }
    .axes-map g.clicked .node { stroke: var(--accent); stroke-width: 3px; }
    .labelbox { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 4px; color: var(--navy); text-align: center; font: 600 13px/1.1 var(--font-heading); }
    .axis { padding: 26px 0 8px; border-top: 1px solid var(--border); }
    .axes-map + .axis { border-top: 0; }
    .axis h2 { display: flex; align-items: baseline; gap: 10px; margin-bottom: 14px; font-size: 22px; font-weight: 700; line-height: 1.3; }
    .axis-num { flex: none; color: var(--primary); font-size: 15px; font-weight: 600; }
    .objectives { display: grid; gap: 10px; margin: 6px 0 14px; }
    .objective { padding: 14px 16px; background: var(--surface-alt); border: 1px solid var(--border); border-left: 3px solid var(--accent); border-radius: 12px; break-inside: avoid; }
    .objective h4 { margin-bottom: 2px; font-size: 14px; font-weight: 600; color: var(--primary); text-transform: uppercase; letter-spacing: .06em; }
    .objective p { margin: 0; }
    .sheet-foot { padding: 16px 36px; border-top: 1px solid var(--border); color: var(--muted); font-size: 13px; }
    @media (max-width: 600px) {
      .sheet { margin: 0; border-radius: 0; border: 0; }
      .sheet-head, .sheet-body, .sheet-foot { padding-left: 18px; padding-right: 18px; }
      .toolbar-inner { justify-content: stretch; padding: 10px 14px; }
      .toolbar-inner .btn { flex: 1; }
      .axis h2 { font-size: 19px; }
      .axes-map { display: none; }
      .axes-map + .axis { padding-top: 22px; }
    }
    @page { size: A4; margin: 16mm 14mm; }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff; font-size: 11pt; line-height: 1.5; }
      .sheet { margin: 0; max-width: none; border: 0; border-radius: 0; box-shadow: none; overflow: visible; }
      .sheet-head { padding: 18px 22px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .sheet-body { padding: 0; }
      .sheet-foot { padding: 12px 0 0; }
      .axis h2 { break-after: avoid; font-size: 16pt; }
      .objective { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .axes-map { max-height: 150px; }
    }
  </style>
</head>
<body>
  <div class="toolbar no-print">
    <div class="toolbar-inner">
      <a href="<?= BASE_URL ?>pagesweb/axes.php" class="btn btn-outline">Retour aux axes</a>
      <button type="button" onclick="window.print()" class="btn btn-primary">Imprimer / Enregistrer en PDF</button>
    </div>
  </div>

  <main class="sheet">
    <header class="sheet-head">
      <div class="sheet-brand">
        <img src="<?= IMG_DIR ?>logoMingenre03.png" alt="Ministère du Genre, Famille et Enfant – Secrétariat National Permanent 1325">
      </div>
      <span class="eyebrow">Plan d’Action National 1325</span>
      <h1>Axes stratégiques du Plan d’Action National 1325 de 3e génération</h1>
      <p>Résolution 1325 du Conseil de sécurité des Nations Unies sur les femmes, la paix et la sécurité – République Démocratique du Congo.</p>
    </header>

    <div class="sheet-body">
      <!-- Carte des axes : cliquable à l’écran, reprise telle quelle à l’impression -->
      <svg id="axesMapPrint" class="axes-map" viewBox="0 0 1000 180" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Carte des axes stratégiques">
        <a href="<?= BASE_URL ?>pagesweb/axes.php?axe=participation"><g id="p" data-axe="participation" transform="translate(100,90)"><circle class="node" r="52" /><foreignObject x="-52" y="-52" width="104" height="104"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Participation</div></foreignObject></g></a>
        <a href="<?= BASE_URL ?>pagesweb/axes.php?axe=prevention"><g id="pv" data-axe="prevention" transform="translate(300,45)"><rect class="node" x="-66" y="-30" width="132" height="60" rx="10" /><foreignObject x="-66" y="-30" width="132" height="60"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Prévention</div></foreignObject></g></a>
        <a href="<?= BASE_URL ?>pagesweb/axes.php?axe=protection"><g id="pr" data-axe="protection" transform="translate(500,90)"><circle class="node" r="52" /><foreignObject x="-52" y="-52" width="104" height="104"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Protection</div></foreignObject></g></a>
        <a href="<?= BASE_URL ?>pagesweb/axes.php?axe=relevement"><g id="rl" data-axe="relevement" transform="translate(700,45)"><rect class="node" x="-66" y="-30" width="132" height="60" rx="10" /><foreignObject x="-66" y="-30" width="132" height="60"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Relèvement</div></foreignObject></g></a>
        <a href="<?= BASE_URL ?>pagesweb/axes.php?axe=gestion"><g id="gs" data-axe="gestion" transform="translate(900,90)"><circle class="node" r="52" /><foreignObject x="-52" y="-52" width="104" height="104"><div xmlns="http://www.w3.org/1999/xhtml" class="labelbox">Gestion</div></foreignObject></g></a>
      </svg>

    <section class="axis">
      <h2><span class="axis-num">III.1.</span> Axe Participation</h2>
      <p>La participation se veut non seulement la présence des femmes, mais plus encore une présence accrue, en ordre utile et significative dans les instances de prise des décisions et dans les mécanismes de maintien de la paix. Elle trouve son fondement dans les articles 1, 2, 3 et 4 de la Résolution 1325, qui recommande au Secrétaire Général et aux États membres de « faire participer les femmes sur un pied d’égalité avec les hommes aux instances décisionnelles dans le domaine de la paix et de la sécurité », ainsi que la participation égale des femmes et des hommes dans toutes les négociations conduisant à la consolidation de la paix.</p>
      <p>Cet axe, qui comporte 3 objectifs, vise à augmenter la participation des femmes à tous les niveaux de prise de décision dans les processus de paix et de sécurité.</p>
      <div class="objectives">
        <div class="objective"><h4>Objectif 1</h4><p>Accroître à 40% la participation des femmes et filles dans les instances de prise de décisions dans les mécanismes et initiatives de paix.</p></div>
        <div class="objective"><h4>Objectif 2</h4><p>Accroître de 20% le taux de participation des femmes et filles dans les services de sécurité.</p></div>
        <div class="objective"><h4>Objectif 3</h4><p>Accroître à 35% le taux de participation des femmes et des filles dans les instances de prise de décision des institutions publiques et privées au niveau national, à 20% aux niveaux provincial et local et à 40% au sein de la magistrature.</p></div>
      </div>
    </section>

    <section class="axis">
      <h2><span class="axis-num">III.2.</span> Axe Prévention</h2>
      <p>Cet axe vise à prévenir la survenance des conflits et de toutes formes de violations des droits des femmes, des jeunes femmes et des petites filles avant, pendant et après les conflits armés, et à promouvoir l’inclusion des femmes dans les efforts de prévention des conflits, de résolution des conflits et de consolidation de la paix, en reconnaissant leur rôle crucial dans ces domaines.</p>
      <div class="objectives">
        <div class="objective"><h4>Objectif 1</h4><p>Assurer la vulgarisation de la Résolution 1325, d’autres instruments juridiques pertinents de prévention des violences contre les femmes et les filles, ainsi que le PAN 1325 de la 3e génération du CSNU.</p></div>
        <div class="objective"><h4>Objectif 2</h4><p>Promouvoir la masculinité positive auprès des acteurs clés.</p></div>
        <div class="objective"><h4>Objectif 3</h4><p>Mettre en place des mécanismes communautaires d’alerte précoce, de dialogue permanent et de résolution pacifique des conflits.</p></div>
        <div class="objective"><h4>Objectif 4</h4><p>Contribuer à réduire le taux d’enrôlement des enfants-soldats au sein des groupes armés.</p></div>
        <div class="objective"><h4>Objectif 5</h4><p>Renforcer le contrôle et la réduction de la circulation des armes légères et de petit calibre.</p></div>
        <div class="objective"><h4>Objectif 6</h4><p>Lutter contre l’exclusion des communautés dans l’exploitation des ressources naturelles.</p></div>
      </div>
    </section>

    <section class="axis">
      <h2><span class="axis-num">III.3.</span> Axe Protection</h2>
      <p>Cet axe vise à assurer aux femmes, filles et autres personnes vulnérables la protection de leurs droits pendant et après les conflits, ainsi que le respect et la promotion de leurs droits.</p>
      <div class="objectives">
        <div class="objective"><h4>Objectif 1</h4><p>Assurer le respect des droits des femmes et des filles pendant et après les conflits.</p></div>
        <div class="objective"><h4>Objectif 2</h4><p>Lutter contre l’impunité des violences sexuelles et violences basées sur le genre faites aux femmes et filles pendant et après les conflits armés.</p></div>
        <div class="objective"><h4>Objectif 3</h4><p>Appuyer la lutte contre la traite des personnes.</p></div>
      </div>
    </section>

    <section class="axis">
      <h2><span class="axis-num">III.4.</span> Axe Relèvement</h2>
      <p>L’axe relèvement vise à intégrer la dimension genre dans les projets de reconstruction pendant et après les conflits, en vue d’assurer l’autonomisation socio-économique des femmes victimes de conflits pour le rétablissement de la stabilité et d’une paix durable.</p>
      <div class="objectives">
        <div class="objective"><h4>Objectif 1</h4><p>Poursuivre l’intégration de la dimension genre dans la gestion des politiques et programmes de relèvement.</p></div>
        <div class="objective"><h4>Objectif 2</h4><p>Assurer l’autonomisation socio-économique des femmes et des filles victimes des conflits.</p></div>
        <div class="objective"><h4>Objectif 3</h4><p>Mobiliser les ressources financières nécessaires en faveur des politiques et programmes de relèvement post-conflit au niveau national et provincial.</p></div>
      </div>
    </section>

    <section class="axis">
      <h2><span class="axis-num">III.5.</span> Axe Gestion des conflits émergents et aide humanitaire</h2>
      <p>Cet axe développe les objectifs relatifs à la gestion des conflits émergents, à la réponse humanitaire, à la lutte contre le blanchiment des capitaux et la criminalité urbaine, ainsi qu’à la protection contre le cyber-harcèlement et la traite des personnes.</p>
    </section>
    </div>

    <footer class="sheet-foot">
      Secrétariat National Permanent 1325 – Ministère du Genre, Famille et Enfant · info1325.cd
    </footer>
  </main>
  <script>
    // mark node as clicked based on ?axe= query so printed view can reflect selection
    (function(){
      try{
        const params = new URLSearchParams(window.location.search);
        const axe = (params.get('axe')||'').toLowerCase();
        if (!axe) return;
        const map = document.getElementById('axesMapPrint');
        if (!map) return;
        const node = map.querySelector('g[data-axe="'+axe+'"]');
        if (node) node.classList.add('clicked');
      }catch(e){console.warn(e)}
    })();
  </script>
</body>
</html>
