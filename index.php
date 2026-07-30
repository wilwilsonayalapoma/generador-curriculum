<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/db.php';

const ENTRY_TYPES = ['hobbies', 'skills', 'experience', 'education', 'extra'];
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

function blankCurriculum(): array
{
    return [
        'id' => null,
        'full_name' => '',
        'profile' => '',
        'phone' => '',
        'email' => '',
        'social' => '',
        'license' => '',
        'hobbies' => '',
        'accent_color' => '#b91c1c',
        'accent_enabled' => 1,
        'sidebar_background' => 1,
        'sidebar_accent' => 0,
        'text_color' => '#172033',
        'font_family' => 'Arial',
        'paper_size' => 'a4',
        'background_fit' => 'cover',
        'photo_path' => null,
        'background_path' => null,
    ];
}

function loadSocials(mysqli $db, int $curriculumId): array
{
    $statement = $db->prepare(
        'SELECT network, custom_name, value
         FROM curriculum_socials
         WHERE curriculum_id = ?
         ORDER BY sort_order, id'
    );
    $statement->bind_param('i', $curriculumId);
    $statement->execute();

    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

function blankEntries(): array
{
    return array_fill_keys(ENTRY_TYPES, []);
}

function loadCurriculum(mysqli $db, int $id): ?array
{
    $statement = $db->prepare('SELECT * FROM curricula WHERE id = ?');
    $statement->bind_param('i', $id);
    $statement->execute();
    $curriculum = $statement->get_result()->fetch_assoc();

    return $curriculum ?: null;
}

function loadEntries(mysqli $db, int $curriculumId): array
{
    $entries = blankEntries();
    $statement = $db->prepare(
        'SELECT section_type, title, subtitle, entry_year, description
         FROM curriculum_entries
         WHERE curriculum_id = ?
         ORDER BY section_type, sort_order, id'
    );
    $statement->bind_param('i', $curriculumId);
    $statement->execute();

    foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $type = $row['section_type'];
        if (!isset($entries[$type])) {
            continue;
        }

        $entries[$type][] = match ($type) {
            'hobbies' => ['hobby' => $row['title'] ?? ''],
            'skills' => ['software' => $row['title'] ?? ''],
            'experience' => [
                'year' => $row['entry_year'] ?? '',
                'role' => $row['title'] ?? '',
                'company' => $row['subtitle'] ?? '',
                'description' => $row['description'] ?? '',
            ],
            'education' => [
                'level' => $row['title'] ?? '',
                'year' => $row['entry_year'] ?? '',
                'program' => $row['subtitle'] ?? '',
                'institution' => $row['description'] ?? '',
            ],
            'extra' => [
                'category' => $row['title'] ?? '',
                'title' => $row['subtitle'] ?? '',
                'year' => $row['entry_year'] ?? '',
                'description' => $row['description'] ?? '',
            ],
        };
    }

    return $entries;
}

function normalizedEntries(string $json): array
{
    $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new UnexpectedValueException('El contenido de los registros debe ser un objeto.');
    }
    $result = blankEntries();
    $fields = [
        'hobbies' => ['hobby'],
        'skills' => ['software'],
        'experience' => ['year', 'role', 'company', 'description'],
        'education' => ['level', 'year', 'program', 'institution'],
        'extra' => ['category', 'title', 'year', 'description'],
    ];

    foreach ($fields as $type => $allowedFields) {
        if (!isset($decoded[$type]) || !is_array($decoded[$type])) {
            continue;
        }

        foreach (array_slice($decoded[$type], 0, 100) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $clean = [];
            foreach ($allowedFields as $field) {
                $value = trim((string) ($item[$field] ?? ''));
                if ($field === 'year') {
                    $year = filter_var($value, FILTER_VALIDATE_INT);
                    $value = $year && $year >= 1900 && $year <= ((int) date('Y') + 10)
                        ? (string) $year
                        : '';
                }
                $clean[$field] = mb_substr($value, 0, $field === 'description' ? 5000 : 255);
            }

            if (array_filter($clean, static fn (string $value): bool => $value !== '')) {
                $result[$type][] = $clean;
            }
        }
    }

    return $result;
}

function normalizedSocials(string $json): array
{
    $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new UnexpectedValueException('La lista de redes sociales debe ser un arreglo.');
    }

    $allowed = ['whatsapp', 'tiktok', 'facebook', 'linkedin', 'instagram', 'youtube', 'other'];
    $result = [];
    foreach (array_slice($decoded, 0, 20) as $item) {
        if (!is_array($item)) {
            continue;
        }

        $network = strtolower(trim((string) ($item['network'] ?? '')));
        $customName = mb_substr(trim((string) ($item['custom_name'] ?? '')), 0, 60);
        $value = mb_substr(trim((string) ($item['value'] ?? '')), 0, 255);
        if (!in_array($network, $allowed, true) || $value === '') {
            continue;
        }
        if ($network === 'other' && $customName === '') {
            $customName = 'Otra red';
        }

        $result[] = ['network' => $network, 'custom_name' => $customName, 'value' => $value];
    }

    return $result;
}

function storeImage(array $file, ?string $currentPath, string $prefix): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $currentPath;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo recibir una de las imágenes.');
    }

    if (($file['size'] ?? 0) > MAX_IMAGE_BYTES) {
        throw new RuntimeException('Cada imagen debe pesar como máximo 5 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Las imágenes deben ser JPG, PNG o WebP.');
    }

    $uploadDirectory = __DIR__ . '/uploads';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('No se pudo crear el directorio de imágenes.');
    }

    $filename = $prefix . '-' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $relativePath = 'uploads/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $relativePath)) {
        throw new RuntimeException('No se pudo guardar una de las imágenes.');
    }

    return $relativePath;
}

function deleteLocalImage(?string $path): void
{
    if (!$path || !str_starts_with($path, 'uploads/')) {
        return;
    }

    $file = realpath(__DIR__ . '/' . $path);
    $uploadsRoot = realpath(__DIR__ . '/uploads');
    if ($file && $uploadsRoot && str_starts_with($file, $uploadsRoot . DIRECTORY_SEPARATOR)) {
        @unlink($file);
    }
}

function insertEntries(mysqli $db, int $curriculumId, array $entries): void
{
    $statement = $db->prepare(
        'INSERT INTO curriculum_entries
            (curriculum_id, section_type, title, subtitle, entry_year, description, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($entries as $type => $items) {
        foreach ($items as $order => $item) {
            $title = '';
            $subtitle = '';
            $description = '';
            $year = null;

            if ($type === 'hobbies') {
                $title = $item['hobby'];
            } elseif ($type === 'skills') {
                $title = $item['software'];
            } elseif ($type === 'experience') {
                $title = $item['role'];
                $subtitle = $item['company'];
                $description = $item['description'];
                $year = filter_var($item['year'], FILTER_VALIDATE_INT) ?: null;
            } elseif ($type === 'education') {
                $title = $item['level'];
                $subtitle = $item['program'];
                $description = $item['institution'];
                $year = filter_var($item['year'], FILTER_VALIDATE_INT) ?: null;
            } elseif ($type === 'extra') {
                $title = $item['category'];
                $subtitle = $item['title'];
                $description = $item['description'];
                $year = filter_var($item['year'], FILTER_VALIDATE_INT) ?: null;
            }

            $statement->bind_param(
                'isssisi',
                $curriculumId,
                $type,
                $title,
                $subtitle,
                $year,
                $description,
                $order
            );
            $statement->execute();
        }
    }
}

function insertSocials(mysqli $db, int $curriculumId, array $socials): void
{
    $statement = $db->prepare(
        'INSERT INTO curriculum_socials
            (curriculum_id, network, custom_name, value, sort_order)
         VALUES (?, ?, ?, ?, ?)'
    );

    foreach ($socials as $order => $social) {
        $statement->bind_param(
            'isssi',
            $curriculumId,
            $social['network'],
            $social['custom_name'],
            $social['value'],
            $order
        );
        $statement->execute();
    }
}

$errors = [];
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);
$curriculum = blankCurriculum();
$entries = blankEntries();
$socials = [];
$requestedId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;

try {
    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
        $current = $postedId ? loadCurriculum($database, $postedId) : null;
        if ($postedId && !$current) {
            throw new RuntimeException('El currículum que intentas editar ya no existe.');
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $accentColor = (string) ($_POST['accent_color'] ?? '#b91c1c');
        $textColor = (string) ($_POST['text_color'] ?? '#172033');
        $allowedFonts = ['Arial', 'Calibri', 'Georgia', 'Times New Roman', 'Verdana', 'Trebuchet MS', 'Courier New'];
        $fontFamily = (string) ($_POST['font_family'] ?? 'Arial');
        $paperSize = (string) ($_POST['paper_size'] ?? 'a4');
        $backgroundFit = (string) ($_POST['background_fit'] ?? 'cover');
        if ($fullName === '') {
            $errors[] = 'El nombre completo es obligatorio.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'El correo electrónico no tiene un formato válido.';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#b91c1c';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $textColor)) {
            $textColor = '#172033';
        }
        if (!in_array($fontFamily, $allowedFonts, true)) {
            $fontFamily = 'Arial';
        }
        if (!in_array($paperSize, ['a4', 'letter', 'oficio'], true)) {
            $paperSize = 'a4';
        }
        if (!in_array($backgroundFit, ['cover', 'contain', 'stretch'], true)) {
            $backgroundFit = 'cover';
        }

        try {
            $entries = normalizedEntries((string) ($_POST['entries_json'] ?? '{}'));
        } catch (JsonException | UnexpectedValueException) {
            $entries = blankEntries();
            $errors[] = 'Los registros dinámicos no tienen un formato válido.';
        }
        try {
            $socials = normalizedSocials((string) ($_POST['socials_json'] ?? '[]'));
        } catch (JsonException | UnexpectedValueException) {
            $socials = [];
            $errors[] = 'La lista de redes sociales no tiene un formato válido.';
        }

        $curriculum = [
            'id' => $postedId,
            'full_name' => mb_substr($fullName, 0, 150),
            'profile' => mb_substr(trim((string) ($_POST['profile'] ?? '')), 0, 10000),
            'phone' => mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 50),
            'email' => mb_substr($email, 0, 150),
            'social' => mb_substr(trim((string) ($_POST['social'] ?? '')), 0, 255),
            'license' => mb_substr(trim((string) ($_POST['license'] ?? '')), 0, 100),
            'hobbies' => mb_substr(
                implode(', ', array_column($entries['hobbies'], 'hobby')),
                0,
                255
            ),
            'accent_color' => $accentColor,
            'accent_enabled' => isset($_POST['accent_enabled']) ? 1 : 0,
            'sidebar_background' => isset($_POST['sidebar_background']) ? 1 : 0,
            'sidebar_accent' => isset($_POST['sidebar_accent']) ? 1 : 0,
            'text_color' => $textColor,
            'font_family' => $fontFamily,
            'paper_size' => $paperSize,
            'background_fit' => $backgroundFit,
            'photo_path' => $current['photo_path'] ?? null,
            'background_path' => $current['background_path'] ?? null,
        ];

        if (!$errors) {
            $newFiles = [];
            $database->begin_transaction();
            try {
                $photoPath = storeImage($_FILES['photo'] ?? [], $curriculum['photo_path'], 'photo');
                if ($photoPath !== $curriculum['photo_path']) {
                    $newFiles[] = $photoPath;
                }
                $backgroundPath = storeImage(
                    $_FILES['background'] ?? [],
                    $curriculum['background_path'],
                    'background'
                );
                if ($backgroundPath !== $curriculum['background_path']) {
                    $newFiles[] = $backgroundPath;
                }

                if ($postedId) {
                    $statement = $database->prepare(
                        'UPDATE curricula SET full_name=?, profile=?, phone=?, email=?, social=?,
                         license=?, hobbies=?, accent_color=?, accent_enabled=?, sidebar_accent=?,
                         sidebar_background=?, text_color=?, font_family=?, paper_size=?,
                         background_fit=?, photo_path=?, background_path=?
                         WHERE id=?'
                    );
                    $statement->bind_param(
                        'ssssssssiiissssssi',
                        $curriculum['full_name'],
                        $curriculum['profile'],
                        $curriculum['phone'],
                        $curriculum['email'],
                        $curriculum['social'],
                        $curriculum['license'],
                        $curriculum['hobbies'],
                        $curriculum['accent_color'],
                        $curriculum['accent_enabled'],
                        $curriculum['sidebar_accent'],
                        $curriculum['sidebar_background'],
                        $curriculum['text_color'],
                        $curriculum['font_family'],
                        $curriculum['paper_size'],
                        $curriculum['background_fit'],
                        $photoPath,
                        $backgroundPath,
                        $postedId
                    );
                    $statement->execute();
                    $curriculumId = $postedId;

                    $delete = $database->prepare('DELETE FROM curriculum_entries WHERE curriculum_id = ?');
                    $delete->bind_param('i', $curriculumId);
                    $delete->execute();
                } else {
                    $statement = $database->prepare(
                        'INSERT INTO curricula
                         (full_name, profile, phone, email, social, license, hobbies, accent_color,
                          accent_enabled, sidebar_accent, sidebar_background, text_color, font_family, paper_size,
                          background_fit, photo_path, background_path)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $statement->bind_param(
                        'ssssssssiiissssss',
                        $curriculum['full_name'],
                        $curriculum['profile'],
                        $curriculum['phone'],
                        $curriculum['email'],
                        $curriculum['social'],
                        $curriculum['license'],
                        $curriculum['hobbies'],
                        $curriculum['accent_color'],
                        $curriculum['accent_enabled'],
                        $curriculum['sidebar_accent'],
                        $curriculum['sidebar_background'],
                        $curriculum['text_color'],
                        $curriculum['font_family'],
                        $curriculum['paper_size'],
                        $curriculum['background_fit'],
                        $photoPath,
                        $backgroundPath
                    );
                    $statement->execute();
                    $curriculumId = (int) $database->insert_id;
                }

                insertEntries($database, $curriculumId, $entries);
                if ($postedId) {
                    $deleteSocials = $database->prepare('DELETE FROM curriculum_socials WHERE curriculum_id = ?');
                    $deleteSocials->bind_param('i', $curriculumId);
                    $deleteSocials->execute();
                }
                insertSocials($database, $curriculumId, $socials);
                $database->commit();
                if ($current) {
                    if ($photoPath !== $current['photo_path']) {
                        deleteLocalImage($current['photo_path']);
                    }
                    if ($backgroundPath !== $current['background_path']) {
                        deleteLocalImage($current['background_path']);
                    }
                }
                $_SESSION['notice'] = $postedId
                    ? 'Currículum actualizado correctamente.'
                    : 'Currículum guardado correctamente.';
                header('Location: index.php?id=' . $curriculumId);
                exit;
            } catch (Throwable $exception) {
                $database->rollback();
                foreach ($newFiles as $path) {
                    if ($path) {
                        @unlink(__DIR__ . '/' . $path);
                    }
                }
                throw $exception;
            }
        }
    } elseif ($requestedId) {
        $loaded = loadCurriculum($database, $requestedId);
        if ($loaded) {
            $curriculum = $loaded;
            $entries = loadEntries($database, $requestedId);
            if (!$entries['hobbies'] && trim((string) $loaded['hobbies']) !== '') {
                $legacyHobbies = preg_split(
                    '/\s*[,;\r\n]+\s*/',
                    trim((string) $loaded['hobbies']),
                    -1,
                    PREG_SPLIT_NO_EMPTY
                );
                $entries['hobbies'] = array_map(
                    static fn (string $hobby): array => ['hobby' => $hobby],
                    $legacyHobbies ?: [(string) $loaded['hobbies']]
                );
            }
            $socials = loadSocials($database, $requestedId);
        } else {
            $errors[] = 'No se encontró el currículum solicitado.';
        }
    }
} catch (Throwable $exception) {
    $errors[] = 'No se pudo completar la operación con la base de datos: ' . $exception->getMessage();
}

$initialData = json_encode(
    ['curriculum' => $curriculum, 'entries' => $entries, 'socials' => $socials],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
$year = (int) date('Y');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $curriculum['id'] ? 'Editar currículum' : 'Crear currículum' ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div>
        <h1>Generador de currículum</h1>
        <p>Crea, guarda y exporta tu currículum desde este equipo.</p>
    </div>
    <nav aria-label="Navegación principal">
        <a class="active" href="index.php">Crear currículum</a>
        <a href="curriculums.php">Buscar currículum</a>
    </nav>
</header>

<?php if ($notice): ?>
    <div class="flash success" role="status"><?= e($notice) ?></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="flash error" role="alert">
        <strong>Revisa lo siguiente:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<main class="layout">
    <form id="form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int) ($curriculum['id'] ?? 0) ?>">
        <input type="hidden" name="entries_json" id="entries-json" value="">
        <input type="hidden" name="socials_json" id="socials-json" value="">

        <div class="form-heading">
            <h2><?= $curriculum['id'] ? 'Editar currículum' : 'Nuevo currículum' ?></h2>
            <?php if ($curriculum['id']): ?><span>#<?= (int) $curriculum['id'] ?></span><?php endif; ?>
        </div>

        <h2>Datos personales</h2>
        <label>Nombre completo
            <input name="full_name" value="<?= e($curriculum['full_name']) ?>" maxlength="150" required>
        </label>
        <label>Perfil profesional
            <textarea name="profile" maxlength="10000" placeholder="Escribe una presentación profesional."><?= e($curriculum['profile']) ?></textarea>
        </label>
        <label>Teléfono
            <input name="phone" value="<?= e($curriculum['phone']) ?>" maxlength="50" type="tel">
        </label>
        <label>Correo electrónico
            <input name="email" value="<?= e($curriculum['email']) ?>" maxlength="150" type="email">
        </label>
        <label>Licencia de conducir
            <input name="license" value="<?= e($curriculum['license']) ?>" maxlength="100">
        </label>
        <h2>Diseño del currículum</h2>
        <label class="check-label">
            <input name="accent_enabled" type="checkbox" value="1"<?= $curriculum['accent_enabled'] ? ' checked' : '' ?>>
            Usar color principal
        </label>
        <label>Color principal
            <input name="accent_color" type="color" value="<?= e($curriculum['accent_color']) ?>">
        </label>
        <label class="check-label">
            <input name="sidebar_background" type="checkbox" value="1"<?= $curriculum['sidebar_background'] ? ' checked' : '' ?>>
            Mostrar fondo en el panel izquierdo
        </label>
        <label class="check-label">
            <input name="sidebar_accent" type="checkbox" value="1"<?= $curriculum['sidebar_accent'] ? ' checked' : '' ?>>
            Aplicar el color principal al panel izquierdo
        </label>
        <label>Color del texto
            <input name="text_color" type="color" value="<?= e($curriculum['text_color']) ?>">
        </label>
        <label>Fuente de letra
            <select name="font_family">
                <?php foreach (['Arial', 'Calibri', 'Georgia', 'Times New Roman', 'Verdana', 'Trebuchet MS', 'Courier New'] as $font): ?>
                    <option value="<?= e($font) ?>"<?= $curriculum['font_family'] === $font ? ' selected' : '' ?>><?= e($font) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tamaño del documento
            <select name="paper_size">
                <option value="a4"<?= $curriculum['paper_size'] === 'a4' ? ' selected' : '' ?>>A4 (210 × 297 mm)</option>
                <option value="letter"<?= $curriculum['paper_size'] === 'letter' ? ' selected' : '' ?>>Carta (216 × 279 mm)</option>
                <option value="oficio"<?= $curriculum['paper_size'] === 'oficio' ? ' selected' : '' ?>>Oficio (216 × 330 mm)</option>
            </select>
        </label>
        <label>Foto <small>JPG, PNG o WebP; máximo 5 MB.</small>
            <input name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        </label>
        <label>Imagen de fondo <small>JPG, PNG o WebP; máximo 5 MB.</small>
            <input name="background" type="file" accept="image/jpeg,image/png,image/webp">
        </label>
        <label>Ajuste de la imagen de fondo
            <select name="background_fit">
                <option value="cover"<?= $curriculum['background_fit'] === 'cover' ? ' selected' : '' ?>>Cubrir toda la hoja (puede recortar)</option>
                <option value="contain"<?= $curriculum['background_fit'] === 'contain' ? ' selected' : '' ?>>Mostrar imagen completa (puede dejar márgenes)</option>
                <option value="stretch"<?= $curriculum['background_fit'] === 'stretch' ? ' selected' : '' ?>>Estirar exactamente al tamaño de la hoja</option>
            </select>
        </label>

        <hr>
        <h2>Aficiones</h2>
        <div id="hobbies" class="items"></div>
        <button type="button" class="secondary" data-add="hobbies">Añadir afición</button>

        <h2>Redes sociales</h2>
        <div id="socials" class="items"></div>
        <button type="button" class="secondary" id="add-social">Añadir red social</button>

        <h2>Habilidades de software</h2>
        <div id="skills" class="items"></div>
        <button type="button" class="secondary" data-add="skills">Añadir habilidad</button>

        <h2>Experiencia laboral</h2>
        <div id="experience" class="items"></div>
        <button type="button" class="secondary" data-add="experience">Añadir experiencia</button>

        <h2>Educación</h2>
        <div id="education" class="items"></div>
        <button type="button" class="secondary" data-add="education">Añadir formación</button>

        <h2>Información adicional</h2>
        <div id="extra" class="items"></div>
        <button type="button" class="secondary" data-add="extra">Añadir registro</button>

        <div class="save-bar">
            <button type="submit"><?= $curriculum['id'] ? 'Guardar cambios' : 'Guardar currículum' ?></button>
            <a href="index.php">Limpiar / nuevo</a>
        </div>
    </form>

    <section class="preview-area" aria-label="Vista previa del currículum">
        <div class="actions">
            <button type="button" id="print-button">Descargar / imprimir PDF</button>
            <small>En la impresión, selecciona “Guardar como PDF”.</small>
        </div>
        <article id="cv" class="cv-sheet cv-source" aria-hidden="true">
            <aside>
                <h3>Perfil</h3>
                <p data-out="profile" data-empty="Tu perfil aparecerá aquí."></p>
                <h3>Contacto</h3>
                <p><a class="contact-link" data-out="phone" data-link="phone" data-empty="Teléfono"></a></p>
                <p><a class="contact-link" data-out="email" data-link="email" data-empty="Correo"></a></p>
                <p data-out="license" data-empty="Licencia"></p>
                <ul id="out-socials" class="social-list"></ul>
                <h3>Aficiones</h3>
                <ul id="out-hobbies"></ul>
                <h3>Software</h3>
                <ul id="out-skills"></ul>
            </aside>
            <div class="content">
                <div class="heading">
                    <div>
                        <h1 data-out="full_name" data-empty="Tu nombre"></h1>
                        <p>Currículum vitae</p>
                    </div>
                    <div class="photo">
                        <img id="photo" alt="Foto de perfil"<?= $curriculum['photo_path'] ? ' src="' . e($curriculum['photo_path']) . '"' : ' hidden' ?>>
                        <span>Foto</span>
                    </div>
                </div>
                <h3>Experiencia laboral</h3>
                <div id="out-experience"></div>
                <h3>Educación</h3>
                <div id="out-education"></div>
                <h3>Información complementaria</h3>
                <div id="out-extra"></div>
            </div>
        </article>
        <div id="cv-pages" class="cv-pages" aria-live="polite"></div>
    </section>
</main>

<script>
    const CURRENT_YEAR = <?= $year ?>;
    const INITIAL_DATA = <?= $initialData ?: '{"curriculum":{},"entries":{},"socials":[]}' ?>;
</script>
<script src="app.js"></script>
</body>
</html>
