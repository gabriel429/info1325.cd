<?php
/**
 * Suppression d'une documentation : la fiche en base, puis son image de couverture
 * et son PDF dans img/documentations/ (ainsi que la copie .webp de l'image).
 *
 * Un fichier n'est jamais effacé s'il sert encore à une autre documentation
 * ou s'il est utilisé directement par une page du site (liste protégée ci-dessous).
 */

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

    $dir = realpath(__DIR__ . '/../img/documentations');
    if ($dir === false) {
        return $result;
    }

    $protected = sn_documentation_protected_files();
    $stillUsed = $pdo->prepare('SELECT COUNT(*) FROM documentations WHERE img = :f1 OR fichier_pdf = :f2');

    foreach ([$row['img'] ?? '', $row['fichier_pdf'] ?? ''] as $file) {
        $file = trim((string)$file);
        if ($file === '' || basename($file) !== $file || in_array($file, $protected, true)) {
            continue; // vide, chemin suspect ou fichier protégé
        }
        try {
            $stillUsed->execute([':f1' => $file, ':f2' => $file]);
            if ((int)$stillUsed->fetchColumn() > 0) {
                continue; // partagé avec une autre documentation
            }
        } catch (Throwable $e) {
            continue; // dans le doute, on garde le fichier
        }

        $path = $dir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path) && dirname(realpath($path)) === $dir && @unlink($path)) {
            $result['files'][] = $file;
        }
        if (is_file($path . '.webp')) {
            @unlink($path . '.webp');
        }
    }

    return $result;
}
