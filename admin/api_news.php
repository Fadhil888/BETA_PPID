<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!ppid_can_access('berita')) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengelola Berita.']);
    exit;
}

$action = trim($_POST['action'] ?? ($_GET['action'] ?? ''));

if ($action === 'scrape') {
    $url = trim($_POST['url'] ?? '');
    if (empty($url)) {
        echo json_encode(['success' => false, 'message' => 'Tautan URL berita tidak boleh kosong.']);
        exit;
    }

    $result = scrape_kemenag_news_metadata($url);
    echo json_encode($result);
    exit;
}

if ($action === 'save') {
    $title = trim($_POST['title'] ?? '');
    $img = trim($_POST['img'] ?? '');
    $preview = trim($_POST['preview'] ?? '');
    $link = trim($_POST['link'] ?? '');
    $published_at = trim($_POST['published_at'] ?? date('d M Y'));
    $img_position = trim($_POST['img_position'] ?? 'center 50%');
    $img_fit = trim($_POST['img_fit'] ?? 'cover');

    if (empty($title) || empty($link)) {
        echo json_encode(['success' => false, 'message' => 'Judul dan tautan berita wajib diisi.']);
        exit;
    }

    $newsData = [
        'title' => $title,
        'img' => $img ?: 'images/banner1.png',
        'full_img' => $img ?: 'images/banner1.png',
        'preview' => $preview,
        'link' => $link,
        'published_at' => $published_at,
        'img_position' => $img_position,
        'img_fit' => $img_fit
    ];

    $saved = simpan_berita_ppid($newsData);
    if ($saved) {
        echo json_encode(['success' => true, 'message' => 'Berita berhasil disimpan dan dipublikasikan ke website PPID.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan berita.']);
    }
    exit;
}

if ($action === 'delete') {
    $id = trim($_POST['id'] ?? '');
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID berita tidak valid.']);
        exit;
    }

    $deleted = hapus_berita_ppid($id);
    if ($deleted) {
        echo json_encode(['success' => true, 'message' => 'Berita berhasil dihapus.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus berita.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenal.']);
