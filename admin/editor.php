<?php
/**
 * Editor Konten Halaman Visual (WYSIWYG Modern - Seperti Microsoft Word)
 * PPID Kanwil Kementerian Agama Provinsi Kalimantan Utara
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/menu_helper.php';

// =========================================================================
// Handler AJAX: Upload Berkas Dokumen / PDF (Chunked & Standard)
// Wajib diletakkan SEBELUM validasi $slug agar request AJAX upload tidak terkena redirect 302
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    $action = $_GET['action'];

    // 1. Upload Bertahap (Chunked Upload) - Menjamin file besar (SOP/KMA 5-50MB) berhasil tanpa terbentur limit 2MB php.ini
    if ($action === 'upload_pdf_chunk') {
        header('Content-Type: application/json');

        $uploadId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['upload_id'] ?? '');
        $chunkIndex = isset($_POST['chunk_index']) ? (int)$_POST['chunk_index'] : -1;
        $totalChunks = isset($_POST['total_chunks']) ? (int)$_POST['total_chunks'] : 0;
        $originalName = trim($_POST['filename'] ?? '');

        if (empty($uploadId) || $chunkIndex < 0 || $totalChunks <= 0 || empty($originalName) || !isset($_FILES['file_chunk'])) {
            echo json_encode(['success' => false, 'message' => 'Parameter upload chunk tidak valid atau potongan berkas kosong.']);
            exit;
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx'])) {
            echo json_encode(['success' => false, 'message' => 'Format file tidak diizinkan. Hanya berkas PDF (.pdf), Word (.doc/.docx), atau Excel (.xls/.xlsx).']);
            exit;
        }

        $tmpBaseDir = __DIR__ . '/../uploads/tmp_chunks';
        if (!is_dir($tmpBaseDir)) {
            @mkdir($tmpBaseDir, 0777, true);
        }

        // Bersihkan sampah chunk lama (> 2 jam yang lalu)
        $oldDirs = @glob($tmpBaseDir . '/*', GLOB_ONLYDIR);
        if ($oldDirs) {
            $nowTime = time();
            foreach ($oldDirs as $od) {
                if ($nowTime - @filemtime($od) > 7200) {
                    @array_map('unlink', glob("$od/*"));
                    @rmdir($od);
                }
            }
        }

        $chunkDir = $tmpBaseDir . '/' . $uploadId;
        if (!is_dir($chunkDir)) {
            @mkdir($chunkDir, 0777, true);
        }

        $chunkFile = $chunkDir . '/chunk_' . $chunkIndex;
        if (!move_uploaded_file($_FILES['file_chunk']['tmp_name'], $chunkFile)) {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan potongan berkas chunk ke server.']);
            exit;
        }

        // Periksa apakah semua potongan chunk sudah lengkap
        $allUploaded = true;
        for ($i = 0; $i < $totalChunks; $i++) {
            if (!file_exists($chunkDir . '/chunk_' . $i)) {
                $allUploaded = false;
                break;
            }
        }

        if (!$allUploaded) {
            echo json_encode(['success' => true, 'completed' => false, 'chunk' => $chunkIndex]);
            exit;
        }

        // Semua chunk lengkap -> Satukan ke file final di uploads/dokumen
        $uploadDir = __DIR__ . '/../uploads/dokumen';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $rawBaseName = pathinfo($originalName, PATHINFO_FILENAME);
        $cleanName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rawBaseName);
        $cleanName = preg_replace('/_+/', '_', $cleanName);
        $cleanName = substr(trim($cleanName, '_'), 0, 45);

        $newFileName = 'dokumen_' . date('Ymd_His') . '_' . rand(100, 999) . ($cleanName ? ('_' . $cleanName) : '') . '.' . $ext;
        $finalDestination = $uploadDir . '/' . $newFileName;

        $out = fopen($finalDestination, 'wb');
        if (!$out) {
            echo json_encode(['success' => false, 'message' => 'Gagal membuka berkas tujuan akhir untuk merakit dokumen.']);
            exit;
        }

        for ($i = 0; $i < $totalChunks; $i++) {
            $cFile = $chunkDir . '/chunk_' . $i;
            $in = fopen($cFile, 'rb');
            if ($in) {
                while (!feof($in)) {
                    fwrite($out, fread($in, 8192));
                }
                fclose($in);
                @unlink($cFile);
            }
        }
        fclose($out);
        @rmdir($chunkDir);

        $fileBytes = (int)@filesize($finalDestination);
        $formattedSize = $fileBytes > 1048576 ? (round($fileBytes / 1048576, 1) . ' MB') : (round($fileBytes / 1024) . ' KB');

        echo json_encode([
            'success' => true,
            'completed' => true,
            'url' => 'uploads/dokumen/' . $newFileName,
            'filename' => $newFileName,
            'original_name' => $rawBaseName,
            'size' => $formattedSize
        ]);
        exit;
    }

    // 2. Upload Langsung (Standar non-chunk)
    if ($action === 'upload_pdf') {
        header('Content-Type: application/json');
        if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['pdf_file']['error'] ?? 'NO_FILE';
            echo json_encode(['success' => false, 'message' => 'Gagal mengunggah berkas (Kode: ' . $errCode . '). Pastikan berkas dipilih.']);
            exit;
        }

        $file = $_FILES['pdf_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx'])) {
            echo json_encode(['success' => false, 'message' => 'Format file tidak diizinkan. Hanya berkas PDF, Word, atau Excel.']);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/dokumen';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $rawBaseName = pathinfo($file['name'], PATHINFO_FILENAME);
        $cleanName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rawBaseName);
        $cleanName = preg_replace('/_+/', '_', $cleanName);
        $cleanName = substr(trim($cleanName, '_'), 0, 45);
        $newFileName = 'dokumen_' . date('Ymd_His') . '_' . rand(100, 999) . ($cleanName ? ('_' . $cleanName) : '') . '.' . $ext;
        $destination = $uploadDir . '/' . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $webUrl = 'uploads/dokumen/' . $newFileName;
            $fileBytes = (int)$file['size'];
            $formattedSize = $fileBytes > 1048576 ? (round($fileBytes / 1048576, 1) . ' MB') : (round($fileBytes / 1024) . ' KB');

            echo json_encode([
                'success' => true,
                'completed' => true,
                'url' => $webUrl,
                'filename' => $newFileName,
                'original_name' => $rawBaseName,
                'size' => $formattedSize
            ]);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file ke server. Periksa hak akses folder uploads/dokumen.']);
            exit;
        }
    }
}

$slug = trim($_GET['slug'] ?? ($_POST['slug'] ?? ''));
if (empty($slug)) {
    header('Location: index.php?tab=menu');
    exit;
}

$successMsg = null;
$errorMsg = null;

// Tangani simpan konten via form submit standar (jika non-AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_save_page'])) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (!empty($title)) {
        if (save_page_content($slug, $title, $content)) {
            $successMsg = "Konten halaman <strong>" . htmlspecialchars($title) . "</strong> berhasil disimpan!";
        } else {
            $errorMsg = "Gagal menyimpan konten halaman. Silakan coba kembali.";
        }
    } else {
        $errorMsg = "Judul utama halaman wajib diisi.";
    }
}

// Ambil data konten halaman saat ini
$pageData = get_page_content($slug);
$defaultTitle = ucwords(str_replace('-', ' ', $slug));

// Cari judul resmi dari menu navigasi jika ada
$nav = get_ppid_navigation();
foreach ($nav as $m) {
    if (($m['slug'] ?? '') === $slug) {
        $defaultTitle = $m['title'];
        break;
    }
    if (!empty($m['submenus'])) {
        foreach ($m['submenus'] as $s) {
            if (($s['slug'] ?? '') === $slug) {
                $defaultTitle = $s['title'];
                break 2;
            }
        }
    }
}

$pageTitle = $pageData['title'] ?? $defaultTitle;
$pageContent = $pageData['content'] ?? ("<p>Tuliskan isi informasi dan konten resmi untuk halaman <strong>" . htmlspecialchars($defaultTitle) . "</strong> di sini.</p>");
$lastUpdated = $pageData['updated_at'] ?? date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<link rel="shortcut icon" href="../images/logo_kemenag.png" type="image/png">
<link rel="icon" href="../images/logo_kemenag.png" type="image/png">
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title>Editor Konten: <?php echo htmlspecialchars($pageTitle); ?> - Admin PPID</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="../assets/css/font-awesome.min.css">
<link rel="stylesheet" type="text/css" href="../assets/css/theme.css">
<link rel="stylesheet" type="text/css" href="../assets/css/style.min.css">
<link rel="stylesheet" type="text/css" href="../assets/css/summernote.min.css">
<style>
  body {
    background-color: #f1f5f9;
    color: #1e293b;
    font-family: 'Open Sans', sans-serif;
  }
  /* Editor Top Bar (Tanpa Navbar Admin) */
  .editor-top-bar {
    position: sticky;
    top: 0;
    z-index: 1000;
    height: 52px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
    padding: 0 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
  }
  .editor-bar-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    min-width: 0;
  }
  .editor-bar-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
  }
  .divider-v {
    width: 1px;
    height: 20px;
    background: #e2e8f0;
    display: inline-block;
  }
  .editor-doc-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  /* Lencana Kapsul */
  .badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 9999px;
    line-height: 1.3;
  }
  .badge-pill-page {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
  }
  .badge-pill-active {
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .badge-pill-active::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #22c55e;
    display: inline-block;
  }

  /* Action Buttons */
  .btn-modern-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    padding: 0 14px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 6px;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none !important;
    transition: all 0.15s ease;
    white-space: nowrap;
    outline: none !important;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
  }
  .btn-modern-action:active {
    transform: scale(0.97);
  }
  .btn-modern-accent {
    background: #006316;
    color: #ffffff !important;
    border-color: #006316;
  }
  .btn-modern-accent:hover {
    background: #004d11;
    border-color: #004d11;
    color: #ffffff !important;
  }
  .btn-modern-ghost {
    background: #ffffff;
    color: #334155 !important;
    border-color: #cbd5e1;
  }
  .btn-modern-ghost:hover {
    background: #f8fafc;
    color: #0f172a !important;
    border-color: #94a3b8;
  }

  /* Full Screen Document Workspace */
  .editor-fullscreen-workspace {
    width: 100%;
    max-width: 100%;
    padding: 16px 20px 40px;
    box-sizing: border-box;
  }
  .word-document-card {
    background: #ffffff;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    box-shadow: 0 1px 6px rgba(15, 23, 42, 0.04);
    padding: 22px 26px 28px;
    width: 100%;
    box-sizing: border-box;
  }

  /* Title Input */
  .doc-title-input {
    font-family: 'Oswald', 'Open Sans', sans-serif;
    font-size: 18px;
    font-weight: 700;
    color: #006316;
    height: 44px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    padding: 8px 16px;
    background: #ffffff;
    transition: all 0.2s ease;
  }
  .doc-title-input:focus {
    border-color: #006316;
    box-shadow: 0 0 0 2px rgba(0, 99, 22, 0.12);
    outline: none;
  }

  /* Summernote Visual Editor Sticky Ribbon Toolbar */
  .note-editor.note-frame {
    border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important;
    box-shadow: inset 0 1px 2px rgba(0,0,0,0.02) !important;
    background: #ffffff !important;
    margin-top: 10px;
  }
  .note-editor .note-toolbar {
    background: #f8fafc !important;
    border-bottom: 1px solid #e2e8f0 !important;
    padding: 8px 10px !important;
    border-radius: 7px 7px 0 0 !important;
    position: sticky;
    top: 52px;
    z-index: 50;
  }
  .note-editor .btn-default {
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    color: #334155 !important;
    font-size: 12px !important;
    padding: 5px 9px !important;
    border-radius: 4px !important;
    transition: all 0.15s ease;
    box-shadow: 0 1px 2px rgba(0,0,0,0.02);
  }
  .note-editor .btn-default:hover,
  .note-editor .btn-default:focus {
    background: #f1f5f9 !important;
    color: #0f172a !important;
    border-color: #94a3b8 !important;
  }
  .note-editor .btn-default.active {
    background: #e2e8f0 !important;
    color: #006316 !important;
    border-color: #006316 !important;
    font-weight: 700;
  }
  .note-editor .note-editable {
    background: #ffffff !important;
    padding: 35px 40px !important;
    min-height: 560px;
    font-family: 'Open Sans', sans-serif !important;
    font-size: 15px !important;
    line-height: 1.8 !important;
    color: #1e293b !important;
  }
  .note-editor .note-editable p {
    margin-bottom: 14px;
    line-height: 1.8;
  }
  .note-editor .note-editable h1,
  .note-editor .note-editable h2,
  .note-editor .note-editable h3,
  .note-editor .note-editable h4 {
    color: #006316 !important;
    font-weight: 700 !important;
    font-family: 'Oswald', sans-serif;
    margin-top: 22px;
    margin-bottom: 12px;
  }
  .note-editor .note-editable table {
    width: 100% !important;
    margin: 16px 0 !important;
    border-collapse: collapse !important;
    table-layout: fixed;
  }
  .note-editor .note-editable table th,
  .note-editor .note-editable table td {
    border: 1px solid #cbd5e1 !important;
    padding: 10px 14px !important;
    position: relative;
    box-sizing: border-box;
    word-break: break-word;
    transition: background 0.1s ease;
  }
  /* Tema Header PPID (Default) */
  .note-editor .note-editable table th,
  .note-editor .note-editable table.table-theme-ppid th {
    background-color: #f1f5f9 !important;
    font-weight: 700 !important;
    color: #006316 !important;
    border-bottom: 2px solid #006316 !important;
  }
  /* Tema Header Solid Hijau */
  .note-editor .note-editable table.table-theme-solid-green th {
    background-color: #006316 !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    border-bottom: 2px solid #004d11 !important;
  }
  /* Tema Header Abu-abu Netral */
  .note-editor .note-editable table.table-theme-gray th {
    background-color: #f8fafc !important;
    color: #1e293b !important;
    font-weight: 700 !important;
    border-bottom: 2px solid #cbd5e1 !important;
  }
  .note-editor .note-editable table tr:nth-child(even) td {
    background-color: rgba(248, 250, 252, 0.7);
  }
  .note-editor .note-editable table tr:hover td {
    background-color: rgba(0, 99, 22, 0.03);
  }

  /* Active Cell & Table Outline */
  .note-editor .note-editable table td.tbl-active-cell,
  .note-editor .note-editable table th.tbl-active-cell {
    outline: 2px solid #006316 !important;
    outline-offset: -2px;
    background-color: rgba(0, 99, 22, 0.08) !important;
  }

  /* Floating Table & Column Context Toolbar */
  .table-floating-bar {
    display: none;
    position: sticky;
    top: 98px;
    z-index: 100;
    background: #ffffff;
    border: 1.5px solid #006316;
    border-radius: 8px;
    box-shadow: 0 4px 18px rgba(0, 99, 22, 0.15);
    padding: 10px 14px;
    margin: 10px 0 16px;
    animation: fadeInSlide 0.2s ease;
  }
  @keyframes fadeInSlide {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .table-floating-bar .bar-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
  }
  .table-floating-bar .bar-group {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .table-floating-bar .bar-label {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .btn-table-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 4px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    cursor: pointer;
    transition: all 0.15s ease;
    line-height: 1.4;
  }
  .btn-table-pill:hover {
    background: #e2e8f0;
    color: #0f172a;
    border-color: #94a3b8;
  }
  .btn-table-pill.active {
    background: #006316;
    color: #ffffff;
    border-color: #006316;
  }
  .btn-table-pill-danger {
    background: #fef2f2;
    color: #dc2626;
    border-color: #fecaca;
  }
  .btn-table-pill-danger:hover {
    background: #fee2e2;
    color: #b91c1c;
    border-color: #fca5a5;
  }

  /* Preset Card in Modal */
  .btn-preset-table {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 14px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    cursor: pointer;
    text-align: left;
    transition: all 0.15s ease;
    width: 100%;
  }
  .btn-preset-table:hover {
    border-color: #94a3b8;
    background: #f1f5f9;
  }
  .btn-preset-table.active {
    border-color: #006316;
    background: #f0fdf4;
    box-shadow: 0 0 0 1px #006316;
  }
  .btn-preset-table i {
    font-size: 18px;
    color: #006316;
    margin-top: 2px;
  }
  .btn-preset-table strong {
    display: block;
    font-size: 13px;
    color: #0f172a;
  }
  .btn-preset-table small {
    display: block;
    font-size: 11px;
    color: #64748b;
  }

  .note-editor .note-editable blockquote {
    border-left: 4px solid #006316;
    background: #f8fafc;
    padding: 12px 18px;
    font-style: italic;
    color: #334155;
    margin: 16px 0;
  }
  .note-editor .note-editable .alert {
    padding: 14px 18px;
    border-radius: 8px;
    margin: 16px 0;
  }
  .note-editor .note-editable .alert-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
  }
  .note-editor .note-statusbar {
    background: #f8fafc !important;
    border-top: 1px solid #e2e8f0 !important;
    border-radius: 0 0 7px 7px !important;
  }
  .note-dropdown-menu {
    border-radius: 6px !important;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08) !important;
    border: 1px solid #cbd5e1 !important;
  }
  .note-modal {
    z-index: 1060 !important;
  }
  .note-modal-backdrop {
    z-index: 1050 !important;
  }

  /* PDF Builder Modal Styles */
  .pdf-type-card {
    transition: all 0.15s ease;
  }
  .pdf-type-card:hover {
    border-color: #94a3b8 !important;
    background: #f8fafc !important;
  }
  .pdf-type-card.active {
    border-color: #006316 !important;
    background: #f0fdf4 !important;
    box-shadow: 0 0 0 1px #006316 !important;
  }

  /* Gaya Interaktif Blok PDF dalam Editor */
  .note-editor .note-editable .pdf-viewer-card,
  .note-editor .note-editable .pdf-download-box {
    position: relative;
    cursor: pointer;
    transition: outline 0.15s ease, box-shadow 0.15s ease;
  }
  /* Pastikan header dokumen dan tombol hapus tetap tampil jelas di dalam editor admin & modal */
  .note-editor .note-editable .pdf-viewer-card .pdf-viewer-header,
  #modal-pdf-builder .pdf-viewer-header {
    display: flex !important;
  }
  .note-editor .note-editable .pdf-inline-remove-btn {
    display: inline-flex !important;
  }
  .note-editor .note-editable .pdf-viewer-card:hover,
  .note-editor .note-editable .pdf-download-box:hover,
  .note-editor .note-editable .pdf-viewer-card.pdf-active-block,
  .note-editor .note-editable .pdf-download-box.pdf-active-block {
    outline: 2px dashed #dc2626 !important;
    outline-offset: 3px;
    box-shadow: 0 4px 18px rgba(220, 38, 38, 0.15) !important;
  }

  /* Bilah Aksi Mengambang (Floating Action Bar) untuk Dokumen PDF Terpilih */
  #pdf-block-floating-bar {
    position: absolute;
    z-index: 1050;
    display: none;
    background: #ffffff;
    border: 1px solid #dc2626;
    border-radius: 8px;
    box-shadow: 0 6px 22px rgba(220, 38, 38, 0.25);
    padding: 6px 12px;
    align-items: center;
    gap: 10px;
    pointer-events: auto;
    animation: pdfBarFadeIn 0.15s ease-out;
  }
  @keyframes pdfBarFadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
  }
  #pdf-block-floating-bar .pdf-bar-title {
    font-size: 12px;
    font-weight: 700;
    color: #991b1b;
    display: flex;
    align-items: center;
    gap: 6px;
    max-width: 240px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  #pdf-block-floating-bar .btn-delete-pdf {
    background: #dc2626;
    border: 1px solid #b91c1c;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 12px;
    border-radius: 6px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s ease;
  }
  #pdf-block-floating-bar .btn-delete-pdf:hover {
    background: #b91c1c;
    box-shadow: 0 2px 8px rgba(185, 28, 28, 0.35);
    transform: translateY(-1px);
  }
  #pdf-block-floating-bar .btn-cancel-pdf-select {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    color: #475569;
    font-size: 14px;
    line-height: 1;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 4px;
    cursor: pointer;
  }
  #pdf-block-floating-bar .btn-cancel-pdf-select:hover {
    background: #e2e8f0;
    color: #0f172a;
  }
</style>
</head>
<body>

<!-- Top Bar Minimalis & Fungsional (Tanpa Navbar Header) -->
<header class="editor-top-bar">
  <div class="editor-bar-left">
    <a href="index.php?tab=menu" class="btn-modern-action btn-modern-ghost" title="Kembali ke Kelola Menu">
      <i class="fa fa-arrow-left"></i> <span>Kembali</span>
    </a>
    <span class="divider-v"></span>
    <div class="editor-doc-meta">
      <span class="badge-pill badge-pill-page">
        <i class="fa fa-file-text-o"></i> page.php?slug=<?php echo htmlspecialchars($slug); ?>
      </span>
      <span class="badge-pill badge-pill-active">
        Aktif
      </span>
      <span style="font-size: 11px; color: #64748b; margin-left: 6px;">
        <i class="fa fa-clock-o"></i> Terakhir diperbarui: <strong id="last-updated-text"><?php echo htmlspecialchars($lastUpdated); ?></strong>
      </span>
    </div>
  </div>

  <div class="editor-bar-right">
    <a href="../page.php?slug=<?php echo urlencode($slug); ?>" target="_blank" class="btn-modern-action btn-modern-ghost" title="Buka tampilan publik di tab baru">
      <i class="fa fa-external-link"></i> <span>Halaman Publik</span>
    </a>
    <button type="button" class="btn-modern-action btn-modern-accent" onclick="submitContentAjax()" title="Simpan Konten (Ctrl+S / Cmd+S)">
      <i class="fa fa-save" id="btn-save-icon"></i> <span id="btn-save-text">Simpan Konten</span>
    </button>
  </div>
</header>

<main class="editor-fullscreen-workspace">

  <!-- Alert Notifikasi Toast/Banner -->
  <div id="ajax-alert" style="display: none; border-radius: 8px; margin-bottom: 16px; padding: 12px 18px; font-size: 13px;"></div>

  <?php if ($successMsg): ?>
    <div class="alert alert-success alert-dismissible" style="border-radius: 8px; margin-bottom: 16px;">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <i class="fa fa-check-circle"></i> <?php echo $successMsg; ?>
    </div>
  <?php endif; ?>

  <?php if ($errorMsg): ?>
    <div class="alert alert-danger alert-dismissible" style="border-radius: 8px; margin-bottom: 16px;">
      <button type="button" class="close" data-dismiss="alert">&times;</button>
      <i class="fa fa-exclamation-circle"></i> <?php echo $errorMsg; ?>
    </div>
  <?php endif; ?>

  <div class="word-document-card">
    <form id="form-editor" action="editor.php?slug=<?php echo urlencode($slug); ?>" method="POST" onsubmit="prepareFormSubmit()">
      <input type="hidden" name="action_save_page" value="1">
      <input type="hidden" name="slug" id="editor_slug" value="<?php echo htmlspecialchars($slug); ?>">

      <!-- Field Judul Utama Halaman -->
      <div class="form-group" style="margin-bottom: 20px;">
        <label for="editor_title" style="font-weight: 700; color: #0f172a; font-size: 13px; margin-bottom: 8px; display: block;">
          Judul Halaman:
        </label>
        <input type="text" id="editor_title" name="title" class="form-control doc-title-input" value="<?php echo htmlspecialchars($pageTitle); ?>" placeholder="Masukkan judul halaman..." required>
      </div>

      <!-- Bilah Pintar Pengatur Tabel & Kolom (Muncul Otomatis saat Klik Sel Tabel) -->
      <div id="table-quick-toolbar" class="table-floating-bar">
        <div class="bar-row" style="margin-bottom: 8px; border-bottom: 1px dashed #e2e8f0; padding-bottom: 6px;">
          <div class="bar-group">
            <span class="bar-label" style="color: #006316;">
              <i class="fa fa-table"></i> <strong id="tbl-status-info">Tabel Aktif: Kolom 1</strong>
            </span>
            <span style="color: #cbd5e1;">|</span>
            <!-- Toggle Header Baris -->
            <button type="button" id="btn-toggle-header" class="btn-table-pill" onclick="toggleCurrentRowHeader()" title="Ubah baris ini menjadi baris Header (th) atau baris biasa (td)">
              <i class="fa fa-header"></i> <span id="btn-toggle-header-text">Jadikan Baris Header</span>
            </button>
            <!-- Tema Header Tabel -->
            <select id="sel-table-theme" class="btn-table-pill" style="height: 24px; padding: 1px 6px;" onchange="changeActiveTableTheme(this.value)" title="Ganti gaya warna header tabel">
              <option value="table-theme-ppid">Gaya Header: Hijau PPID</option>
              <option value="table-theme-solid-green">Gaya Header: Solid Hijau</option>
              <option value="table-theme-gray">Gaya Header: Abu-abu</option>
            </select>
          </div>

          <div class="bar-group">
            <!-- Tombol Aksi Tambah Baris Cepat -->
            <button type="button" class="btn-table-pill" onclick="addTableRowDoc()" title="Sisipkan 1 baris regulasi baru lengkap dengan format nomor & tombol unduh">
              <i class="fa fa-plus-circle" style="color: #006316;"></i> <span>+ Baris Regulasi</span>
            </button>
            <button type="button" class="btn-table-pill" onclick="addTableRowPlain()" title="Tambah baris kosong biasa">
              <i class="fa fa-plus"></i> <span>+ Baris Kosong</span>
            </button>
            <button type="button" class="btn-table-pill" onclick="closeTableQuickBar()" title="Tutup bilah pengatur tabel">
              <i class="fa fa-times"></i> Tutup
            </button>
          </div>
        </div>

        <div class="bar-row">
          <!-- Pengaturan Lebar Kolom -->
          <div class="bar-group">
            <span class="bar-label">Lebar Kolom Ini:</span>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(8)">8% (No)</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(10)">10%</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(15)">15%</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(20)">20%</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(25)">25% (Aksi)</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(35)">35%</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(50)">50%</button>
            <button type="button" class="btn-table-pill" onclick="setActiveColWidth(67)">67% (Judul)</button>
            <div style="display: inline-flex; align-items: center; gap: 2px;">
              <input type="number" id="input-col-custom-width" style="width: 48px; height: 24px; font-size: 11px; padding: 2px 4px; border: 1px solid #cbd5e1; border-radius: 4px; text-align: center;" placeholder="%" min="2" max="98">
              <button type="button" class="btn-table-pill" onclick="applyCustomColWidth()">Set %</button>
            </div>
            <button type="button" class="btn-table-pill" onclick="distributeActiveTableEvenly()" title="Bagi rata persentase semua kolom tabel ini">
              <i class="fa fa-balance-scale"></i> Bagi Rata
            </button>
          </div>

          <!-- Perataan Teks & Kelola Kolom -->
          <div class="bar-group">
            <span class="bar-label">Rata:</span>
            <button type="button" class="btn-table-pill" onclick="setActiveColAlign('left')" title="Rata Kiri"><i class="fa fa-align-left"></i></button>
            <button type="button" class="btn-table-pill" onclick="setActiveColAlign('center')" title="Rata Tengah"><i class="fa fa-align-center"></i></button>
            <button type="button" class="btn-table-pill" onclick="setActiveColAlign('right')" title="Rata Kanan"><i class="fa fa-align-right"></i></button>
            <span style="color: #cbd5e1;">|</span>
            <button type="button" class="btn-table-pill" onclick="addTableColLeft()" title="Sisipkan Kolom di Kiri">+ Kolom Kiri</button>
            <button type="button" class="btn-table-pill" onclick="addTableColRight()" title="Sisipkan Kolom di Kanan">+ Kolom Kanan</button>
            <button type="button" class="btn-table-pill btn-table-pill-danger" onclick="deleteActiveCol()" title="Hapus Kolom Ini"><i class="fa fa-trash"></i> Kolom</button>
            <button type="button" class="btn-table-pill btn-table-pill-danger" onclick="deleteActiveRow()" title="Hapus Baris Ini"><i class="fa fa-trash"></i> Baris</button>
          </div>
        </div>
      </div>

      <!-- Field Konten WYSIWYG Visual (Word-like Canvas) -->
      <div class="form-group" style="margin-bottom: 0;">
        <label for="editor_content" style="font-weight: 700; color: #0f172a; font-size: 13px; margin-bottom: 8px; display: block;">
          Isi Konten Dokumen:
        </label>
        <textarea id="editor_content" name="content"><?php echo htmlspecialchars($pageContent); ?></textarea>
      </div>

      <!-- Bilah Tombol Bawah -->
      <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <a href="index.php?tab=menu" class="btn-modern-action btn-modern-ghost">
          <i class="fa fa-arrow-left"></i> <span>Kembali ke Kelola Menu</span>
        </a>

        <div style="display: flex; gap: 8px;">
          <a href="../page.php?slug=<?php echo urlencode($slug); ?>" target="_blank" class="btn-modern-action btn-modern-ghost">
            <i class="fa fa-external-link"></i> <span>Buka Halaman Publik</span>
          </a>
          <button type="button" class="btn-modern-action btn-modern-accent" onclick="submitContentAjax()">
            <i class="fa fa-save"></i> <span>Simpan Konten</span>
          </button>
        </div>
      </div>
    </form>
  </div>

</main>

<!-- Modal Pembuat & Pengatur Tabel Kustom -->
<div class="modal fade" id="modal-table-builder" tabindex="-1" role="dialog" aria-labelledby="modalTableBuilderTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document" style="max-width: 840px;">
    <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #cbd5e1; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
      <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between;">
        <h4 class="modal-title" id="modalTableBuilderTitle" style="font-family: 'Oswald', sans-serif; font-size: 18px; font-weight: 700; color: #006316; display: flex; align-items: center; gap: 8px; margin: 0;">
          <i class="fa fa-table"></i> Pembuat & Pengatur Tabel Dokumen
        </h4>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 24px; color: #64748b;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body" style="padding: 20px 24px; background: #ffffff;">
        <!-- Pilihan Template Cepat -->
        <div style="margin-bottom: 16px;">
          <label style="font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 8px; display: block;">
            Pilih Template Siap Pakai (Preset):
          </label>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px;">
            <button type="button" id="preset-btn-regulasi" class="btn-preset-table active" onclick="applyTablePreset('regulasi')">
              <i class="fa fa-file-text-o"></i>
              <div>
                <strong>Daftar Regulasi (3 Kolom)</strong>
                <small>No (8%), Nama Regulasi (67%), Tautan (25%)</small>
              </div>
            </button>
            <button type="button" id="preset-btn-informasi" class="btn-preset-table" onclick="applyTablePreset('informasi')">
              <i class="fa fa-info-circle"></i>
              <div>
                <strong>Informasi Publik (4 Kolom)</strong>
                <small>No (8%), Rincian (47%), Tahun (20%), Unduh (25%)</small>
              </div>
            </button>
            <button type="button" id="preset-btn-dua_kolom" class="btn-preset-table" onclick="applyTablePreset('dua_kolom')">
              <i class="fa fa-columns"></i>
              <div>
                <strong>Tabel 2 Kolom (Profil)</strong>
                <small>Keterangan (35%), Uraian / Nilai (65%)</small>
              </div>
            </button>
          </div>
        </div>

        <hr style="border-top: 1px solid #f1f5f9; margin: 16px 0;">

        <!-- Pengaturan Grid & Header -->
        <div class="row" style="margin-bottom: 14px;">
          <div class="col-sm-3 col-xs-6">
            <div class="form-group" style="margin-bottom: 10px;">
              <label style="font-size: 12px; font-weight: 700; color: #334155;">Jumlah Kolom:</label>
              <input type="number" id="tbl-cols-count" class="form-control input-sm" min="1" max="8" value="3" onchange="renderColumnConfigInputs()">
            </div>
          </div>
          <div class="col-sm-3 col-xs-6">
            <div class="form-group" style="margin-bottom: 10px;">
              <label style="font-size: 12px; font-weight: 700; color: #334155;">Jumlah Baris Data:</label>
              <input type="number" id="tbl-rows-count" class="form-control input-sm" min="1" max="25" value="2" onchange="updateLiveTablePreview()">
            </div>
          </div>
          <div class="col-sm-6 col-xs-12">
            <div class="form-group" style="margin-bottom: 10px;">
              <label style="font-size: 12px; font-weight: 700; color: #334155;">Gaya Desain Header:</label>
              <select id="tbl-header-theme" class="form-control input-sm" onchange="updateLiveTablePreview()">
                <option value="ppid" selected>Resmi PPID Kemenag (Latar Lembut, Garis Bawah Hijau)</option>
                <option value="solid-green">Solid Hijau Kemenag (Latar Hijau Pekat, Teks Putih)</option>
                <option value="gray">Abu-abu Elegan Minimalis</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Kolom Konfigurasi Interaktif -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <span style="font-size: 12px; font-weight: 700; color: #1e293b;">
              <i class="fa fa-sliders"></i> Atur Judul Header & Lebar Setiap Kolom:
            </span>
            <div style="display: flex; align-items: center; gap: 8px;">
              <span id="tbl-width-total-badge" class="badge" style="background: #166534; font-size: 11px; padding: 4px 8px;">Total: 100%</span>
              <button type="button" class="btn btn-default btn-xs" onclick="distributeEvenlyCols()" title="Bagi persentase 100% rata ke semua kolom">
                <i class="fa fa-balance-scale"></i> Bagi Rata (%)
              </button>
            </div>
          </div>

          <div id="col-config-container" style="display: flex; flex-direction: column; gap: 8px;">
            <!-- Rendered dynamically by JavaScript -->
          </div>
        </div>

        <!-- Pratinjau Nyata Realtime -->
        <div>
          <label style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; display: block;">
            <i class="fa fa-eye"></i> Pratinjau Tampilan Tabel:
          </label>
          <div id="tbl-live-preview-box" style="border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; background: #ffffff; overflow-x: auto; max-height: 220px;">
            <!-- Live rendered table preview -->
          </div>
        </div>
      </div>

      <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
        <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
        <button type="button" class="btn-modern-action btn-modern-accent" onclick="insertCustomTableToEditor()">
          <i class="fa fa-check"></i> <span>Sisipkan Tabel ke Dokumen</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Sisipkan Dokumen PDF / Word -->
<div class="modal fade" id="modal-pdf-builder" tabindex="-1" role="dialog" aria-labelledby="modalPdfBuilderTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document" style="max-width: 760px;">
    <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #cbd5e1; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
      <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between;">
        <h4 class="modal-title" id="modalPdfBuilderTitle" style="font-family: 'Oswald', sans-serif; font-size: 18px; font-weight: 700; color: #dc2626; display: flex; align-items: center; gap: 8px; margin: 0;">
          <i class="fa fa-file-pdf-o"></i> Sisipkan Dokumen PDF
        </h4>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 24px; color: #64748b;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body" style="padding: 20px 24px; background: #ffffff;">
        <!-- Pilihan Sumber PDF: Upload atau URL -->
        <div style="margin-bottom: 16px;">
          <label style="font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 8px; display: block;">
            Pilih Sumber File Dokumen:
          </label>
          <div style="display: flex; gap: 10px;">
            <button type="button" id="pdf-source-tab-upload" class="btn btn-default active" onclick="switchPdfSourceTab('upload')" style="flex: 1; padding: 10px; border-radius: 8px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px; border: 2px solid #006316; background: #f0fdf4; color: #166534;">
              <i class="fa fa-cloud-upload"></i> Unggah File dari Komputer
            </button>
            <button type="button" id="pdf-source-tab-url" class="btn btn-default" onclick="switchPdfSourceTab('url')" style="flex: 1; padding: 10px; border-radius: 8px; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 8px; border: 1px solid #cbd5e1; background: #ffffff; color: #475569;">
              <i class="fa fa-link"></i> Masukkan Tautan / URL PDF
            </button>
          </div>
        </div>

        <!-- Panel 1: Unggah Dokumen -->
        <div id="pdf-panel-upload" style="background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 10px; padding: 22px; text-align: center; margin-bottom: 18px; transition: all 0.2s ease;">
          <input type="file" id="pdf-file-input" accept=".pdf,application/pdf" style="display: none;" onchange="handlePdfFileSelected(this)">
          <div id="pdf-upload-idle-ui">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; border-radius: 50%; background: #fee2e2; color: #dc2626; font-size: 24px; margin-bottom: 10px;">
              <i class="fa fa-file-pdf-o"></i>
            </span>
            <h5 style="margin: 0 0 6px 0; font-weight: 700; color: #0f172a; font-size: 15px;">Pilih Berkas Dokumen PDF</h5>
            <p style="font-size: 12px; color: #64748b; margin-bottom: 14px;">Mendukung format <strong>.PDF</strong> hingga ukuran maksimal 30 MB.</p>
            <button type="button" class="btn btn-sm btn-success" onclick="$('#pdf-file-input').click()" style="background: #006316; border-color: #006316; font-weight: 700; padding: 7px 20px; border-radius: 6px;">
              <i class="fa fa-folder-open-o"></i> Telusuri Komputer...
            </button>
          </div>

          <!-- Progress / Selected state -->
          <div id="pdf-upload-progress-ui" style="display: none; padding: 10px 0;">
            <div style="display: flex; align-items: center; gap: 12px; justify-content: center; margin-bottom: 10px;">
              <i class="fa fa-spinner fa-spin" style="font-size: 22px; color: #006316;"></i>
              <span style="font-size: 13px; font-weight: 600; color: #0f172a;" id="pdf-upload-status-text">Mengunggah file ke server...</span>
            </div>
            <div class="progress" style="height: 8px; border-radius: 4px; background: #e2e8f0; margin: 0 auto; max-width: 320px;">
              <div id="pdf-upload-progress-bar" class="progress-bar progress-bar-success" role="progressbar" style="width: 0%; background: #006316;"></div>
            </div>
          </div>

          <!-- Uploaded state -->
          <div id="pdf-upload-success-ui" style="display: none; text-align: left; background: #ffffff; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
              <div style="display: flex; align-items: center; gap: 12px;">
                <span style="width: 38px; height: 38px; border-radius: 6px; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                  <i class="fa fa-check-circle"></i>
                </span>
                <div>
                  <strong id="pdf-success-filename" style="font-size: 13px; color: #0f172a; display: block;">dokumen.pdf</strong>
                  <span id="pdf-success-filesize" style="font-size: 11px; color: #64748b;">1.2 MB &bull; Berhasil diunggah ke server</span>
                </div>
              </div>
              <button type="button" class="btn btn-default btn-xs" onclick="resetPdfUpload()" style="color: #64748b;" title="Ganti File">
                <i class="fa fa-refresh"></i> Ganti
              </button>
            </div>
          </div>
        </div>

        <!-- Panel 2: Tautan / URL -->
        <div id="pdf-panel-url" style="display: none; margin-bottom: 18px;">
          <div class="form-group" style="margin-bottom: 0;">
            <label style="font-size: 12px; font-weight: 700; color: #334155;">Tautan / URL File PDF:</label>
            <div class="input-group">
              <span class="input-group-addon"><i class="fa fa-globe"></i></span>
              <input type="url" id="pdf-url-input" class="form-control" placeholder="https://domain.com/file.pdf atau uploads/dokumen/file.pdf" oninput="updatePdfLivePreview()">
            </div>
            <small style="color: #64748b; font-size: 11px; margin-top: 4px; display: block;">
              Bisa menggunakan link PDF langsung dari website Kemenag, tautan Google Drive, atau berkas lokal.
            </small>
          </div>
        </div>

        <!-- Hidden input URL aktif -->
        <input type="hidden" id="pdf-active-url" value="">

        <!-- Pengaturan Metadata Dokumen -->
        <div class="row" style="margin-bottom: 14px;">
          <div class="col-sm-8 col-xs-12">
            <div class="form-group" style="margin-bottom: 10px;">
              <label style="font-size: 12px; font-weight: 700; color: #334155;">Judul / Nama Dokumen:</label>
              <input type="text" id="pdf-doc-title" class="form-control" placeholder="Contoh: Keputusan Menteri Agama (KMA) Nomor 657 Tahun 2021" oninput="updatePdfLivePreview()">
            </div>
          </div>
          <div class="col-sm-4 col-xs-12">
            <div class="form-group" style="margin-bottom: 10px;">
              <label style="font-size: 12px; font-weight: 700; color: #334155;">Tinggi Viewer (Pixel):</label>
              <input type="number" id="pdf-viewer-height" class="form-control" value="620" min="300" max="1200" step="20" oninput="updatePdfLivePreview()">
            </div>
          </div>
        </div>

        <!-- Pilihan Mode Tampilan Dokumen -->
        <div style="margin-bottom: 16px;">
          <label style="font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 8px; display: block;">
            Pilih Format Tampilan di Halaman:
          </label>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px;">
            <div class="pdf-type-card active" id="pdf-type-label-embed" onclick="selectPdfType('embed')" style="border: 2px solid #006316; background: #f0fdf4; border-radius: 8px; padding: 12px 14px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px; margin: 0;">
              <input type="radio" name="pdf_display_type" value="embed" checked style="margin-top: 3px;">
              <div>
                <strong style="font-size: 13px; color: #166534; display: block;">Interactive PDF Viewer</strong>
                <small style="font-size: 11px; color: #4b5563;">Menampilkan lembar PDF langsung di halaman agar pengunjung bisa membaca langsung tanpa unduh.</small>
              </div>
            </div>
            <div class="pdf-type-card" id="pdf-type-label-card" onclick="selectPdfType('card')" style="border: 1px solid #cbd5e1; background: #ffffff; border-radius: 8px; padding: 12px 14px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px; margin: 0;">
              <input type="radio" name="pdf_display_type" value="card" style="margin-top: 3px;">
              <div>
                <strong style="font-size: 13px; color: #0f172a; display: block;">Kartu / Banner Unduh</strong>
                <small style="font-size: 11px; color: #4b5563;">Banner kotak elegan dengan ikon PDF, judul dokumen, dan tombol Lihat/Unduh.</small>
              </div>
            </div>
            <div class="pdf-type-card" id="pdf-type-label-button" onclick="selectPdfType('button')" style="border: 1px solid #cbd5e1; background: #ffffff; border-radius: 8px; padding: 12px 14px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px; margin: 0;">
              <input type="radio" name="pdf_display_type" value="button" style="margin-top: 3px;">
              <div>
                <strong style="font-size: 13px; color: #0f172a; display: block;">Tombol Sederhana</strong>
                <small style="font-size: 11px; color: #4b5563;">Tombol hijau ringkas yang pas disisipkan di dalam paragraf atau sel tabel.</small>
              </div>
            </div>
          </div>
        </div>

        <!-- Pratinjau Tampilan Realtime -->
        <div>
          <label style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; display: block;">
            <i class="fa fa-eye"></i> Pratinjau Tampilan yang Akan Disisipkan:
          </label>
          <div id="pdf-live-preview-box" style="border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px; background: #ffffff; max-height: 250px; overflow-y: auto;">
            <!-- Live Preview -->
          </div>
        </div>
      </div>

      <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center;">
        <span style="font-size: 11px; color: #64748b;"><i class="fa fa-info-circle"></i> File disimpan aman di folder uploads/dokumen/.</span>
        <div>
          <button type="button" class="btn-modern-action btn-modern-ghost" data-dismiss="modal">Batal</button>
          <button type="button" class="btn-modern-action btn-modern-accent" onclick="insertPdfToEditor()">
            <i class="fa fa-check"></i> <span>Sisipkan Dokumen ke Editor</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../assets/js/jquery.min.js"></script>
<script src="../assets/js/bootstrap.min.js"></script>
<script src="../assets/js/summernote.min.js"></script>
<script src="../assets/js/summernote-id-ID.min.js"></script>
<script>
// Pastikan fungsi ensurePdfDeleteButtons terdefinisi di tingkat global (window)
window.ensurePdfDeleteButtons = function() {
  if (typeof $ === 'undefined') return;
  $('.note-editable .pdf-viewer-card').each(function() {
    var $card = $(this);
    var $actions = $card.find('.pdf-viewer-header').children('div').last();
    if (!$actions.length) {
      $actions = $card.find('.pdf-viewer-header > div:last-child');
    }
    if ($actions.length && !$actions.find('.pdf-inline-remove-btn').length) {
      $actions.append('<button type="button" class="btn btn-sm btn-danger pdf-inline-remove-btn" onclick="removePdfBlockInline(this)" style="background: #dc2626; border-color: #dc2626; color: #ffffff; font-weight: 600; font-size: 12px; border-radius: 6px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; margin-left: 6px;" title="Hapus Dokumen PDF ini dari Halaman"><i class="fa fa-trash"></i> Hapus</button>');
    }
  });

  $('.note-editable .pdf-download-box').each(function() {
    var $card = $(this);
    var $actions = $card.children('div').last();
    if (!$actions.length) {
      $actions = $card.find('> div:last-child');
    }
    if ($actions.length && !$actions.find('.pdf-inline-remove-btn').length) {
      $actions.append('<button type="button" class="btn btn-danger btn-sm pdf-inline-remove-btn" onclick="removePdfBlockInline(this)" style="background: #dc2626; border-color: #dc2626; color: #ffffff; font-weight: 700; font-size: 13px; border-radius: 6px; padding: 8px 14px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; margin-left: 6px;" title="Hapus Dokumen PDF ini"><i class="fa fa-trash"></i> Hapus</button>');
    }
  });

  $('.note-editable .pdf-button-wrapper').each(function() {
    if (!$(this).find('.pdf-inline-remove-btn').length) {
      $(this).append('<button type="button" class="btn btn-danger btn-sm pdf-inline-remove-btn" onclick="removePdfBlockInline(this)" style="background: #dc2626; border-color: #dc2626; color: #ffffff; font-weight: 700; padding: 6px 12px; border-radius: 6px; cursor: pointer; margin-left: 6px;" title="Hapus Tombol Dokumen Ini"><i class="fa fa-trash"></i> Hapus</button>');
    }
  });
};
var ensurePdfDeleteButtons = window.ensurePdfDeleteButtons;

$(document).ready(function() {
  // Tombol Kustom: Sisipkan Kotak Info Resmi
  var InfoBoxButton = function(context) {
    var ui = $.summernote.ui;
    var button = ui.button({
      contents: '<i class="fa fa-info-circle"></i> Kotak Info',
      tooltip: 'Sisipkan Kotak Informasi Resmi Kemenag',
      click: function() {
        var html = '<div class="alert alert-success" style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:14px 18px; border-radius:8px; margin:16px 0;">' +
                   '<i class="fa fa-info-circle" style="font-size:16px; margin-right:6px;"></i> ' +
                   '<strong>Informasi Resmi:</strong> Tuliskan pengumuman atau maklumat penting di sini.' +
                   '</div><p><br></p>';
        context.invoke('editor.pasteHTML', html);
      }
    });
    return button.render();
  };

  // Tombol Kustom: Sisipkan Tombol Unduh PDF (Cepat)
  var DownloadBtnButton = function(context) {
    var ui = $.summernote.ui;
    var button = ui.button({
      contents: '<i class="fa fa-download"></i> Unduh PDF',
      tooltip: 'Sisipkan Tombol Unduh Dokumen (PDF)',
      click: function() {
        var url = prompt('Masukkan tautan file dokumen (PDF/Word) atau biarkan #:', '#');
        if (url === null) return;
        if (!url.trim()) url = '#';
        var html = '<p><a href="' + url + '" target="_blank" class="btn btn-success" style="background:#006316; border-color:#006316; color:#ffffff; font-weight:700; padding:8px 18px; border-radius:6px; display:inline-flex; align-items:center; gap:8px; margin:10px 0; text-decoration:none;">' +
                   '<i class="fa fa-download"></i> Unduh Salinan Dokumen Resmi (PDF)' +
                   '</a></p><p><br></p>';
        context.invoke('editor.pasteHTML', html);
      }
    });
    return button.render();
  };

  // Tombol Kustom: Sisipkan Dokumen PDF (Unggah / Tautan / Embed Viewer / Banner Kartu Unduh)
  var PdfManagerButton = function(context) {
    var ui = $.summernote.ui;
    var button = ui.button({
      contents: '<i class="fa fa-file-pdf-o" style="color:#dc2626;"></i> <strong>Sisipkan PDF</strong>',
      tooltip: 'Unggah Berkas PDF & Sisipkan (Viewer atau Banner Kartu)',
      click: function() {
        openPdfManagerModal();
      }
    });
    return button.render();
  };

  // Tombol Kustom: Sisipkan Tabel Kustom dengan Pengaturan Lengkap
  var CustomTableButton = function(context) {
    var ui = $.summernote.ui;
    var button = ui.button({
      contents: '<i class="fa fa-table" style="color:#006316;"></i> <strong>Buat Tabel Kustom</strong>',
      tooltip: 'Sisipkan & Atur Tabel (Lebar Kolom %, Header, Presets)',
      click: function() {
        openTableBuilderModal();
      }
    });
    return button.render();
  };

  // Hitung tinggi editor dinamis agar pas memenuhi ruang layar
  var winHeight = $(window).height();
  var dynamicEditorHeight = Math.max(540, winHeight - 270);

  // Inisialisasi Editor Visual seperti Word
  $('#editor_content').summernote({
    height: dynamicEditorHeight,
    lang: 'id-ID',
    placeholder: 'Mulai mengetik atau menyusun isi artikel/dokumen di sini seperti di Word...',
    codeviewFilter: false,
    codeviewIframeFilter: false,
    callbacks: {
      onInit: function() {
        ensurePdfDeleteButtons();
      },
      onChange: function() {
        ensurePdfDeleteButtons();
      }
    },
    buttons: {
      infoBox: InfoBoxButton,
      downloadBtn: DownloadBtnButton,
      pdfManager: PdfManagerButton,
      customTable: CustomTableButton
    },
    toolbar: [
      ['history', ['undo', 'redo']],
      ['style', ['style']],
      ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
      ['fontname', ['fontname']],
      ['fontsize', ['fontsize']],
      ['color', ['color']],
      ['para', ['ul', 'ol', 'paragraph', 'height']],
      ['table', ['table', 'customTable']],
      ['insert', ['link', 'picture', 'hr', 'infoBox', 'downloadBtn', 'pdfManager']],
      ['view', ['fullscreen', 'codeview']]
    ],
    fontNames: ['Open Sans', 'Arial', 'Arial Black', 'Comic Sans MS', 'Courier New', 'Helvetica', 'Impact', 'Tahoma', 'Times New Roman', 'Verdana'],
    fontNamesIgnoreCheck: ['Open Sans']
  });

  // Pastikan tombol hapus terpasang segera setelah Summernote siap
  ensurePdfDeleteButtons();
  setTimeout(ensurePdfDeleteButtons, 200);
  setTimeout(ensurePdfDeleteButtons, 600);
  setTimeout(ensurePdfDeleteButtons, 1500);

  // Pastikan tombol hapus selalu ada saat interaksi dalam editor
  $(document).on('mouseenter focus click keyup', '.note-editable', function() {
    ensurePdfDeleteButtons();
  });

  // Delegated click handler untuk tombol hapus PDF inline
  $(document).on('click', '.pdf-inline-remove-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    removePdfBlockInline(this);
  });

  // Shortcut Keyboard: Ctrl+S atau Cmd+S untuk Simpan Langsung
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S' || e.keyCode === 83)) {
      e.preventDefault();
      submitContentAjax();
    }
  });

  // Deteksi klik sel tabel dalam editor untuk mengaktifkan bilah pengatur tabel
  $('.note-editable').on('click focus', 'td, th', function(e) {
    selectActiveCell($(this));
  });

  // Drag batas kolom untuk ubah lebar kolom secara visual
  var isResizingCol = false;
  $('.note-editable').on('mousemove', 'table th, table td', function(e) {
    if (isResizingCol) return;
    var $cell = $(this);
    var colIdx = $cell.index();
    var totalCols = $cell.closest('tr').children().length;
    if (colIdx >= totalCols - 1) {
      $cell.css('cursor', 'text');
      return;
    }
    var offset = $cell.offset();
    var rightEdge = offset.left + $cell.outerWidth();
    if (Math.abs(e.pageX - rightEdge) <= 6) {
      $cell.css('cursor', 'col-resize');
    } else {
      $cell.css('cursor', 'text');
    }
  });

  $('.note-editable').on('mousedown', 'table th, table td', function(e) {
    var $cell = $(this);
    var offset = $cell.offset();
    var rightEdge = offset.left + $cell.outerWidth();
    if (Math.abs(e.pageX - rightEdge) <= 6 && $cell.index() < $cell.closest('tr').children().length - 1) {
      e.preventDefault();
      isResizingCol = true;
      var $table = $cell.closest('table');
      var colIdx = $cell.index();
      var nextColIdx = colIdx + 1;
      var tableWidth = $table.outerWidth();
      var startX = e.pageX;
      var startWidthLeft = $cell.outerWidth();
      var startWidthRight = $cell.next().outerWidth();

      $(document).on('mousemove.colresize', function(moveEvent) {
        var delta = moveEvent.pageX - startX;
        var newLeftPx = startWidthLeft + delta;
        var newRightPx = startWidthRight - delta;
        if (newLeftPx > 25 && newRightPx > 25) {
          var newLeftPct = ((newLeftPx / tableWidth) * 100).toFixed(1);
          var newRightPct = ((newRightPx / tableWidth) * 100).toFixed(1);

          $table.find('tr').each(function() {
            $(this).children().eq(colIdx).css('width', newLeftPct + '%');
            $(this).children().eq(nextColIdx).css('width', newRightPct + '%');
          });
          $('#input-col-custom-width').val(newLeftPct);
        }
      });

      $(document).on('mouseup.colresize', function() {
        $(document).off('.colresize');
        isResizingCol = false;
        updateSummernoteCode();
      });
    }
  });
});

/* ==========================================================================
   MANAJEMEN TABEL INTERAKTIF & BILAH PINTAR (CONTEXT TOOLBAR)
   ========================================================================== */
var currentActiveTable = null;
var currentActiveCell = null;
var currentColIndex = -1;
var currentRowIndex = -1;

function selectActiveCell($cell) {
  $('.note-editable td, .note-editable th').removeClass('tbl-active-cell');
  $cell.addClass('tbl-active-cell');

  currentActiveCell = $cell;
  currentActiveTable = $cell.closest('table');
  currentColIndex = $cell.index();
  currentRowIndex = $cell.closest('tr').index();

  var totalCols = $cell.closest('tr').children().length;
  var colHeaderName = currentActiveTable.find('tr:first').children().eq(currentColIndex).text().trim();
  if (colHeaderName.length > 25) colHeaderName = colHeaderName.substring(0, 22) + '...';

  $('#tbl-status-info').html('Tabel: Kolom ' + (currentColIndex + 1) + (colHeaderName ? ' <em>(' + colHeaderName + ')</em>' : '') + ' dari ' + totalCols + ' Kolom');

  // Cek apakah baris saat ini adalah header (th)
  var isHeader = $cell.is('th') || $cell.closest('thead').length > 0;
  if (isHeader) {
    $('#btn-toggle-header').addClass('active');
    $('#btn-toggle-header-text').text('Ubah Jadi Baris Biasa (td)');
  } else {
    $('#btn-toggle-header').removeClass('active');
    $('#btn-toggle-header-text').text('Jadikan Baris Header (th)');
  }

  // Cek lebar kolom saat ini
  var colWidth = $cell[0].style.width || currentActiveTable.find('tr:first').children().eq(currentColIndex)[0].style.width;
  if (colWidth) {
    var numWidth = parseFloat(colWidth);
    if (!isNaN(numWidth)) {
      $('#input-col-custom-width').val(numWidth);
    }
  } else {
    $('#input-col-custom-width').val('');
  }

  // Cek tema tabel saat ini
  if (currentActiveTable.hasClass('table-theme-solid-green')) {
    $('#sel-table-theme').val('table-theme-solid-green');
  } else if (currentActiveTable.hasClass('table-theme-gray')) {
    $('#sel-table-theme').val('table-theme-gray');
  } else {
    $('#sel-table-theme').val('table-theme-ppid');
  }

  $('#table-quick-toolbar').slideDown(150);
}

function closeTableQuickBar() {
  $('#table-quick-toolbar').slideUp(150);
  $('.note-editable td, .note-editable th').removeClass('tbl-active-cell');
  currentActiveCell = null;
  currentActiveTable = null;
}

function setActiveColWidth(pct) {
  if (!currentActiveTable || currentColIndex < 0) return;
  currentActiveTable.find('tr').each(function() {
    $(this).children().eq(currentColIndex).css('width', pct + '%');
  });
  $('#input-col-custom-width').val(pct);
  updateSummernoteCode();
}

function applyCustomColWidth() {
  var val = parseFloat($('#input-col-custom-width').val());
  if (isNaN(val) || val <= 0 || val > 100) {
    alert('Masukkan persentase lebar antara 1% sampai 100%.');
    return;
  }
  setActiveColWidth(val);
}

function distributeActiveTableEvenly() {
  if (!currentActiveTable) return;
  var totalCols = currentActiveTable.find('tr:first').children().length;
  if (totalCols === 0) return;
  var evenPct = (100 / totalCols).toFixed(1);
  for (var i = 0; i < totalCols; i++) {
    currentActiveTable.find('tr').each(function() {
      $(this).children().eq(i).css('width', evenPct + '%');
    });
  }
  $('#input-col-custom-width').val(evenPct);
  updateSummernoteCode();
}

function setActiveColAlign(align) {
  if (!currentActiveTable || currentColIndex < 0) return;
  currentActiveTable.find('tr').each(function() {
    $(this).children().eq(currentColIndex).css('text-align', align);
  });
  updateSummernoteCode();
}

function toggleCurrentRowHeader() {
  if (!currentActiveCell || !currentActiveTable) return;
  var $row = currentActiveCell.closest('tr');
  var isHeader = $row.find('th').length > 0 || $row.closest('thead').length > 0;

  if (isHeader) {
    // Ubah dari th menjadi td biasa
    var $newRow = $('<tr></tr>');
    $row.children().each(function() {
      var width = $(this)[0].style.width || '';
      var align = $(this)[0].style.textAlign || '';
      var html = $(this).html();
      var $td = $('<td></td>').html(html);
      if (width) $td.css('width', width);
      if (align) $td.css('text-align', align);
      $newRow.append($td);
    });

    var $tbody = currentActiveTable.find('tbody');
    if ($tbody.length === 0) {
      $tbody = $('<tbody></tbody>');
      currentActiveTable.append($tbody);
    }
    $tbody.prepend($newRow);
    $row.remove();
    if (currentActiveTable.find('thead tr').length === 0) {
      currentActiveTable.find('thead').remove();
    }
    selectActiveCell($newRow.children().eq(currentColIndex));
  } else {
    // Ubah dari td menjadi th (header resmi)
    var $newRow = $('<tr></tr>');
    $row.children().each(function() {
      var width = $(this)[0].style.width || '';
      var align = $(this)[0].style.textAlign || '';
      var html = $(this).html();
      var $th = $('<th></th>').html(html);
      if (width) $th.css('width', width);
      if (align) $th.css('text-align', align);
      $newRow.append($th);
    });

    var $thead = currentActiveTable.find('thead');
    if ($thead.length === 0) {
      $thead = $('<thead></thead>');
      currentActiveTable.prepend($thead);
    }
    $thead.append($newRow);
    $row.remove();
    selectActiveCell($newRow.children().eq(currentColIndex));
  }
  updateSummernoteCode();
}

function changeActiveTableTheme(themeClass) {
  if (!currentActiveTable) return;
  currentActiveTable.removeClass('table-theme-ppid table-theme-solid-green table-theme-gray');
  currentActiveTable.addClass(themeClass);
  updateSummernoteCode();
}

function addTableRowDoc() {
  if (!currentActiveTable) return;
  var $tbody = currentActiveTable.find('tbody');
  if ($tbody.length === 0) {
    $tbody = $('<tbody></tbody>');
    currentActiveTable.append($tbody);
  }

  var nextNo = $tbody.find('tr').length + 1;
  var firstRow = currentActiveTable.find('tr:first');
  var totalCols = firstRow.children().length;

  var $newTr = $('<tr></tr>');
  for (var i = 0; i < totalCols; i++) {
    var refCell = firstRow.children().eq(i);
    var width = refCell[0].style.width || '';
    var $td = $('<td></td>');
    if (width) $td.css('width', width);

    if (i === 0) {
      $td.css('text-align', 'center').html('<strong>' + nextNo + '</strong>');
    } else if (i === 1) {
      $td.css('text-align', 'left').html('<strong>Surat Keputusan Kepala Kantor Wilayah Kemenag Kaltara Tahun 2025</strong> tentang Regulasi Layanan Informasi Publik');
    } else if (i === totalCols - 1) {
      $td.css('text-align', 'center').html('<a href="#" target="_blank" class="btn btn-success btn-xs" style="background:#006316; border-color:#006316; color:#ffffff; font-weight:600; padding:4px 10px; border-radius:4px; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"><i class="fa fa-download"></i> Unduh PDF</a>');
    } else {
      $td.html('-');
    }
    $newTr.append($td);
  }
  $tbody.append($newTr);
  selectActiveCell($newTr.children().eq(1));
  updateSummernoteCode();
}

function addTableRowPlain() {
  if (!currentActiveTable) return;
  var $tbody = currentActiveTable.find('tbody');
  if ($tbody.length === 0) {
    $tbody = $('<tbody></tbody>');
    currentActiveTable.append($tbody);
  }
  var firstRow = currentActiveTable.find('tr:first');
  var totalCols = firstRow.children().length;

  var $newTr = $('<tr></tr>');
  for (var i = 0; i < totalCols; i++) {
    var width = firstRow.children().eq(i)[0].style.width || '';
    var $td = $('<td>&nbsp;</td>');
    if (width) $td.css('width', width);
    $newTr.append($td);
  }
  $tbody.append($newTr);
  selectActiveCell($newTr.children().eq(0));
  updateSummernoteCode();
}

function addTableColLeft() {
  if (!currentActiveTable || currentColIndex < 0) return;
  currentActiveTable.find('tr').each(function() {
    var isTh = $(this).children().eq(currentColIndex).is('th');
    var $newCell = isTh ? $('<th>Kolom Baru</th>') : $('<td>&nbsp;</td>');
    $(this).children().eq(currentColIndex).before($newCell);
  });
  distributeActiveTableEvenly();
}

function addTableColRight() {
  if (!currentActiveTable || currentColIndex < 0) return;
  currentActiveTable.find('tr').each(function() {
    var isTh = $(this).children().eq(currentColIndex).is('th');
    var $newCell = isTh ? $('<th>Kolom Baru</th>') : $('<td>&nbsp;</td>');
    $(this).children().eq(currentColIndex).after($newCell);
  });
  distributeActiveTableEvenly();
}

function deleteActiveCol() {
  if (!currentActiveTable || currentColIndex < 0) return;
  var totalCols = currentActiveTable.find('tr:first').children().length;
  if (totalCols <= 1) {
    if (confirm('Hapus seluruh tabel ini?')) {
      currentActiveTable.remove();
      closeTableQuickBar();
      updateSummernoteCode();
    }
    return;
  }
  currentActiveTable.find('tr').each(function() {
    $(this).children().eq(currentColIndex).remove();
  });
  distributeActiveTableEvenly();
  closeTableQuickBar();
}

function deleteActiveRow() {
  if (!currentActiveCell || !currentActiveTable) return;
  var $row = currentActiveCell.closest('tr');
  $row.remove();
  if (currentActiveTable.find('tr').length === 0) {
    currentActiveTable.remove();
    closeTableQuickBar();
  } else {
    selectActiveCell(currentActiveTable.find('tr:first').children().eq(0));
  }
  updateSummernoteCode();
}

function updateSummernoteCode() {
  var code = $('#editor_content').summernote('code');
  $('#editor_content').val(code);
}

/* ==========================================================================
   WIZARD / BUILDER PEMBUAT TABEL KUSTOM (MODAL)
   ========================================================================== */
var tablePresets = {
  regulasi: {
    cols: 3,
    rows: 2,
    theme: 'ppid',
    data: [
      { header: 'No', width: 8, align: 'center', sample: '1' },
      { header: 'Nama Regulasi / Keputusan', width: 67, align: 'left', sample: '<strong>Surat Keputusan Kepala Kantor Wilayah Kemenag Kaltara</strong> tentang Penetapan Tim PPID' },
      { header: 'Tautan', width: 25, align: 'center', sample: '<a href="#" target="_blank" class="btn btn-success btn-xs" style="background:#006316; border-color:#006316; color:#ffffff; font-weight:600; padding:4px 10px; border-radius:4px; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"><i class="fa fa-download"></i> Unduh PDF</a>' }
    ]
  },
  informasi: {
    cols: 4,
    rows: 2,
    theme: 'ppid',
    data: [
      { header: 'No', width: 8, align: 'center', sample: '1' },
      { header: 'Rincian Informasi Publik', width: 47, align: 'left', sample: '<strong>Laporan Kinerja Instansi Pemerintah (LKjIP)</strong> Kanwil Kemenag Kaltara' },
      { header: 'Tahun', width: 20, align: 'center', sample: '2025' },
      { header: 'Unduh', width: 25, align: 'center', sample: '<a href="#" target="_blank" class="btn btn-success btn-xs" style="background:#006316; border-color:#006316; color:#ffffff; font-weight:600; padding:4px 10px; border-radius:4px; text-decoration:none; display:inline-flex; align-items:center; gap:4px;"><i class="fa fa-download"></i> Unduh</a>' }
    ]
  },
  dua_kolom: {
    cols: 2,
    rows: 3,
    theme: 'ppid',
    data: [
      { header: 'Keterangan Informasi', width: 35, align: 'left', sample: 'Pejabat Pengelola Informasi' },
      { header: 'Uraian / Nilai Resmi', width: 65, align: 'left', sample: 'Kepala Bagian Tata Usaha Kanwil Kemenag Prov. Kalimantan Utara' }
    ]
  }
};

function openTableBuilderModal() {
  applyTablePreset('regulasi');
  $('#modal-table-builder').modal('show');
}

function applyTablePreset(key) {
  $('.btn-preset-table').removeClass('active');
  $('#preset-btn-' + key).addClass('active');

  var preset = tablePresets[key];
  if (!preset) return;

  $('#tbl-cols-count').val(preset.cols);
  $('#tbl-rows-count').val(preset.rows);
  $('#tbl-header-theme').val(preset.theme);

  renderColumnConfigInputs(preset.data);
  updateLiveTablePreview();
}

function renderColumnConfigInputs(dataOverride) {
  var count = parseInt($('#tbl-cols-count').val()) || 3;
  if (count < 1) count = 1;
  if (count > 8) count = 8;
  $('#tbl-cols-count').val(count);

  var container = $('#col-config-container');
  container.empty();

  var equalWidth = (100 / count).toFixed(1);

  for (var i = 0; i < count; i++) {
    var defHeader = (dataOverride && dataOverride[i]) ? dataOverride[i].header : ('Kolom ' + (i + 1));
    var defWidth = (dataOverride && dataOverride[i]) ? dataOverride[i].width : equalWidth;
    var defAlign = (dataOverride && dataOverride[i]) ? dataOverride[i].align : (i === 0 ? 'center' : 'left');

    var rowHtml = '<div class="col-config-item" style="display: flex; align-items: center; gap: 8px; background: #ffffff; padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1;">' +
      '<span style="font-size: 11px; font-weight: 700; color: #64748b; width: 60px;">Kolom ' + (i + 1) + ':</span>' +
      '<input type="text" class="form-control input-sm col-header-title" value="' + defHeader + '" placeholder="Judul Header Kolom" style="flex: 2;" oninput="updateLiveTablePreview()">' +
      '<div style="display: flex; align-items: center; gap: 4px; flex: 1;">' +
        '<input type="number" class="form-control input-sm col-width-pct" value="' + defWidth + '" min="2" max="98" style="text-align: center;" oninput="calcTotalWidthBadge(); updateLiveTablePreview();">' +
        '<span style="font-size: 11px; color: #64748b;">%</span>' +
      '</div>' +
      '<select class="form-control input-sm col-align-select" style="flex: 1;" onchange="updateLiveTablePreview()">' +
        '<option value="left"' + (defAlign === 'left' ? ' selected' : '') + '>Rata Kiri</option>' +
        '<option value="center"' + (defAlign === 'center' ? ' selected' : '') + '>Rata Tengah</option>' +
        '<option value="right"' + (defAlign === 'right' ? ' selected' : '') + '>Rata Kanan</option>' +
      '</select>' +
    '</div>';

    container.append(rowHtml);
  }

  calcTotalWidthBadge();
  updateLiveTablePreview();
}

function calcTotalWidthBadge() {
  var total = 0;
  $('.col-width-pct').each(function() {
    total += parseFloat($(this).val()) || 0;
  });
  total = Math.round(total);
  var badge = $('#tbl-width-total-badge');
  badge.text('Total: ' + total + '%');
  if (total === 100) {
    badge.css('background', '#166534');
  } else {
    badge.css('background', '#b45309');
  }
}

function distributeEvenlyCols() {
  var count = parseInt($('#tbl-cols-count').val()) || 1;
  var evenPct = (100 / count).toFixed(1);
  $('.col-width-pct').val(evenPct);
  calcTotalWidthBadge();
  updateLiveTablePreview();
}

function updateLiveTablePreview() {
  var cols = parseInt($('#tbl-cols-count').val()) || 1;
  var rows = parseInt($('#tbl-rows-count').val()) || 1;
  var theme = $('#tbl-header-theme').val();
  var themeClass = (theme === 'solid-green') ? 'table-theme-solid-green' : (theme === 'gray' ? 'table-theme-gray' : 'table-theme-ppid');

  var headers = [];
  var widths = [];
  var aligns = [];

  $('.col-header-title').each(function() { headers.push($(this).val() || 'Kolom'); });
  $('.col-width-pct').each(function() { widths.push(parseFloat($(this).val()) || 10); });
  $('.col-align-select').each(function() { aligns.push($(this).val() || 'left'); });

  var html = '<table class="table table-bordered table-striped ' + themeClass + '" style="width: 100%; border-collapse: collapse; margin: 0; font-size: 12px;">';
  html += '<thead><tr>';
  for (var c = 0; c < cols; c++) {
    var h = headers[c] || ('Kolom ' + (c + 1));
    var w = widths[c] || (100 / cols).toFixed(1);
    var a = aligns[c] || 'left';
    html += '<th style="width: ' + w + '%; text-align: ' + a + ';">' + h + ' <span style="font-weight: normal; font-size: 10px; opacity: 0.8;">(' + w + '%)</span></th>';
  }
  html += '</tr></thead><tbody>';

  for (var r = 0; r < rows; r++) {
    html += '<tr>';
    for (var c = 0; c < cols; c++) {
      var w = widths[c] || (100 / cols).toFixed(1);
      var a = aligns[c] || 'left';
      var sample = (c === 0) ? (r + 1) : ('Contoh teks data ' + (r + 1));
      html += '<td style="width: ' + w + '%; text-align: ' + a + ';">' + sample + '</td>';
    }
    html += '</tr>';
  }
  html += '</tbody></table>';

  $('#tbl-live-preview-box').html(html);
}

function insertCustomTableToEditor() {
  var cols = parseInt($('#tbl-cols-count').val()) || 1;
  var rows = parseInt($('#tbl-rows-count').val()) || 1;
  var theme = $('#tbl-header-theme').val();
  var themeClass = (theme === 'solid-green') ? 'table-theme-solid-green' : (theme === 'gray' ? 'table-theme-gray' : 'table-theme-ppid');

  var headers = [];
  var widths = [];
  var aligns = [];

  $('.col-header-title').each(function() { headers.push($(this).val() || 'Kolom'); });
  $('.col-width-pct').each(function() { widths.push(parseFloat($(this).val()) || (100 / cols).toFixed(1)); });
  $('.col-align-select').each(function() { aligns.push($(this).val() || 'left'); });

  var activePresetKey = $('.btn-preset-table.active').attr('id') ? $('.btn-preset-table.active').attr('id').replace('preset-btn-', '') : '';
  var preset = tablePresets[activePresetKey];

  var html = '<table class="table table-bordered table-striped ' + themeClass + '" style="width: 100%; margin: 16px 0; border-collapse: collapse; font-size: 13px;">';
  html += '<thead><tr>';
  for (var c = 0; c < cols; c++) {
    var h = headers[c] || ('Kolom ' + (c + 1));
    var w = widths[c] || (100 / cols).toFixed(1);
    var a = aligns[c] || 'left';
    html += '<th style="width: ' + w + '%; text-align: ' + a + ';">' + h + '</th>';
  }
  html += '</tr></thead><tbody>';

  for (var r = 0; r < rows; r++) {
    html += '<tr>';
    for (var c = 0; c < cols; c++) {
      var w = widths[c] || (100 / cols).toFixed(1);
      var a = aligns[c] || 'left';
      var sample = '&nbsp;';
      if (preset && preset.data && preset.data[c]) {
        sample = (c === 0) ? (r + 1) : preset.data[c].sample;
      } else {
        sample = (c === 0) ? (r + 1) : ('Isi baris ' + (r + 1));
      }
      html += '<td style="width: ' + w + '%; text-align: ' + a + ';">' + sample + '</td>';
    }
    html += '</tr>';
  }
  html += '</tbody></table><p><br></p>';

  $('#editor_content').summernote('pasteHTML', html);
  $('#modal-table-builder').modal('hide');
  updateSummernoteCode();
}

// Persiapkan data jika form dikirim via submit standar
function prepareFormSubmit() {
  if (typeof window.ensurePdfDeleteButtons === 'function') {
    window.ensurePdfDeleteButtons();
  }
  var code = $('#editor_content').summernote('code');
  $('#editor_content').val(code);
}

// Simpan Konten Halaman via AJAX
function submitContentAjax() {
  if (typeof window.ensurePdfDeleteButtons === 'function') {
    window.ensurePdfDeleteButtons();
  }
  var slug = document.getElementById('editor_slug').value.trim();
  var title = document.getElementById('editor_title').value.trim();
  var content = $('#editor_content').summernote('code');

  if (!title) {
    alert('Judul halaman wajib diisi.');
    document.getElementById('editor_title').focus();
    return;
  }

  var btnIcon = document.getElementById('btn-save-icon');
  var btnText = document.getElementById('btn-save-text');
  if (btnIcon) btnIcon.className = 'fa fa-spinner fa-spin';
  if (btnText) btnText.textContent = 'Menyimpan...';

  $.ajax({
    url: 'api_menu.php?action=save_page_content',
    type: 'POST',
    data: {
      action: 'save_page_content',
      slug: slug,
      title: title,
      content: content
    },
    dataType: 'json',
    success: function(res) {
      if (btnIcon) btnIcon.className = 'fa fa-save';
      if (btnText) btnText.textContent = 'Simpan Konten';

      var alertBox = document.getElementById('ajax-alert');
      if (res.success) {
        alertBox.className = 'alert alert-success';
        alertBox.innerHTML = '<i class="fa fa-check-circle"></i> ' + (res.message || 'Konten halaman berhasil disimpan!');
        alertBox.style.display = 'block';

        var now = new Date();
        var dateStr = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0') + ' ' +
                      String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0') + ':' + String(now.getSeconds()).padStart(2, '0');
        var updatedElem = document.getElementById('last-updated-text');
        if (updatedElem) updatedElem.textContent = dateStr;

        window.scrollTo({ top: 0, behavior: 'smooth' });
        setTimeout(function() {
          $(alertBox).fadeOut(500);
        }, 3500);
        if (typeof window.ensurePdfDeleteButtons === 'function') {
          window.ensurePdfDeleteButtons();
        }
      } else {
        alertBox.className = 'alert alert-danger';
        alertBox.innerHTML = '<i class="fa fa-exclamation-circle"></i> ' + (res.message || 'Gagal menyimpan konten halaman.');
        alertBox.style.display = 'block';
      }
    },
    error: function(xhr, status, error) {
      if (btnIcon) btnIcon.className = 'fa fa-save';
      if (btnText) btnText.textContent = 'Simpan Konten';

      var alertBox = document.getElementById('ajax-alert');
      var errDetail = '';
      if (xhr.status === 401) {
        errDetail = 'Sesi login telah berakhir. Silakan muat ulang halaman dan login kembali.';
      } else if (xhr.status === 403) {
        errDetail = 'Akses ditolak (403). Periksa hak akses akun atau izin tulis folder di VPS.';
      } else if (xhr.status === 413) {
        errDetail = 'Ukuran konten terlalu besar (413 Payload Too Large).';
      } else if (xhr.responseText) {
        try {
          var parsed = JSON.parse(xhr.responseText);
          errDetail = parsed.message || '';
        } catch(e) {
          errDetail = xhr.responseText.replace(/<[^>]*>/g, ' ').substring(0, 180);
        }
      }

      var finalMsg = errDetail || error || 'Terjadi kendala koneksi atau izin file di server VPS.';
      if (alertBox) {
        alertBox.className = 'alert alert-danger';
        alertBox.innerHTML = '<i class="fa fa-exclamation-circle"></i> <strong>Gagal Menyimpan:</strong> ' + finalMsg;
        alertBox.style.display = 'block';
      }
      alert('Gagal Menyimpan: ' + finalMsg);
    }
  });
}

// ==========================================
// PENGELOLA DOKUMEN PDF (MODAL & BUILDER)
// ==========================================
var currentPdfSourceTab = 'upload';
var currentPdfType = 'embed';

function escapeHtml(str) {
  if (!str) return '';
  return $('<div>').text(str).html();
}

function openPdfManagerModal() {
  $('#modal-pdf-builder').modal('show');
  updatePdfLivePreview();
}

function switchPdfSourceTab(tab) {
  currentPdfSourceTab = tab;
  if (tab === 'upload') {
    $('#pdf-source-tab-upload').addClass('active').css({ 'border': '2px solid #006316', 'background': '#f0fdf4', 'color': '#166534' });
    $('#pdf-source-tab-url').removeClass('active').css({ 'border': '1px solid #cbd5e1', 'background': '#ffffff', 'color': '#475569' });
    $('#pdf-panel-upload').show();
    $('#pdf-panel-url').hide();
  } else {
    $('#pdf-source-tab-url').addClass('active').css({ 'border': '2px solid #006316', 'background': '#f0fdf4', 'color': '#166534' });
    $('#pdf-source-tab-upload').removeClass('active').css({ 'border': '1px solid #cbd5e1', 'background': '#ffffff', 'color': '#475569' });
    $('#pdf-panel-url').show();
    $('#pdf-panel-upload').hide();
  }
  updatePdfLivePreview();
}

function resetPdfUpload() {
  $('#pdf-file-input').val('');
  $('#pdf-active-url').val('');
  $('#pdf-upload-idle-ui').show();
  $('#pdf-upload-progress-ui').hide();
  $('#pdf-upload-success-ui').hide();
  updatePdfLivePreview();
}

function handlePdfFileSelected(input) {
  if (!input.files || !input.files[0]) return;
  var file = input.files[0];

  // Validasi format file
  var ext = file.name.split('.').pop().toLowerCase();
  if (ext !== 'pdf' && ext !== 'doc' && ext !== 'docx' && ext !== 'xls' && ext !== 'xlsx') {
    alert('Harap pilih berkas dengan format PDF (.pdf).');
    input.value = '';
    return;
  }

  // Tampilkan progress UI
  $('#pdf-upload-idle-ui').hide();
  $('#pdf-upload-progress-ui').show();
  $('#pdf-upload-success-ui').hide();
  $('#pdf-upload-progress-bar').css('width', '5%');
  $('#pdf-upload-status-text').text('Menyiapkan ' + file.name + '...');

  var slugParam = encodeURIComponent('<?php echo htmlspecialchars($slug, ENT_QUOTES); ?>');
  var CHUNK_SIZE = 1024 * 1024; // 1 MB per chunk (aman di bawah batas 2MB limit php.ini)
  var totalChunks = Math.ceil(file.size / CHUNK_SIZE);
  var uploadId = 'up_' + Date.now() + '_' + Math.floor(Math.random() * 1000000);
  var currentChunk = 0;

  function uploadNextChunk() {
    var start = currentChunk * CHUNK_SIZE;
    var end = Math.min(start + CHUNK_SIZE, file.size);
    var chunkBlob = file.slice(start, end);

    var formData = new FormData();
    formData.append('upload_id', uploadId);
    formData.append('chunk_index', currentChunk);
    formData.append('total_chunks', totalChunks);
    formData.append('filename', file.name);
    formData.append('file_chunk', chunkBlob, file.name);

    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'editor.php?action=upload_pdf_chunk&slug=' + slugParam, true);

    xhr.upload.onprogress = function(e) {
      if (e.lengthComputable) {
        var basePct = (currentChunk / totalChunks) * 100;
        var chunkPct = (e.loaded / e.total) * (100 / totalChunks);
        var totalPct = Math.min(96, Math.round(basePct + chunkPct));
        $('#pdf-upload-progress-bar').css('width', totalPct + '%');
      }
    };

    xhr.onload = function() {
      if (xhr.status === 200) {
        var res;
        try {
          res = JSON.parse(xhr.responseText);
        } catch (e) {
          console.error('Server response:', xhr.responseText);
          alert('Respon server tidak valid saat mengunggah berkas.');
          resetPdfUpload();
          return;
        }

        if (res.success) {
          currentChunk++;
          var pct = Math.min(98, Math.round((currentChunk / totalChunks) * 100));
          $('#pdf-upload-progress-bar').css('width', pct + '%');
          if (totalChunks > 1) {
            $('#pdf-upload-status-text').text('Mengunggah ' + file.name + ' (' + pct + '% - Bagian ' + currentChunk + ' dari ' + totalChunks + ')...');
          } else {
            $('#pdf-upload-status-text').text('Memproses dokumen...');
          }

          if (res.completed) {
            // Selesai seluruh chunk
            $('#pdf-upload-progress-bar').css('width', '100%');
            setTimeout(function() {
              $('#pdf-upload-progress-ui').hide();
              $('#pdf-upload-success-ui').show();
              $('#pdf-success-filename').text(res.filename);
              $('#pdf-success-filesize').text(res.size + ' • Berhasil diunggah ke server');
              $('#pdf-active-url').val(res.url);

              // Set judul jika masih kosong
              var curTitle = $('#pdf-doc-title').val().trim();
              if (!curTitle && res.original_name) {
                var cleanTitle = res.original_name.replace(/[_\-]+/g, ' ').replace(/\s+/g, ' ').trim();
                $('#pdf-doc-title').val(cleanTitle.charAt(0).toUpperCase() + cleanTitle.slice(1));
              }
              updatePdfLivePreview();
            }, 300);
          } else {
            // Lanjut ke chunk berikutnya
            uploadNextChunk();
          }
        } else {
          alert('Gagal unggah: ' + (res.message || 'Terjadi kesalahan saat memproses berkas.'));
          resetPdfUpload();
        }
      } else {
        alert('Gagal mengunggah berkas ke server (HTTP ' + xhr.status + ').');
        resetPdfUpload();
      }
    };

    xhr.onerror = function() {
      alert('Terjadi gangguan jaringan saat mengunggah.');
      resetPdfUpload();
    };

    xhr.send(formData);
  }

  // Mulai upload chunk pertama
  uploadNextChunk();
}

function selectPdfType(type) {
  currentPdfType = type;
  $('.pdf-type-card').removeClass('active').css({ 'border': '1px solid #cbd5e1', 'background': '#ffffff' });
  $('.pdf-type-card input[type="radio"]').prop('checked', false);

  $('#pdf-type-label-' + type).addClass('active').css({ 'border': '2px solid #006316', 'background': '#f0fdf4' });
  $('#pdf-type-label-' + type + ' input[type="radio"]').prop('checked', true);

  updatePdfLivePreview();
}

function getActivePdfUrl() {
  if (currentPdfSourceTab === 'upload') {
    return $('#pdf-active-url').val().trim();
  } else {
    return $('#pdf-url-input').val().trim();
  }
}

function updatePdfLivePreview() {
  var url = getActivePdfUrl();
  var title = $('#pdf-doc-title').val().trim() || 'Dokumen Resmi PPID';
  var height = parseInt($('#pdf-viewer-height').val(), 10) || 620;
  var previewBox = $('#pdf-live-preview-box');

  var displayUrl = (url && url !== '#') ? url : '';

  var html = '';
  if (currentPdfType === 'embed') {
    html = '<div style="border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #ffffff;">' +
             '<div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">' +
               '<div style="display: flex; align-items: center; gap: 10px;">' +
                 '<span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 6px; background: #fee2e2; color: #dc2626; font-size: 15px;"><i class="fa fa-file-pdf-o"></i></span>' +
                 '<div>' +
                   '<strong style="color: #0f172a; font-size: 13px; display: block;">' + escapeHtml(title) + '</strong>' +
                   '<span style="color: #64748b; font-size: 11px;">Format PDF &bull; Dokumen Resmi PPID</span>' +
                 '</div>' +
               '</div>' +
               '<div style="display: flex; gap: 6px;">' +
                 (displayUrl ? '<a href="' + displayUrl + '" target="_blank" class="btn btn-xs btn-default" style="border: 1px solid #cbd5e1; font-weight: 600; color: #334155;"><i class="fa fa-external-link"></i> Tab Baru</a>' : '<span class="btn btn-xs btn-default disabled" style="border: 1px solid #cbd5e1; opacity: 0.6;"><i class="fa fa-external-link"></i> Tab Baru</span>') +
                 (displayUrl ? '<a href="' + displayUrl + '" download class="btn btn-xs btn-success" style="background: #006316; border-color: #006316; color: #ffffff; font-weight: 600;"><i class="fa fa-download"></i> Unduh PDF</a>' : '<span class="btn btn-xs btn-success disabled" style="background: #006316; color: #ffffff; opacity: 0.6;"><i class="fa fa-download"></i> Unduh PDF</span>') +
               '</div>' +
             '</div>' +
             '<div style="height: 220px; background: #f8fafc; position: relative;">' +
               (displayUrl ?
                 '<iframe src="' + displayUrl + '#toolbar=0&navpanes=0" width="100%" height="100%" style="border: none; display: block; width: 100%; height: 220px;"></iframe>' :
                 '<div style="height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #64748b; font-size: 12px; gap: 6px;"><i class="fa fa-file-pdf-o" style="font-size: 30px; color: #dc2626; opacity: 0.5;"></i><span>Pilih berkas dokumen PDF untuk menampilkan pratinjau lembar</span></div>'
               ) +
             '</div>' +
           '</div>';
  } else if (currentPdfType === 'card') {
    html = '<div style="padding: 12px 16px; background: #f8fafc; border: 1px solid #cbd5e1; border-left: 5px solid #dc2626; border-radius: 6px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">' +
             '<div style="display: flex; align-items: center; gap: 12px;">' +
               '<span style="display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 6px; background: #fee2e2; color: #dc2626; font-size: 18px;"><i class="fa fa-file-pdf-o"></i></span>' +
               '<div>' +
                 '<h5 style="margin: 0 0 2px 0; font-size: 14px; font-weight: 700; color: #0f172a;">' + escapeHtml(title) + '</h5>' +
                 '<div style="font-size: 11px; color: #64748b; display: flex; align-items: center; gap: 6px;">' +
                   '<span class="badge" style="background: #dc2626; font-size: 9px; font-weight: 700; border-radius: 3px; padding: 2px 5px;">PDF</span>' +
                   '<span>Salinan Berkas Resmi PPID Kanwil Kemenag Kaltara</span>' +
                 '</div>' +
               '</div>' +
             '</div>' +
             '<div style="display: flex; gap: 6px;">' +
               '<span class="btn btn-default btn-xs" style="border: 1px solid #cbd5e1; font-weight: 600;"><i class="fa fa-eye"></i> Lihat</span>' +
               '<span class="btn btn-success btn-xs" style="background: #006316; border-color: #006316; font-weight: 700;"><i class="fa fa-download"></i> Unduh PDF</span>' +
             '</div>' +
           '</div>';
  } else {
    html = '<div style="padding: 8px 0;">' +
             '<span class="btn btn-success btn-sm" style="background: #006316; border-color: #006316; color: #ffffff; font-weight: 700; padding: 6px 14px; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px;">' +
               '<i class="fa fa-download"></i> ' + escapeHtml(title) +
             '</span>' +
           '</div>';
  }

  previewBox.html(html);
}

function insertPdfToEditor() {
  var url = getActivePdfUrl();
  if (!url || url === '#') {
    alert('Silakan unggah file PDF terlebih dahulu atau masukkan tautan URL dokumen.');
    if (currentPdfSourceTab === 'upload') {
      $('#pdf-file-input').click();
    } else {
      $('#pdf-url-input').focus();
    }
    return;
  }

  var title = $('#pdf-doc-title').val().trim() || 'Dokumen Resmi PPID';
  var height = parseInt($('#pdf-viewer-height').val(), 10) || 620;
  var safeTitle = escapeHtml(title);

  var html = '';
  if (currentPdfType === 'embed') {
    html = '<div class="pdf-viewer-card" style="margin: 20px 0; border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; background: #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.06);">' +
             '<div class="pdf-viewer-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 12px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">' +
               '<div style="display: flex; align-items: center; gap: 12px;">' +
                 '<span style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 6px; background: #fee2e2; color: #dc2626; font-size: 17px; flex-shrink: 0;"><i class="fa fa-file-pdf-o"></i></span>' +
                 '<div>' +
                   '<strong style="color: #0f172a; font-size: 14px; display: block; line-height: 1.3;">' + safeTitle + '</strong>' +
                   '<span style="color: #64748b; font-size: 12px;">Dokumen Resmi PPID &bull; Format PDF</span>' +
                 '</div>' +
               '</div>' +
               '<div style="display: flex; gap: 8px; flex-shrink: 0; align-items: center;">' +
                 '<a href="' + url + '" target="_blank" class="btn btn-sm btn-default" style="border: 1px solid #cbd5e1; font-weight: 600; color: #334155; font-size: 12px; border-radius: 6px; padding: 5px 12px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">' +
                   '<i class="fa fa-external-link"></i> Buka Tab Baru' +
                 '</a>' +
                 '<a href="' + url + '" download class="btn btn-sm btn-success" style="background: #006316; border-color: #006316; color: #ffffff; font-weight: 600; font-size: 12px; border-radius: 6px; padding: 5px 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">' +
                   '<i class="fa fa-download"></i> Unduh PDF' +
                 '</a>' +
                 '<button type="button" class="btn btn-sm btn-danger pdf-inline-remove-btn" onclick="removePdfBlockInline(this)" style="background: #dc2626; border-color: #dc2626; color: #ffffff; font-weight: 600; font-size: 12px; border-radius: 6px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;" title="Hapus Dokumen PDF ini dari Halaman">' +
                   '<i class="fa fa-trash"></i> Hapus' +
                 '</button>' +
               '</div>' +
             '</div>' +
             '<div style="position: relative; width: 100%; height: ' + height + 'px; background: #f1f5f9;">' +
               '<iframe src="' + url + '#toolbar=1&navpanes=0" width="100%" height="100%" style="border: none; display: block; width: 100%; height: 100%;" loading="lazy"></iframe>' +
             '</div>' +
           '</div>' +
           '<p><br></p>';
  } else if (currentPdfType === 'card') {
    html = '<div class="pdf-download-box" style="margin: 18px 0; padding: 16px 20px; background: #f8fafc; border: 1px solid #cbd5e1; border-left: 5px solid #dc2626; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">' +
             '<div style="display: flex; align-items: center; gap: 14px; min-width: 240px; flex: 1;">' +
               '<span style="display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 8px; background: #fee2e2; color: #dc2626; font-size: 22px; flex-shrink: 0;"><i class="fa fa-file-pdf-o"></i></span>' +
               '<div>' +
                 '<h5 style="margin: 0 0 4px 0; font-size: 15px; font-weight: 700; color: #0f172a;">' + safeTitle + '</h5>' +
                 '<div style="font-size: 12px; color: #64748b; display: flex; align-items: center; gap: 8px;">' +
                   '<span class="badge" style="background: #dc2626; font-size: 10px; font-weight: 700; border-radius: 4px; padding: 2px 6px;">PDF</span>' +
                   '<span>Salinan Berkas Resmi PPID Kanwil Kemenag Kaltara</span>' +
                 '</div>' +
               '</div>' +
             '</div>' +
             '<div style="display: flex; gap: 8px; flex-shrink: 0; align-items: center;">' +
               '<a href="' + url + '" target="_blank" class="btn btn-default" style="border: 1px solid #cbd5e1; font-weight: 600; color: #334155; font-size: 13px; border-radius: 6px; padding: 8px 16px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">' +
                 '<i class="fa fa-eye"></i> Lihat' +
               '</a>' +
               '<a href="' + url + '" download class="btn btn-success" style="background: #006316; border-color: #006316; color: #ffffff; font-weight: 700; font-size: 13px; border-radius: 6px; padding: 8px 18px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">' +
                 '<i class="fa fa-download"></i> Unduh PDF' +
               '</a>' +
               '<button type="button" class="btn btn-danger btn-sm pdf-inline-remove-btn" onclick="removePdfBlockInline(this)" style="background: #dc2626; border-color: #dc2626; color: #ffffff; font-weight: 700; font-size: 13px; border-radius: 6px; padding: 8px 14px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;" title="Hapus Dokumen PDF ini">' +
                 '<i class="fa fa-trash"></i> Hapus' +
               '</button>' +
             '</div>' +
           '</div>' +
           '<p><br></p>';
  } else {
    html = '<p class="pdf-button-wrapper" style="display: inline-flex; align-items: center; gap: 8px; margin: 10px 0;">' +
             '<a href="' + url + '" target="_blank" class="btn btn-success" style="background: #006316; border-color: #006316; color: #ffffff; font-weight: 700; padding: 8px 18px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">' +
               '<i class="fa fa-download"></i> ' + safeTitle +
             '</a>' +
             '<button type="button" class="btn btn-danger btn-sm pdf-inline-remove-btn" onclick="removePdfBlockInline(this)" style="background: #dc2626; border-color: #dc2626; color: #ffffff; font-weight: 700; padding: 6px 12px; border-radius: 6px; cursor: pointer;" title="Hapus Tombol Dokumen Ini">' +
               '<i class="fa fa-trash"></i> Hapus' +
             '</button>' +
           '</p><p><br></p>';
  }

  $('#editor_content').summernote('pasteHTML', html);
  $('#modal-pdf-builder').modal('hide');
  updateSummernoteCode();
}

// ==========================================================================
// CONTROLLER: Hapus & Kelola Blok PDF di dalam Editor
// ==========================================================================
var activePdfElement = null;

function positionPdfFloatingBar($target) {
  if (!$target || !$target.length) {
    hidePdfFloatingBar();
    return;
  }
  activePdfElement = $target;
  $('.pdf-active-block').removeClass('pdf-active-block');
  $target.addClass('pdf-active-block');

  var docTitle = $target.find('strong, h5').first().text().trim() || 'Dokumen PDF';
  $('#pdf-bar-doc-name').text(docTitle);

  var offset = $target.offset();
  var width = $target.outerWidth();
  var $bar = $('#pdf-block-floating-bar');
  $bar.css('display', 'flex');
  var barWidth = $bar.outerWidth() || 290;

  var top = Math.max(10, offset.top - 46);
  var left = Math.max(10, offset.left + width - barWidth);

  $bar.css({
    top: top + 'px',
    left: left + 'px'
  });
}

function hidePdfFloatingBar() {
  $('#pdf-block-floating-bar').hide();
  if (activePdfElement) {
    activePdfElement.removeClass('pdf-active-block');
    activePdfElement = null;
  }
}

// Deteksi Hover atau Klik pada Kartu PDF di dalam Editor
$('.note-editable').on('mouseenter click', '.pdf-viewer-card, .pdf-download-box', function(e) {
  positionPdfFloatingBar($(this));
});

// Sembunyikan floating bar saat klik di luar
$(document).on('mousedown', function(e) {
  if (!$(e.target).closest('.pdf-viewer-card, .pdf-download-box, #pdf-block-floating-bar').length) {
    hidePdfFloatingBar();
  }
});

// Update posisi saat scroll editor atau window
$(window).on('scroll resize', function() {
  if (activePdfElement && activePdfElement.is(':visible')) {
    positionPdfFloatingBar(activePdfElement);
  }
});

// Tombol Hapus pada Floating Action Bar
$('#btn-delete-active-pdf').on('click', function(e) {
  e.preventDefault();
  e.stopPropagation();
  if (!activePdfElement || !activePdfElement.length) return;

  var docName = activePdfElement.find('strong, h5').first().text().trim() || 'dokumen PDF ini';
  if (confirm('Apakah Anda yakin ingin menghapus dokumen "' + docName + '" dari editor?')) {
    activePdfElement.fadeOut(200, function() {
      $(this).remove();
      hidePdfFloatingBar();
      updateSummernoteCode();

      var alertBox = document.getElementById('ajax-alert');
      if (alertBox) {
        alertBox.className = 'alert alert-info';
        alertBox.innerHTML = '<i class="fa fa-info-circle"></i> Dokumen PDF berhasil dihapus dari editor. Klik tombol <strong>Simpan Konten</strong> untuk menerapkan perubahan.';
        alertBox.style.display = 'block';
        setTimeout(function() { $(alertBox).fadeOut(500); }, 4000);
      }
    });
  }
});

// Tombol Tutup Floating Bar
$('#btn-close-pdf-bar').on('click', function(e) {
  e.preventDefault();
  hidePdfFloatingBar();
});

// Handler Hapus Inline dari Tombol Merah
window.removePdfBlockInline = function(btn) {
  var $card = $(btn).closest('.pdf-viewer-card, .pdf-download-box, .pdf-button-wrapper');
  if (!$card.length) return;
  var docName = $card.find('strong, h5').first().text().trim() || 'dokumen PDF ini';
  if (confirm('Apakah Anda yakin ingin menghapus dokumen "' + docName + '" dari editor?')) {
    $card.fadeOut(200, function() {
      $(this).remove();
      hidePdfFloatingBar();
      updateSummernoteCode();
      $('.note-editable').trigger('input').trigger('change');

      var alertBox = document.getElementById('ajax-alert');
      if (alertBox) {
        alertBox.className = 'alert alert-info';
        alertBox.innerHTML = '<i class="fa fa-info-circle"></i> Dokumen PDF berhasil dihapus dari editor. Klik tombol <strong>Simpan Konten</strong> untuk menerapkan perubahan.';
        alertBox.style.display = 'block';
        setTimeout(function() { $(alertBox).fadeOut(500); }, 4000);
      }
    });
  }
};

</script>

<!-- Floating Action Toolbar untuk Menghapus / Mengatur Blok PDF di Editor -->
<div id="pdf-block-floating-bar">
  <span class="pdf-bar-title">
    <i class="fa fa-file-pdf-o" style="color: #dc2626;"></i>
    <span id="pdf-bar-doc-name">Dokumen PDF Terpilih</span>
  </span>
  <button type="button" class="btn-delete-pdf" id="btn-delete-active-pdf" title="Hapus seluruh blok dokumen PDF ini dari editor">
    <i class="fa fa-trash"></i> Hapus Dokumen Ini
  </button>
  <button type="button" class="btn-cancel-pdf-select" id="btn-close-pdf-bar" title="Tutup bilah tindakan">
    &times;
  </button>
</div>
</body>
</html>
