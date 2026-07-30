<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/db.php';

$q = trim((string) ($_GET['q'] ?? ''));
$rows = [];
$error = null;
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);

try {
    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            throw new RuntimeException('El registro indicado no es válido.');
        }

        $statement = $database->prepare('SELECT photo_path, background_path FROM curricula WHERE id = ?');
        $statement->bind_param('i', $id);
        $statement->execute();
        $curriculum = $statement->get_result()->fetch_assoc();
        if (!$curriculum) {
            throw new RuntimeException('El currículum ya no existe.');
        }

        $delete = $database->prepare('DELETE FROM curricula WHERE id = ?');
        $delete->bind_param('i', $id);
        $delete->execute();

        foreach (['photo_path', 'background_path'] as $field) {
            $path = $curriculum[$field];
            if (!$path || !str_starts_with($path, 'uploads/')) {
                continue;
            }
            $file = realpath(__DIR__ . '/' . $path);
            $uploads = realpath(__DIR__ . '/uploads');
            if ($file && $uploads && str_starts_with($file, $uploads . DIRECTORY_SEPARATOR)) {
                @unlink($file);
            }
        }

        $_SESSION['notice'] = 'Currículum eliminado correctamente.';
        header('Location: curriculums.php');
        exit;
    }

    $statement = $database->prepare(
        'SELECT id, full_name, email, updated_at
         FROM curricula
         WHERE full_name LIKE CONCAT("%", ?, "%")
         ORDER BY updated_at DESC, id DESC'
    );
    $statement->bind_param('s', $q);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $exception) {
    $error = 'No se pudo consultar la base de datos: ' . $exception->getMessage();
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Currículums guardados</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div>
        <h1>Generador de currículum</h1>
        <p>Administra los currículums guardados en este equipo.</p>
    </div>
    <nav aria-label="Navegación principal">
        <a href="index.php">Crear currículum</a>
        <a class="active" href="curriculums.php">Buscar currículum</a>
    </nav>
</header>

<?php if ($notice): ?><div class="flash success" role="status"><?= e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>

<main class="directory">
    <section class="directory-card">
        <div class="directory-title">
            <div>
                <h2>Currículums</h2>
                <p>Busca, edita o elimina tus registros.</p>
            </div>
            <a class="button-link" href="index.php">+ Crear currículum</a>
        </div>

        <form class="search" method="get">
            <label class="sr-only" for="search-name">Buscar por nombre</label>
            <input id="search-name" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre">
            <button>Buscar</button>
            <?php if ($q !== ''): ?><a href="curriculums.php">Limpiar</a><?php endif; ?>
        </form>

        <?php if (!$error): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Actualización</th>
                        <th>Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="4" class="empty">No hay currículums que coincidan con la búsqueda.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= e($row['email'] ?: '—') ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($row['updated_at']))) ?></td>
                            <td class="row-actions">
                                <a class="table-link" href="index.php?id=<?= (int) $row['id'] ?>">Abrir / editar</a>
                                <form method="post" data-delete-form>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button class="danger-link" type="submit">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<script>
    document.querySelectorAll('[data-delete-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('¿Eliminar este currículum? Esta acción no se puede deshacer.')) {
                event.preventDefault();
            }
        });
    });
</script>
</body>
</html>
