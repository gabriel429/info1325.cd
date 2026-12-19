<?php
/**
 * Maintenance (administrateurs) : fichiers de img/documentations/ qui ne servent plus.
 *
 * Un fichier est considéré comme utilisé s'il est :
 *  - l'image ou le PDF d'une documentation enregistrée ;
 *  - protégé (utilisé directement par une page du site) ;
 *  - cité dans le contenu d'un article ou dans les paramètres du site ;
 *  - la copie .webp d'une image utilisée.
 * Tout le reste est listé ; l'administrateur coche ce qu'il veut effacer.
 */
require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once __DIR__ . '/auth_check.php';
require_role('admin');
require_once $dateDbConnect; // $pdo
require_once __DIR__ . '/csrf_helper.php';
require_once __DIR__ . '/documentation_files_helper.php';

$docDir = realpath(__DIR__ . '/../img/documentations');

function maint_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function maint_size(int $bytes): string
{
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1, ',', ' ') . ' Mo';
    if ($bytes >= 1024) return number_format($bytes / 1024, 0, ',', ' ') . ' Ko';
    return $bytes . ' o';
}

/** Tous les fichiers du dossier (chemins relatifs, sous-dossiers compris). */
function maint_list_files(string $dir): array
{
    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile()) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
            $files[$rel] = (int)$f->getSize();
        }
    }
    ksort($files, SORT_NATURAL | SORT_FLAG_CASE);
    return $files;
}

/** Fichiers orphelins : [chemin relatif => taille]. */
function maint_find_orphans(PDO $pdo, string $dir): array
{
    $used = [];
    foreach ($pdo->query('SELECT img, fichier_pdf FROM documentations')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        foreach (['img', 'fichier_pdf'] as $col) {
            $v = str_replace('\\', '/', trim((string)($row[$col] ?? '')));
            if ($v !== '') $used[$v] = true;
        }
    }
    foreach (sn_documentation_protected_files() as $p) {
        $used[$p] = true;
    }

    // Textes où un fichier peut être cité en lien (articles, paramètres)
    $haystack = '';
    $sources = [
        'SELECT * FROM actualites',
        'SELECT setting_value FROM site_settings',
    ];
    foreach ($sources as $sql) {
        try {
            foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $haystack .= ' ' . implode(' ', array_map('strval', $row));
            }
        } catch (Throwable $e) {
            // table absente : on ignore
        }
    }
    $haystack = rawurldecode($haystack);

    $all = maint_list_files($dir);
    $isUsed = static function (string $rel) use ($used, $haystack): bool {
        if (isset($used[$rel])) return true;
        $name = basename($rel);
        return $haystack !== '' && (strpos($haystack, 'documentations/' . $rel) !== false
            || strpos($haystack, 'documentations/' . $name) !== false);
    };

    $orphans = [];
    foreach ($all as $rel => $size) {
        if (substr($rel, -5) === '.webp' && isset($all[substr($rel, 0, -5)])) {
            // copie .webp : suit le sort de son image
            if ($isUsed(substr($rel, 0, -5))) continue;
        } elseif ($isUsed($rel)) {
            continue;
        }
        $orphans[$rel] = $size;
    }
    return $orphans;
}

$message = '';
$orphans = [];
$error = '';

if ($docDir === false) {
    $error = 'Dossier img/documentations introuvable.';
} else {
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
            csrf_verify();
            $current = maint_find_orphans($pdo, $docDir); // on revérifie au moment d'effacer
            $deleted = 0;
            $freed = 0;
            foreach ((array)($_POST['files'] ?? []) as $rel) {
                $rel = str_replace('\\', '/', (string)$rel);
                if (!isset($current[$rel]) || strpos($rel, '..') !== false) continue;
                $path = realpath($docDir . DIRECTORY_SEPARATOR . $rel);
                if ($path === false || strpos($path, $docDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) continue;
                $size = (int)filesize($path);
                if (@unlink($path)) {
                    $deleted++;
                    $freed += $size;
                }
            }
            $message = $deleted > 0
                ? "<div class='alert alert-success'><i class='bi bi-check-circle-fill me-2'></i>{$deleted} fichier(s) effacé(s), " . maint_size($freed) . " libérés.</div>"
                : "<div class='alert alert-warning'><i class='bi bi-info-circle me-2'></i>Aucun fichier effacé.</div>";
        }
        $orphans = maint_find_orphans($pdo, $docDir);
    } catch (Throwable $e) {
        $error = 'Erreur : ' . $e->getMessage();
    }
}

$totalSize = array_sum($orphans);

$pageTitle  = 'Fichiers inutilisés';
$breadcrumb = [['label' => 'Fichiers inutilisés']];
$activePage = 'maintenance-fichiers';
require_once __DIR__ . '/admin_layout_top.php';
?>

<style>
.orphan-summary { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.orphan-summary .stat { background: var(--primary-soft); border-radius: 10px; padding: 12px 18px; }
.orphan-summary .stat strong { display: block; font-family: var(--font-heading); font-size: 20px; color: var(--navy); }
.orphan-summary .stat span { font-size: 12.5px; color: var(--muted); }
.orphan-table td { vertical-align: middle; }
.orphan-table .file-name { word-break: break-all; }
.orphan-table .bi-file-earmark-pdf { color: #c82333; }
.orphan-table .bi-file-earmark-image { color: var(--primary); }
.orphan-actions { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
</style>

<div class="page-header">
    <div>
        <h1><i class="bi bi-file-earmark-x me-2" style="color:var(--accent)"></i>Fichiers inutilisés</h1>
        <p>Images et PDF du dossier des documentations qui ne servent plus à aucune fiche</p>
    </div>
</div>

<?= $message ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= maint_h($error) ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <i class="bi bi-folder2-open me-2" style="color:var(--accent)"></i>img/documentations
    </div>
    <div class="card-body p-4">
        <?php if (!$orphans): ?>
            <div class="alert alert-success mb-0">
                <i class="bi bi-check-circle-fill me-2"></i>Aucun fichier inutilisé : tout le dossier sert aux documentations du site.
            </div>
        <?php else: ?>
            <div class="orphan-summary">
                <div class="stat"><strong><?= count($orphans) ?></strong><span>fichier(s) inutilisé(s)</span></div>
                <div class="stat"><strong><?= maint_size($totalSize) ?></strong><span>d'espace occupé</span></div>
            </div>
            <p class="text-muted" style="font-size:14px">
                Ces fichiers ne sont liés à aucune documentation, ni cités dans un article ou les paramètres.
                Vérifiez-les avant de cocher ceux à effacer (un ancien PDF a pu être partagé par lien). Les fichiers protégés (comme <code>R1325 ONU.pdf</code>) n'apparaissent jamais ici.
            </p>

            <form method="post" data-confirm="Effacer les fichiers cochés ?"
                  data-confirm-text="Ils seront supprimés définitivement du serveur. Cette action est irréversible."
                  data-confirm-button="Oui, effacer">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <div class="table-responsive">
                    <table class="table admin-table orphan-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:40px"><input type="checkbox" class="form-check-input" id="checkAll" aria-label="Tout cocher"></th>
                                <th>Fichier</th>
                                <th style="width:110px">Taille</th>
                                <th style="width:150px">Modifié le</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orphans as $rel => $size):
                            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                            $icon = $ext === 'pdf' ? 'bi-file-earmark-pdf' : (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) ? 'bi-file-earmark-image' : 'bi-file-earmark');
                            $mtime = @filemtime($docDir . DIRECTORY_SEPARATOR . $rel);
                            $url = IMG_DIR . 'documentations/' . implode('/', array_map('rawurlencode', explode('/', $rel)));
                        ?>
                            <tr>
                                <td><input type="checkbox" class="form-check-input orphan-check" name="files[]" value="<?= maint_h($rel) ?>" aria-label="Cocher <?= maint_h($rel) ?>"></td>
                                <td class="file-name">
                                    <i class="bi <?= $icon ?> me-1"></i>
                                    <a href="<?= maint_h($url) ?>" target="_blank" rel="noopener"><?= maint_h($rel) ?></a>
                                </td>
                                <td><?= maint_size((int)$size) ?></td>
                                <td><?= $mtime ? date('d/m/Y H:i', $mtime) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="orphan-actions">
                    <span class="text-muted" style="font-size:13px" id="checkedInfo"></span>
                    <button type="submit" class="btn btn-danger" id="deleteBtn" disabled style="border-radius:8px;font-size:14px">
                        <i class="bi bi-trash me-1"></i> Effacer les fichiers cochés
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var all = document.getElementById('checkAll');
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.orphan-check'));
    var info = document.getElementById('checkedInfo');
    function refresh() {
        var n = boxes.filter(function (b) { return b.checked; }).length;
        if (info) info.textContent = n + ' fichier(s) coché(s) sur ' + boxes.length;
        var btn = document.getElementById('deleteBtn');
        if (btn) btn.disabled = n === 0;
        if (all) all.checked = n === boxes.length;
    }
    if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); refresh(); });
    boxes.forEach(function (b) { b.addEventListener('change', refresh); });
    refresh();
})();
</script>

<?php require_once __DIR__ . '/admin_layout_bottom.php'; ?>
