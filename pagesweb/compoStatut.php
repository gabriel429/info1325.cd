<!-- Start Fun-facts -->
<?php
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once $dateDbConnect; // provides $pdo

$rows = [];
// Try to load 4 fun facts from DB, fallback to defaults if table missing or error
try {
    $stmt = $pdo->query('SELECT * FROM fun_facts ORDER BY `position` ASC LIMIT 4');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table may not exist on this environment yet; we'll use defaults below
    $rows = [];
}
$defaults = [
    1 => ['value'=>'34','text'=>"% des femmes font parties du Gouvernement National"],
    2 => ['value'=>'8.5','text'=>"% des femmes occupent des postes de responsabilité au sein de la police"],
    3 => ['value'=>'13.6','text'=>"% des sieges sont occupés par des femmes au parlement(Assemblée Nationale)"],
    4 => ['value'=>'3','text'=>"% des Plans d'Action Provinciaux ont été élaborés et adoptés"],
];
$facts = [];
foreach ($rows as $r) {
    $facts[(int)$r['position']] = $r;
}
for ($i=1;$i<=4;$i++) {
    if (!isset($facts[$i])) $facts[$i] = ['value'=>$defaults[$i]['value'],'text'=>$defaults[$i]['text']];
}
?>
        <div id="fun-facts" class="fun-facts section overlay">
            <div class="container">
                <div class="section-title">
                    <span class="section-eyebrow">Chiffres clés</span>
                    <h2 class="fun-facts-heading">Selon le rapport pays SN1325 2025</h2>
                </div>
                <div class="row">
                    <?php for ($i=1;$i<=4;$i++):
                        // Un texte saisi sous la forme « % des femmes… » : le % passe à côté du chiffre
                        $factText = (string)$facts[$i]['text'];
                        $factSuffix = '';
                        if (preg_match('/^\s*%\s*/u', $factText)) {
                            $factSuffix = '%';
                            $factText = (string)preg_replace('/^\s*%\s*/u', '', $factText);
                        }
                    ?>
                    <div class="col-lg-3 col-md-6 col-12">
                        <!-- Start Single Fun -->
                        <div class="single-fun">
                                <div class="content">
                                <span class="counter"><?= htmlspecialchars($facts[$i]['value']) ?></span><?php if ($factSuffix !== ''): ?><span class="counter-suffix"><?= $factSuffix ?></span><?php endif; ?>
                                <p><?= htmlspecialchars($factText) ?></p>
                            </div>
                        </div>
                        <!-- End Single Fun -->
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
        <!--/ End Fun-facts -->