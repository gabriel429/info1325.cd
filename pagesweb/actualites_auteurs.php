<?php
/**
 * Administration : harmoniser les signatures (auteurs) des articles.
 * Liste chaque signature avec son nombre d'articles ; on saisit le nouveau nom
 * à côté de celles à renommer, puis on applique en une fois.
 */
require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once __DIR__ . '/auth_check.php';
require_once $dateDbConnect; // $pdo
require_once __DIR__ . '/csrf_helper.php';
require_once __DIR__ . '/actualites_helper.php';

$message = '';

function auteurs_list(PDO $pdo): array
{
    return $pdo->query(
        "SELECT TRIM(COALESCE(auteur, '')) AS nom, COUNT(*) AS nb
         FROM actualites
         GROUP BY TRIM(COALESCE(auteur, ''))
         ORDER BY nb DESC, nom ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'rename') {
    csrf_verify();
    $olds = (array)($_POST['old'] ?? []);
    $news = (array)($_POST['new'] ?? []);
    $update = $pdo->prepare("UPDATE actualites SET auteur = :new WHERE TRIM(COALESCE(auteur, '')) = :old");
    $renamed = 0;
    $articles = 0;
    foreach ($olds as $i => $old) {
        $old = trim((string)$old);
        $new = trim(actualite_normalize_utf8((string)($news[$i] ?? '')));
        if ($new === '' || $new === $old) {
            continue; // laissé tel quel
        }
        $new = actualite_clean_author(mb_substr($new, 0, 150));
        $update->execute([':new' => $new, ':old' => $old]);
        if ($update->rowCount() > 0) {
            $renamed++;
            $articles += $update->rowCount();
        }
    }
    $message = $renamed > 0
        ? "<div class='alert alert-success'><i class='bi bi-check-circle-fill me-2'></i>{$renamed} signature(s) renommée(s), {$articles} article(s) mis à jour.</div>"
        : "<div class='alert alert-info'><i class='bi bi-info-circle me-2'></i>Aucun changement : saisissez un nouveau nom à côté des signatures à renommer.</div>";
}

$auteurs = auteurs_list($pdo);

$pageTitle  = 'Auteurs des articles';
$breadcrumb = [['label' => 'Actualités', 'url' => URL_ADDACTUALITES], ['label' => 'Auteurs']];
$activePage = 'actualites';
require_once __DIR__ . '/admin_layout_top.php';
?>

<style>
.authors-table td { vertical-align: middle; }
.authors-table .author-name { font-weight: 600; color: var(--navy); }
.authors-table .author-name.is-empty { font-weight: 400; font-style: italic; color: var(--muted); }
.authors-table .count-badge { display: inline-block; min-width: 32px; text-align: center; padding: 2px 8px; border-radius: 999px; background: var(--primary-soft); color: var(--primary); font-weight: 600; font-size: 13px; }
.authors-actions { display: flex; justify-content: flex-end; margin-top: 16px; }
</style>

<div class="page-header">
    <div>
        <h1><i class="bi bi-person-lines-fill me-2" style="color:var(--accent)"></i>Auteurs des articles</h1>
        <p>Harmoniser les signatures affichées sous les articles</p>
    </div>
    <a href="<?= URL_ADDACTUALITES ?>" class="btn btn-outline-secondary" style="border-radius:8px;font-size:14px"><i class="bi bi-arrow-left me-1"></i>Retour aux actualités</a>
</div>

<?= $message ?>

<div class="admin-card">
    <div class="card-header">
        <i class="bi bi-pencil-square me-2" style="color:var(--accent)"></i>Signatures utilisées
    </div>
    <div class="card-body p-4">
        <?php if (!$auteurs): ?>
            <div class="alert alert-info mb-0">Aucun article enregistré.</div>
        <?php else: ?>
            <p class="text-muted" style="font-size:14px">
                Saisissez le nouveau nom à côté des signatures à renommer, puis cliquez sur « Appliquer ».
                Laissez le champ vide pour ne rien changer. Une adresse e-mail est remplacée par « Secrétariat National 1325 ».
            </p>
            <form method="post" data-confirm="Renommer ces signatures ?" data-confirm-variant="primary"
                  data-confirm-text="Tous les articles concernés seront mis à jour." data-confirm-button="Oui, appliquer">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="rename">
                <datalist id="authorNames">
                    <?php foreach ($auteurs as $a): if ($a['nom'] !== '' && strpos($a['nom'], '@') === false): ?>
                        <option value="<?= actualite_escape($a['nom']) ?>">
                    <?php endif; endforeach; ?>
                    <option value="Secrétariat National 1325">
                </datalist>
                <div class="table-responsive">
                    <table class="table admin-table authors-table mb-0">
                        <thead>
                            <tr>
                                <th>Signature actuelle</th>
                                <th style="width:110px">Articles</th>
                                <th style="width:42%">Renommer en</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($auteurs as $i => $a): ?>
                            <tr>
                                <td>
                                    <?php if ($a['nom'] === ''): ?>
                                        <span class="author-name is-empty">(vide, affiché « Secrétariat National 1325 »)</span>
                                    <?php else: ?>
                                        <span class="author-name"><?= actualite_escape($a['nom']) ?></span>
                                    <?php endif; ?>
                                    <input type="hidden" name="old[<?= $i ?>]" value="<?= actualite_escape($a['nom']) ?>">
                                </td>
                                <td><span class="count-badge"><?= (int)$a['nb'] ?></span></td>
                                <td>
                                    <input type="text" class="form-control form-control-sm" name="new[<?= $i ?>]"
                                           list="authorNames" maxlength="150" placeholder="Laisser vide pour garder"
                                           aria-label="Nouveau nom pour <?= actualite_escape($a['nom'] ?: 'signature vide') ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="authors-actions">
                    <button type="submit" class="btn btn-admin-primary"><i class="bi bi-check2-circle me-1"></i>Appliquer</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/admin_layout_bottom.php'; ?>
