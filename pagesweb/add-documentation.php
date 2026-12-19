<?php
require_once __DIR__ . '/session_bootstrap.php';

// 🔹 Inclusion des fichiers nécessaires
require_once __DIR__ . '/../configUrl.php';
require_once __DIR__ . '/../defConstLiens.php';
require_once $dateDbConnect; // contient $pdo
require_once __DIR__ . '/csrf_helper.php';
require_once __DIR__ . '/upload_helper.php';
require_once __DIR__ . '/documentation_files_helper.php';

// 🔒 Protection d'accès
if (!isset($_SESSION['user'])) {
    header('Location:' . URL_AUTHENTIFICATION);
    exit;
}

$message = "";

// 🔹 Ajout ou mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    try {
        $action = $_POST['action'] ?? 'create';

        if ($action === 'delete') {
            $id = (int)($_POST['doc_id'] ?? 0);
            sn_delete_documentation($pdo, $id);
            $message = "<div class='alert alert-warning alert-dismissible fade show'><i class='bi bi-trash-fill me-2'></i>Documentation supprimée avec succès.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            $titreDoc = trim($_POST['titreDoc']);
            $auteur = sn_documentation_author($_POST['auteur'] ?? '');
            $anneePub = $_POST['anneePub'] ?: null;
            $datePub = $_POST['datePub'];
            $pan = isset($_POST['pan']) ? (int)$_POST['pan'] : 0;

            $targetDir = __DIR__ . '/../img/documentations/';

            if ($action === 'update') {
            // MODE MODIFICATION
            $id = (int)$_POST['doc_id'];

            // Récupérer les fichiers existants
            $stmt = $pdo->prepare("SELECT img, fichier_pdf FROM documentations WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            // Upload nouveaux fichiers ou garder les anciens
            $newImg = uploadFile('img', $targetDir, ['image/jpeg', 'image/png', 'image/webp', 'image/jpg']);
            $newPdf = uploadFile('fichier_pdf', $targetDir, ['application/pdf']);
            $imgFile = $newImg ?? $existing['img'];
            $pdfFile = $newPdf ?? $existing['fichier_pdf'];

            $stmt = $pdo->prepare("UPDATE documentations
                    SET titreDoc=:titreDoc, auteur=:auteur, anneePub=:anneePub,
                        datePub=:datePub, pan=:pan, img=:img, fichier_pdf=:fichier_pdf
                    WHERE id=:id");

            $stmt->execute([
                ':titreDoc' => $titreDoc,
                ':auteur' => $auteur,
                ':anneePub' => $anneePub,
                ':datePub' => $datePub,
                ':pan' => $pan,
                ':img' => $imgFile,
                ':fichier_pdf' => $pdfFile,
                ':id' => $id
            ]);

            // Les anciens fichiers remplacés ne servent plus : on les efface
            sn_cleanup_replaced_documentation_files($pdo, $existing ?: [], $newImg, $newPdf);

            $message = "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle-fill me-2'></i><strong>Succès!</strong> La documentation a été modifiée avec succès.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            // MODE CRÉATION
            $imgFile = uploadFile('img', $targetDir, ['image/jpeg', 'image/png', 'image/webp', 'image/jpg']);
            $pdfFile = uploadFile('fichier_pdf', $targetDir, ['application/pdf']);

            $stmt = $pdo->prepare("
                INSERT INTO documentations (img, fichier_pdf, titreDoc, anneePub, datePub, auteur, pan, date_creation)
                VALUES (:img, :fichier_pdf, :titreDoc, :anneePub, :datePub, :auteur, :pan, NOW())
            ");

            $stmt->execute([
                ':img' => $imgFile,
                ':fichier_pdf' => $pdfFile,
                ':titreDoc' => $titreDoc,
                ':anneePub' => $anneePub,
                ':datePub' => $datePub,
                ':auteur' => $auteur,
                ':pan' => $pan
            ]);

            $message = "<div class='alert alert-success alert-dismissible fade show'><i class='bi bi-check-circle-fill me-2'></i><strong>Succès!</strong> La documentation a été ajoutée avec succès.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        }
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger alert-dismissible fade show'><i class='bi bi-exclamation-triangle-fill me-2'></i><strong>Erreur:</strong> " . htmlspecialchars($e->getMessage()) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}
// ---- Layout variables ----
$pageTitle  = 'Gestion des documentations';
$breadcrumb = [['label' => 'Documentation']];
$activePage = 'documentation';
require_once __DIR__ . '/admin_layout_top.php';
?>

<style>
.preview-container { position: relative; margin-top: 10px; }
.preview-image { max-width: 100%; max-height: 200px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,.1); }
.remove-preview { position: absolute; top: 5px; right: 5px; background: rgba(220,53,69,.9); color: #fff; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; }
.remove-preview:hover { background: #dc3545; }
.file-info { font-size: .85rem; color: #6c757d; margin-top: 5px; }
.section-header { margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid #e3e8ef; }
.section-header h5 { font-size: 14px; font-weight: 700; color: var(--navy, #0f2742); text-transform: uppercase; letter-spacing: .04em; }
.section-header h5 i { color: var(--accent); margin-right: 4px; }
.doc-card { border: 1px solid #e3e8ef; border-radius: 12px; overflow: hidden; box-shadow: none; transition: transform .2s, box-shadow .2s; }
.doc-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(15,39,66,.08); }
.doc-card .card-img-top { height: 180px; object-fit: cover; object-position: top; border-bottom: 1px solid #e3e8ef; }
.doc-card .card-title { font-size: 15px; font-weight: 600; line-height: 1.35; color: #0f2742; }
.doc-card .badge-pan { background: #fdf1d8; color: #8a5a00; font-weight: 600; }
.doc-card .card-footer { border-top: 1px solid #e3e8ef; }
.doc-card .doc-actions { display: flex; gap: 6px; }
.doc-card .doc-actions > * { flex: 1 1 0; }
.doc-card .doc-actions form { display: flex; }
.doc-card .doc-actions .btn { width: 100%; white-space: nowrap; }
.doc-form-actions { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
.doc-form-actions .btn { font-size: 14px; padding: 8px 18px; border-radius: 8px; }
@media (max-width: 575.98px) {
    .doc-form-actions { flex-direction: column-reverse; align-items: stretch; }
}
#editDocModal .modal-header { background: var(--primary-soft, #e7eef7); }
#editDocModal .modal-title { color: #0f2742; font-weight: 700; font-size: 16px; }
</style>

<div class="page-header">
    <div>
        <h1><i class="bi bi-file-earmark-text me-2" style="color:var(--accent)"></i>Gestion des documentations</h1>
        <p>Ajouter, modifier et supprimer les documents</p>
    </div>
</div>

<div class="admin-card mb-4">
    <div class="card-header">
        <i class="bi bi-file-earmark-plus me-2" style="color:var(--accent)"></i>Ajouter une documentation
    </div>
    <div class="card-body p-4">
            <?= $message ?>
            <form method="POST" enctype="multipart/form-data" id="docForm">
                <?= csrf_field() ?>

                <!-- Section 1: Informations de base -->
                <div class="section-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations de base</h5>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <i class="bi bi-file-text"></i> Titre de la documentation <span class="required">*</span>
                        </label>
                        <input type="text"
                               name="titreDoc"
                               id="titreDoc"
                               class="form-control"
                               required
                               maxlength="200"
                               placeholder="Ex: Plan d'Action National 2023-2025">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">
                            <i class="bi bi-person"></i> Auteur
                        </label>
                        <input type="text"
                               name="auteur"
                               class="form-control"
                               value="Secrétariat National 1325"
                               placeholder="Nom de l'auteur">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">
                            <i class="bi bi-calendar3"></i> Année de publication
                        </label>
                        <input type="number"
                               name="anneePub"
                               class="form-control"
                               min="1900"
                               max="2099"
                               value="<?= date('Y') ?>"
                               placeholder="<?= date('Y') ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">
                            <i class="bi bi-calendar-event"></i> Date de publication <span class="required">*</span>
                        </label>
                        <input type="date"
                               name="datePub"
                               class="form-control"
                               value="<?= date('Y-m-d') ?>"
                               required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">
                            <i class="bi bi-flag"></i> Type PAN
                        </label>
                        <select name="pan" class="form-select">
                            <option value="0">Non-PAN</option>
                            <option value="1">PAN (Plan d'Action National)</option>
                        </select>
                    </div>
                </div>

                <!-- Section 2: Fichiers -->
                <div class="section-header mt-4">
                    <h5 class="mb-0"><i class="bi bi-folder2-open"></i> Fichiers</h5>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <i class="bi bi-image"></i> Image de couverture
                        </label>
                        <input type="file"
                               name="img"
                               id="img"
                               class="form-control"
                               accept="image/jpeg,image/png,image/jpg,image/webp"
                               onchange="previewImage(this, 'preview-img')">
                        <div class="file-info">Formats acceptés: JPG, PNG, WEBP (Max: 5 MB)</div>
                        <div id="preview-img" class="preview-container"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <i class="bi bi-file-earmark-pdf"></i> Fichier PDF
                        </label>
                        <input type="file"
                               name="fichier_pdf"
                               id="fichier_pdf"
                               class="form-control"
                               accept="application/pdf"
                               onchange="previewPDF(this)">
                        <div class="file-info">Format accepté: PDF (Max: 20 MB)</div>
                        <div id="pdf-info" class="alert alert-info mt-2 d-none">
                            <i class="bi bi-file-pdf"></i> <span id="pdf-name"></span>
                        </div>
                    </div>
                </div>

                <!-- Boutons d'action -->
                <hr class="mt-4 mb-4">
                <div class="doc-form-actions">
                    <button type="reset" class="btn btn-outline-secondary" data-confirm="Réinitialiser le formulaire ?" data-confirm-text="Les informations saisies seront effacées." data-confirm-button="Oui, réinitialiser">
                        <i class="bi bi-arrow-counterclockwise"></i> Réinitialiser
                    </button>
                    <button type="submit" class="btn btn-admin-primary px-4">
                        <i class="bi bi-check-circle"></i> Enregistrer la documentation
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 📋 Liste des documentations existantes -->
    <div class="admin-card">
        <div class="card-header">
            <i class="bi bi-files me-2" style="color:var(--accent)"></i>Documentations publiées
        </div>
        <div class="card-body p-4">
            <?php
            try {
                // Récupérer toutes les documentations
                $stmt = $pdo->query("SELECT * FROM documentations ORDER BY datePub DESC");
                $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($docs) > 0): ?>
                    <div class="row">
                        <?php foreach ($docs as $doc): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card doc-card h-100">
                                    <?php if (!empty($doc['img'])): ?>
                                        <img src="<?= IMG_DIR ?>documentations/<?= htmlspecialchars($doc['img']) ?>"
                                             class="card-img-top"
                                             loading="lazy"
                                             alt="<?= htmlspecialchars($doc['titreDoc']) ?>">
                                    <?php else: ?>
                                        <div class="card-img-top d-flex align-items-center justify-content-center"
                                             style="background: #e7eef7;">
                                            <i class="bi bi-file-earmark-text" style="font-size: 64px; color: #164e87;"></i>
                                        </div>
                                    <?php endif; ?>

                                    <div class="card-body">
                                        <?php if ($doc['pan'] == 1): ?>
                                            <span class="badge badge-pan mb-2">
                                                <i class="bi bi-star-fill"></i> PAN
                                            </span>
                                        <?php endif; ?>

                                        <h5 class="card-title">
                                            <?= htmlspecialchars($doc['titreDoc']) ?>
                                        </h5>

                                        <p class="card-text">
                                            <small class="text-muted">
                                                <i class="bi bi-person"></i> <?= htmlspecialchars($doc['auteur'] ?? 'N/A') ?><br>
                                                <i class="bi bi-calendar"></i> <?= date('d/m/Y', strtotime($doc['datePub'])) ?>
                                                <?php if ($doc['anneePub']): ?>
                                                    (<?= htmlspecialchars($doc['anneePub']) ?>)
                                                <?php endif; ?>
                                            </small>
                                        </p>
                                    </div>

                                    <div class="card-footer bg-transparent">
                                        <div class="doc-actions">
                                            <?php if (!empty($doc['fichier_pdf'])): ?>
                                                <a href="<?= IMG_DIR ?>documentations/<?= htmlspecialchars($doc['fichier_pdf']) ?>"
                                                   class="btn btn-sm btn-outline-primary"
                                                   target="_blank"
                                                   title="Télécharger PDF">
                                                    <i class="bi bi-file-pdf"></i> PDF
                                                </a>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-outline-secondary editDocBtn"
                                                    title="Modifier"
                                                    data-doc='<?= htmlspecialchars(json_encode($doc), ENT_QUOTES, 'UTF-8') ?>'>
                                                <i class="bi bi-pencil"></i> Modifier
                                            </button>
                                            <form method="POST" class="d-inline"
                                                  data-confirm="Supprimer cette documentation ?" data-confirm-text="La fiche, son image et son PDF seront supprimés. Cette action est irréversible.">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="doc_id" value="<?= htmlspecialchars($doc['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                    <i class="bi bi-trash"></i> Supprimer
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="alert alert-info mt-4">
                        <i class="bi bi-info-circle"></i>
                        <strong><?= count($docs) ?></strong> documentation(s) disponible(s).
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        Aucune documentation disponible pour le moment.
                    </div>
                <?php endif;

            } catch (Exception $e) {
                echo "<div class='alert alert-danger'>Erreur lors du chargement des documentations : " . htmlspecialchars($e->getMessage()) . "</div>";
            }
            ?>
        </div>
</div>

<!-- Modal de modification -->
<div class="modal fade" id="editDocModal" tabindex="-1" aria-labelledby="editDocModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editDocModalLabel">
                    <i class="bi bi-pencil-square"></i> Modifier la documentation
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data" id="editDocForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="doc_id" id="edit_doc_id">

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">
                                <i class="bi bi-file-text"></i> Titre <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="titreDoc" id="edit_titreDoc" class="form-control" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-person"></i> Auteur
                            </label>
                            <input type="text" name="auteur" id="edit_auteur" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-calendar3"></i> Année
                            </label>
                            <input type="number" name="anneePub" id="edit_anneePub" class="form-control" min="1900" max="2099">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-calendar-event"></i> Date <span class="text-danger">*</span>
                            </label>
                            <input type="date" name="datePub" id="edit_datePub" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                <i class="bi bi-flag"></i> Type
                            </label>
                            <select name="pan" id="edit_pan" class="form-select">
                                <option value="0">Non-PAN</option>
                                <option value="1">PAN</option>
                            </select>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Laissez vide pour garder les fichiers actuels
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-image"></i> Nouvelle image
                            </label>
                            <input type="file" name="img" class="form-control" accept="image/*">
                            <small class="text-muted" id="edit_img_current"></small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">
                                <i class="bi bi-file-pdf"></i> Nouveau PDF
                            </label>
                            <input type="file" name="fichier_pdf" class="form-control" accept="application/pdf">
                            <small class="text-muted" id="edit_pdf_current"></small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Annuler
                        </button>
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="bi bi-check-circle"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Prévisualisation image
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    preview.innerHTML = '';

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const container = document.createElement('div');
            container.className = 'preview-container';

            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'preview-image';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'remove-preview';
            removeBtn.innerHTML = '&times;';
            removeBtn.onclick = function() {
                preview.innerHTML = '';
                input.value = '';
            };

            container.appendChild(img);
            container.appendChild(removeBtn);
            preview.appendChild(container);
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Prévisualisation PDF
function previewPDF(input) {
    const pdfInfo = document.getElementById('pdf-info');
    const pdfName = document.getElementById('pdf-name');

    if (input.files && input.files[0]) {
        pdfName.textContent = input.files[0].name;
        pdfInfo.classList.remove('d-none');
    } else {
        pdfInfo.classList.add('d-none');
    }
}

// Gestion modification
document.addEventListener('DOMContentLoaded', function() {
    const editButtons = document.querySelectorAll('.editDocBtn');

    editButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const doc = JSON.parse(this.getAttribute('data-doc'));

            document.getElementById('edit_doc_id').value = doc.id;
            document.getElementById('edit_titreDoc').value = doc.titreDoc || '';
            document.getElementById('edit_auteur').value = doc.auteur || '';
            document.getElementById('edit_anneePub').value = doc.anneePub || '';
            document.getElementById('edit_datePub').value = doc.datePub || '';
            document.getElementById('edit_pan').value = doc.pan || 0;

            document.getElementById('edit_img_current').textContent = doc.img ? 'Actuelle: ' + doc.img : 'Aucune';
            document.getElementById('edit_pdf_current').textContent = doc.fichier_pdf ? 'Actuel: ' + doc.fichier_pdf : 'Aucun';

            const editModal = new bootstrap.Modal(document.getElementById('editDocModal'));
            editModal.show();
        });
    });

    // Indicateur de chargement
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (e.defaultPrevented) return; // envoi suspendu (confirmation en attente ou annulée)
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Traitement…';
            }
        });
    });

    // Auto-scroll vers message
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        alerts[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
});
</script>

<?php require_once __DIR__ . '/admin_layout_bottom.php'; ?>
