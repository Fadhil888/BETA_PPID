<?php
/**
 * Backend API Manajemen Menu & Konten Halaman
 * PPID Kanwil Kemenag Kalimantan Utara
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/menu_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (!ppid_can_access('menu')) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengelola Menu & Konten.']);
    exit;
}

$action = trim($_POST['action'] ?? ($_GET['action'] ?? ''));

// 1. Ambil seluruh pohon menu
if ($action === 'get_navigation') {
    $nav = get_ppid_navigation();
    echo json_encode(['success' => true, 'data' => $nav]);
    exit;
}

// 2. Simpan / Perbarui Menu Utama
if ($action === 'save_menu') {
    $id = trim($_POST['id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? 'dropdown'); // dropdown | page | link
    $order = intval($_POST['order'] ?? 1);
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    $target = trim($_POST['target'] ?? '_self');
    $slug = trim($_POST['slug'] ?? '');
    $url = trim($_POST['url'] ?? '');

    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Judul menu wajib diisi.']);
        exit;
    }

    if ($type === 'page') {
        if (empty($slug)) {
            $slug = ppid_slugify($title);
        }
        $url = 'page.php?slug=' . $slug;
        // Pastikan ada draft konten awal jika belum ada
        if (get_page_content($slug) === null) {
            save_page_content($slug, $title, '<p>Konten halaman ' . htmlspecialchars($title) . ' siap dilengkapi.</p>');
        }
    } elseif ($type === 'dropdown') {
        $slug = '';
        $url = '#';
    }

    $nav = get_ppid_navigation();
    $found = false;

    if (!empty($id)) {
        foreach ($nav as &$m) {
            if ($m['id'] === $id) {
                $m['title'] = $title;
                $m['type'] = $type;
                $m['order'] = $order;
                $m['status'] = $status;
                $m['target'] = $target;
                $m['slug'] = $slug;
                $m['url'] = $url;
                if (!isset($m['submenus'])) {
                    $m['submenus'] = [];
                }
                $found = true;
                break;
            }
        }
        unset($m);
    }

    if (!$found) {
        $newId = !empty($id) ? $id : ('menu-' . time() . '-' . rand(100, 999));
        $nav[] = [
            'id' => $newId,
            'title' => $title,
            'type' => $type,
            'order' => $order,
            'status' => $status,
            'target' => $target,
            'slug' => $slug,
            'url' => $url,
            'submenus' => []
        ];
    }

    save_ppid_navigation($nav);
    echo json_encode(['success' => true, 'message' => 'Menu utama berhasil disimpan.', 'data' => get_ppid_navigation()]);
    exit;
}

// 3. Hapus Menu Utama
if ($action === 'delete_menu') {
    $id = trim($_POST['id'] ?? '');
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID menu tidak valid.']);
        exit;
    }

    $nav = get_ppid_navigation();
    $filtered = [];
    foreach ($nav as $m) {
        if ($m['id'] !== $id) {
            $filtered[] = $m;
        }
    }

    save_ppid_navigation($filtered);
    echo json_encode(['success' => true, 'message' => 'Menu utama berhasil dihapus.', 'data' => get_ppid_navigation()]);
    exit;
}

// 4. Simpan / Perbarui Sub-Menu
if ($action === 'save_submenu') {
    $parentId = trim($_POST['parent_id'] ?? '');
    $id = trim($_POST['id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['type'] ?? 'page'); // page | link
    $order = intval($_POST['order'] ?? 1);
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    $target = trim($_POST['target'] ?? '_self');
    $slug = trim($_POST['slug'] ?? '');
    $url = trim($_POST['url'] ?? '');

    if (empty($parentId) || empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Induk menu dan judul sub-menu wajib diisi.']);
        exit;
    }

    if ($type === 'page') {
        if (empty($slug)) {
            $slug = ppid_slugify($title);
        }
        $url = 'page.php?slug=' . $slug;
        if (get_page_content($slug) === null) {
            save_page_content($slug, $title, '<p>Konten halaman ' . htmlspecialchars($title) . ' siap dilengkapi.</p>');
        }
    }

    $nav = get_ppid_navigation();
    $parentFound = false;

    foreach ($nav as &$m) {
        if ($m['id'] === $parentId) {
            $parentFound = true;
            if (!isset($m['submenus']) || !is_array($m['submenus'])) {
                $m['submenus'] = [];
            }

            $subFound = false;
            if (!empty($id)) {
                foreach ($m['submenus'] as &$sub) {
                    if ($sub['id'] === $id) {
                        $sub['title'] = $title;
                        $sub['type'] = $type;
                        $sub['order'] = $order;
                        $sub['status'] = $status;
                        $sub['target'] = $target;
                        $sub['slug'] = $slug;
                        $sub['url'] = $url;
                        $subFound = true;
                        break;
                    }
                }
                unset($sub);
            }

            if (!$subFound) {
                $newSubId = !empty($id) ? $id : ('sub-' . time() . '-' . rand(100, 999));
                $m['submenus'][] = [
                    'id' => $newSubId,
                    'title' => $title,
                    'type' => $type,
                    'order' => $order,
                    'status' => $status,
                    'target' => $target,
                    'slug' => $slug,
                    'url' => $url
                ];
            }
            break;
        }
    }
    unset($m);

    if (!$parentFound) {
        echo json_encode(['success' => false, 'message' => 'Induk menu tidak ditemukan.']);
        exit;
    }

    save_ppid_navigation($nav);
    echo json_encode(['success' => true, 'message' => 'Sub-menu berhasil disimpan.', 'data' => get_ppid_navigation()]);
    exit;
}

// 5. Hapus Sub-Menu
if ($action === 'delete_submenu') {
    $parentId = trim($_POST['parent_id'] ?? '');
    $id = trim($_POST['id'] ?? '');

    if (empty($parentId) || empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID induk dan ID sub-menu tidak valid.']);
        exit;
    }

    $nav = get_ppid_navigation();
    foreach ($nav as &$m) {
        if ($m['id'] === $parentId && !empty($m['submenus'])) {
            $filteredSubs = [];
            foreach ($m['submenus'] as $sub) {
                if ($sub['id'] !== $id) {
                    $filteredSubs[] = $sub;
                }
            }
            $m['submenus'] = $filteredSubs;
            break;
        }
    }
    unset($m);

    save_ppid_navigation($nav);
    echo json_encode(['success' => true, 'message' => 'Sub-menu berhasil dihapus.', 'data' => get_ppid_navigation()]);
    exit;
}

// 6. Ambil Konten Halaman
if ($action === 'get_page_content') {
    $slug = trim($_POST['slug'] ?? ($_GET['slug'] ?? ''));
    if (empty($slug)) {
        echo json_encode(['success' => false, 'message' => 'Slug halaman tidak valid.']);
        exit;
    }

    $page = get_page_content($slug);
    if ($page !== null) {
        echo json_encode(['success' => true, 'data' => $page]);
    } else {
        echo json_encode([
            'success' => true,
            'data' => [
                'slug' => $slug,
                'title' => ucwords(str_replace('-', ' ', $slug)),
                'content' => '<p>Konten halaman sedang disiapkan.</p>',
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ]);
    }
    exit;
}

// 7. Simpan Konten Halaman
if ($action === 'save_page_content') {
    $slug = trim($_POST['slug'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (empty($slug) || empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Slug dan judul halaman wajib diisi.']);
        exit;
    }

    $saved = save_page_content($slug, $title, $content);
    if ($saved) {
        echo json_encode(['success' => true, 'message' => 'Konten halaman berhasil disimpan dan dipublikasikan.']);
    } else {
        $pagesDir = get_ppid_pages_dir();
        $targetFile = $pagesDir . '/' . $slug . '.json';
        $writable = is_writable($pagesDir) && (!file_exists($targetFile) || is_writable($targetFile));
        $extra = !$writable ? ' Folder data/pages/ atau file ' . $slug . '.json tidak memiliki izin tulis (write permission) untuk webserver di server/VPS.' : '';
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan konten halaman.' . $extra]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi API tidak dikenali.']);
exit;
