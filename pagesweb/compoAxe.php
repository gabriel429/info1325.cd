<!-- Start axes -->
 		<section class="axes section">
			<div class="container">
				<div class="row">
					<div class="col-lg-12">
						<div class="section-title">
							<span class="section-eyebrow">Plan d'Action National</span>
							<h2>Les axes du Plan d'Action National de la R1325 sur les femmes, la paix et la sécurité</h2>
						</div>
					</div>
				</div>
				<div class="row">
					<?php
					// load up to 6 axes from DB; fallback to static content if missing
					require_once $dateDbConnect; // ensure $pdo is available
					$rows = [];
					try {
						$stmt = $pdo->query('SELECT * FROM axes ORDER BY `position` ASC LIMIT 6');
						$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
					} catch (PDOException $e) {
						// table may not exist yet on this environment; fallback to defaults below
						$rows = [];
					}
					$defaults = [
						1 => ['title'=>'PREVENTION','description'=>'Intégrer la perspective de genre dans la prévention des conflits et éliminer les violences basées sur le genre'],
						2 => ['title'=>'PARTICIPATION','description'=>'Garantir la participation pleine et effective des femmes à tous les niveaux de prise de décision'],
						3 => ['title'=>'PROTECTION','description'=>'Protéger les femmes et les filles contre toutes les formes de violences dans les conflits'],
						4 => ['title'=>'SECOURS ET RELEVEMENT','description'=>'Assurer l\'accès aux services de base et soutenir le relèvement économique des femmes affectées par les conflits'],
						5 => ['title'=>'GESTION DES CONFLITS','description'=>'Gestion des conflits émergents et aide humanitaire'],
						6 => ['title'=>'CADRE STRATEGIQUE','description'=>'Cadre stratégique pour traduire les engagements internationaux en actions concrètes']
					];
					$axes = [];
					foreach ($rows as $r) $axes[(int)$r['position']] = $r;
					for ($i=1;$i<=6;$i++) {
						$a = $axes[$i] ?? $defaults[$i];
					?>
					<div class="col-lg-4 col-md-6 col-12">
						<!-- Start Single Axe -->
						<?php
							// Always render background image: uploaded image or default file or SVG placeholder
							if (!empty($a['image'])) {
								$imgSrc = IMG_DIR . 'axes/' . $a['image'];
							} else {
								$found = null;
								$basePath = __DIR__ . '/../img/axes/';
								$nameBase = 'axis_' . $i;
								$exts = ['jpg','jpeg','png','webp','gif'];
								foreach ($exts as $e) {
									if (file_exists($basePath . $nameBase . '.' . $e)) { $found = $nameBase . '.' . $e; break; }
								}
								if ($found) {
									$imgSrc = IMG_DIR . 'axes/' . $found;
								} else {
									$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400">'
										. '<rect fill="#e9ecef" width="100%" height="100%"/>'
										. '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#6c757d" font-size="20">Image manquante</text>'
										. '</svg>';
									$imgSrc = 'data:image/svg+xml;utf8,' . rawurlencode($svg);
								}
							}
						?>
						<?php
							// Associe le titre de la carte à la fiche d'axe correspondante (sans accents)
							$axeSlug = strtolower((string)(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$a['title']) ?: $a['title']));
							$axeSlug = preg_replace('/[^a-z]/', '', $axeSlug);
							$axeKey = '';
							foreach (['participation', 'prevention', 'protection', 'relevement', 'gestion'] as $k) {
								if (strpos($axeSlug, $k) !== false) { $axeKey = $k; break; }
							}
							$axeUrl = BASE_URL . 'pagesweb/axes/' . ($axeKey !== '' ? '?axe=' . $axeKey : '');
						?>
						<a href="<?= $axeUrl ?>" class="axe-card-link">
						<div class="single-service" style="background-image:url('<?= $imgSrc ?>');">
							<div class="ss-overlay" aria-hidden="true"></div>
							<div class="ss-content">
								<h4><?= htmlspecialchars($a['title']) ?></h4>
								<?php if (!empty($a['description'])): ?>
								<p><?= htmlspecialchars($a['description']) ?></p>
								<?php endif; ?>
							</div>
						</div>
						</a>
						<!-- End Single Axe -->
					</div>
					<?php } ?>
				</div>
			</div>
		</section>
		<!--/ End axes -->