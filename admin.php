<?php
require_once __DIR__ . '/config/db.php';

$message = '';
$error    = '';

function safeFileName(string $name): string {
    $base = pathinfo($name, PATHINFO_FILENAME);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $base);
    $safe = trim($safe, '._');
    if ($safe === '') {
        $safe = 'catalog';
    }
    return $safe . ($ext ? '.' . $ext : '');
}

$pdo = getDB();
$current = $pdo->query(
    'SELECT id, title, description, pdf_path FROM catalogs WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1'
)->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim((string)($_POST['title'] ?? ''));
    $pdfFile = $_FILES['pdf_file'] ?? null;

    if (!$pdfFile || !isset($pdfFile['tmp_name']) || !$pdfFile['tmp_name']) {
        $error = 'Please choose a PDF file to upload.';
    } elseif ($pdfFile['error'] !== UPLOAD_ERR_OK) {
        $error = 'There was a problem uploading the file.';
    } else {
        $fileType = mime_content_type($pdfFile['tmp_name']);
        if ($fileType !== 'application/pdf' && stripos($pdfFile['name'], '.pdf') === false) {
            $error = 'Only PDF files are allowed.';
        } else {
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $newName = safeFileName($pdfFile['name']);
            $targetPath = $uploadDir . '/' . $newName;
            $counter = 1;
            while (file_exists($targetPath)) {
                $targetPath = $uploadDir . '/' . pathinfo($newName, PATHINFO_FILENAME) . '_' . $counter . '.' . strtolower(pathinfo($newName, PATHINFO_EXTENSION));
                $counter++;
            }

            if (!move_uploaded_file($pdfFile['tmp_name'], $targetPath)) {
                $error = 'Hindi ma-save ang PDF file.';
            } else {
                $relativePdf = 'uploads/' . basename($targetPath);
                $title = $title !== '' ? $title : ($current['title'] ?? 'Andison Product Catalogue');

                if ($current) {
                    $stmt = $pdo->prepare(
                        'UPDATE catalogs
                         SET title = :title,
                             pdf_path = :pdf_path,
                             updated_at = NOW()
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':title' => $title,
                        ':pdf_path' => $relativePdf,
                        ':id' => $current['id'],
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO catalogs (title, pdf_path, cover_image, is_active, created_at, updated_at)
                         VALUES (:title, :pdf_path, NULL, 1, NOW(), NOW())'
                    );
                    $stmt->execute([
                        ':title' => $title,
                        ':pdf_path' => $relativePdf,
                    ]);
                }

                $message = 'The PDF file and active catalog were updated successfully.';
                $current = [
                    'id' => $current['id'] ?? 0,
                    'title' => $title,
                    'pdf_path' => $relativePdf,
                ];
            }
        }
    }
}

$pdo = getDB();
$current = $pdo->query(
    'SELECT id, title, description, pdf_path FROM catalogs WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1'
)->fetch();

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Catalog Upload</title>
    <style>
        :root {
            --bg: #0a0f2d;
            --panel: #121c45;
            --panel-2: #1b2967;
            --line: rgba(180, 210, 255, 0.3);
            --text: #ecf4ff;
            --muted: #b7c6ea;
            --accent: #5ea5ff;
            --success: #5dd299;
            --danger: #ff7b7b;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #0a0f2d 0%, #1b2967 100%);
            color: var(--text);
            padding: 32px 16px;
        }
        .wrap {
            max-width: 820px;
            margin: 0 auto;
            background: rgba(18, 28, 69, 0.95);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
        }
        h1 {
            margin: 0 0 8px;
            font-size: 2rem;
        }
        .subtitle {
            margin: 0 0 24px;
            color: var(--muted);
        }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert.success {
            background: rgba(93, 210, 153, 0.15);
            border: 1px solid rgba(93, 210, 153, 0.5);
            color: #ccffe1;
        }
        .alert.error {
            background: rgba(255, 123, 123, 0.1);
            border: 1px solid rgba(255, 123, 123, 0.5);
            color: #ffd1d1;
        }
        form {
            display: grid;
            gap: 18px;
        }
        .field {
            display: grid;
            gap: 8px;
        }
        label {
            font-weight: 700;
            color: var(--text);
        }
        input, textarea {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: rgba(255,255,255,0.04);
            color: var(--text);
            padding: 12px 14px;
            font-size: 1rem;
        }
        textarea {
            min-height: 110px;
            resize: vertical;
        }
        input[type='file'] {
            padding: 10px;
        }
        button {
            border: none;
            border-radius: 10px;
            padding: 14px 18px;
            font-size: 1rem;
            font-weight: 700;
            background: linear-gradient(135deg, #4fa0ff 0%, #6c6cff 100%);
            color: white;
            cursor: pointer;
        }
        .meta {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 16px;
            margin-top: 22px;
        }
        .meta h2 {
            margin-top: 0;
            margin-bottom: 12px;
            font-size: 1.2rem;
        }
        code {
            background: rgba(255,255,255,0.06);
            padding: 2px 6px;
            border-radius: 6px;
            word-break: break-all;
        }
        .small {
            color: var(--muted);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <h1>Catalog Admin</h1>
        <p class="subtitle">Upload and replace the active PDF used by the public catalogue page.</p>

        <?php if ($message): ?>
            <div class="alert success"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="field">
                <label for="title">Catalog Title</label>
                <input id="title" name="title" type="text" value="<?php echo htmlspecialchars($current['title'] ?? 'Andison Product Catalogue', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Andison Product Catalogue">
            </div>

            <div class="field">
                <label for="pdf_file">PDF File</label>
                <input id="pdf_file" name="pdf_file" type="file" accept="application/pdf" required>
            </div>

            <button type="submit">Save New Catalog PDF</button>
        </form>

        <div class="meta">
            <h2>Current Active Catalog</h2>
            <?php if ($current): ?>
                <p><strong>Title:</strong> <?php echo htmlspecialchars($current['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>PDF:</strong> <code><?php echo htmlspecialchars($current['pdf_path'] ?? '', ENT_QUOTES, 'UTF-8'); ?></code></p>
            <?php else: ?>
                <p class="small">There is no active catalog in the database yet.</p>
            <?php endif; ?>
            <p class="small">Public page: <code>http://localhost/product-catalog/product-catalog.php</code></p>
        </div>
    </div>
</body>
</html>
