<?php
/**
 * Fichiers des documentations (img/documentations/) : effacement de l'image de
 * couverture, de sa copie .webp et du PDF quand une fiche est supprimée ou quand
 * l'un de ses fichiers est remplacé.
 *
 * Un fichier n'est jamais effacé s'il sert encore à une autre documentation
 * ou s'il est utilisé directement par une page du site (liste protégée ci-dessous).
 */

/** Auteur affichable : jamais une adresse e-mail ni une valeur vide. */
function sn_documentation_author(?string $author): string
{
    $author = trim((string)$author);
    return ($author === '' || strpos($author, '@') !== false) ? 'Secrétariat National 1325' : $author;
}

function sn_documentation_protected_files(): array
{
    return [
        'R1325 ONU.pdf', // lien direct sur la page Résolution 1325
    ];
}

/**
 * @return array{deleted: bool, files: string[]}  fiche supprimée ? + fichiers effacés
 */
function sn_delete_documentation(PDO $pdo, int $id): array
{
    $result = ['deleted' => false, 'files' => []];
    if ($id <= 0) {
        return $result;
    }

    $stmt = $pdo->prepare('SELECT img, fichier_pdf FROM documentations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return $result;
    }

    $del = $pdo->prepare('DELETE FROM documentations WHERE id = :id');
    $del->execute([':id' => $id]);
    $result['deleted'] = $del->rowCount() > 0;
    if (!$result['deleted']) {
        return $result;
    }

    foreach ([$row['img'] ?? '', $row['fichier_pdf'] ?? ''] as $file) {
        if (sn_remove_documentation_file($pdo, (string)$file)) {
            $result['files'][] = $file;
        }
    }

    return $result;
}

/**
 * Efface un fichier de img/documentations/ (et sa copie .webp) s'il n'est plus
 * utilisé par aucune documentation et n'est pas protégé.
 */
function sn_remove_documentation_file(PDO $pdo, string $file): bool
{
    $file = trim($file);
    if ($file === '' || basename($file) !== $file || in_array($file, sn_documentation_protected_files(), true)) {
        return false; // vide, chemin suspect ou fichier protégé
    }

    try {
        $stillUsed = $pdo->prepare('SELECT COUNT(*) FROM documentations WHERE img = :f1 OR fichier_pdf = :f2');
        $stillUsed->execute([':f1' => $file, ':f2' => $file]);
        if ((int)$stillUsed->fetchColumn() > 0) {
            return false; // encore utilisé par une fiche
        }
    } catch (Throwable $e) {
        return false; // dans le doute, on garde le fichier
    }

    $dir = realpath(__DIR__ . '/../img/documentations');
    if ($dir === false) {
        return false;
    }
    $path = $dir . DIRECTORY_SEPARATOR . $file;
    $removed = false;
    if (is_file($path) && dirname(realpath($path)) === $dir) {
        $removed = @unlink($path);
    }
    if (is_file($path . '.webp')) {
        @unlink($path . '.webp');
    }
    return $removed;
}

/**
 * Après une modification : efface les anciens fichiers qui ont été remplacés.
 *
 * @param array       $old     ['img' => ..., 'fichier_pdf' => ...] avant la modification
 * @param string|null $newImg  nouvelle image téléversée (null si inchangée)
 * @param string|null $newPdf  nouveau PDF téléversé (null si inchangé)
 */
function sn_cleanup_replaced_documentation_files(PDO $pdo, array $old, ?string $newImg, ?string $newPdf): void
{
    $oldImg = (string)($old['img'] ?? '');
    $oldPdf = (string)($old['fichier_pdf'] ?? '');
    if ($newImg !== null && $newImg !== '' && $oldImg !== '' && $newImg !== $oldImg) {
        sn_remove_documentation_file($pdo, $oldImg);
    }
    if ($newPdf !== null && $newPdf !== '' && $oldPdf !== '' && $newPdf !== $oldPdf) {
        sn_remove_documentation_file($pdo, $oldPdf);
    }
}
