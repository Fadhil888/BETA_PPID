<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!ppid_can_access('infografis')) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengelola Infografis.']);
    exit;
}

$action = trim($_POST['action'] ?? ($_GET['action'] ?? ''));

// 1. Simpan atau Edit Infografis (dengan dukungan Upload File)
if ($action === 'save') {
    $id = trim($_POST['id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $link = trim($_POST['link'] ?? '');
    $sortOrder = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;
    $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
    $existingImg = trim($_POST['existing_img'] ?? '');
    $img = $existingImg;

    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Judul infografis wajib diisi.']);
        exit;
    }

    // Tangani unggahan berkas gambar baru jika ada
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../images/infografis/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $fileTmp = $_FILES['image_file']['tmp_name'];
        $fileName = $_FILES['image_file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($ext, $allowedExts)) {
            echo json_encode(['success' => false, 'message' => 'Format file tidak didukung. Harap gunakan format JPG, PNG, atau WEBP.']);
            exit;
        }

        // Cek ukuran file (maksimal 5MB)
        if ($_FILES['image_file']['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Ukuran gambar terlalu besar (maksimal 5MB).']);
            exit;
        }

        $newFileName = 'infografis_' . time() . '_' . rand(100, 999) . '.' . $ext;
        $targetPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmp, $targetPath)) {
            $img = 'images/infografis/' . $newFileName;
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file yang diunggah ke server.']);
            exit;
        }
    } elseif (!empty($_POST['img_url'])) {
        $img = trim($_POST['img_url']);
    }

    if (empty($img)) {
        echo json_encode(['success' => false, 'message' => 'Harap unggah gambar infografis atau masukkan tautan URL gambar.']);
        exit;
    }

    $data = [
        'id' => $id,
        'title' => $title,
        'img' => $img,
        'link' => $link,
        'sort_order' => $sortOrder,
        'is_active' => $isActive
    ];

    $saved = simpan_infografis_ppid($data);
    if ($saved) {
        echo json_encode(['success' => true, 'message' => 'Infografis berhasil disimpan dan dipublikasikan ke website PPID.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan infografis ke database.']);
    }
    exit;
}

// 2. Ambil data satu infografis untuk modal edit
if ($action === 'get') {
    $id = trim($_GET['id'] ?? ($_POST['id'] ?? ''));
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID infografis tidak valid.']);
        exit;
    }

    $all = get_semua_infografis_ppid(false);
    foreach ($all as $item) {
        if (($item['id'] ?? '') === $id) {
            echo json_encode(['success' => true, 'data' => $item]);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Data infografis tidak ditemukan.']);
    exit;
}

// 3. Toggle status aktif/nonaktif
if ($action === 'toggle_status') {
    $id = trim($_POST['id'] ?? '');
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID infografis tidak valid.']);
        exit;
    }

    $status = isset($_POST['status']) ? (int)$_POST['status'] : null;
    $toggled = toggle_status_infografis_ppid($id, $status);
    if ($toggled) {
        echo json_encode(['success' => true, 'message' => 'Status infografis berhasil diperbarui.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status infografis.']);
    }
    exit;
}

// 4. Hapus Infografis
if ($action === 'delete') {
    $id = trim($_POST['id'] ?? '');
    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID infografis tidak valid.']);
        exit;
    }

    $deleted = hapus_infografis_ppid($id);
    if ($deleted) {
        echo json_encode(['success' => true, 'message' => 'Infografis berhasil dihapus.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus infografis.']);
    }
    exit;
}

// 5. Tarik Gambar & Judul dari Link Instagram atau Open Graph Web (OG Image)
if ($action === 'fetch_og') {
    $url = trim($_POST['url'] ?? ($_GET['url'] ?? ''));
    if (empty($url)) {
        echo json_encode(['success' => false, 'message' => 'Masukkan tautan link Instagram atau web terlebih dahulu.']);
        exit;
    }

    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . $url;
    }

    $uploadDir = __DIR__ . '/../images/infografis/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    // A. Jika link langsung mengarah ke file gambar
    $pathOnly = parse_url($url, PHP_URL_PATH) ?? '';
    $ext = strtolower(pathinfo($pathOnly, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $data = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && !empty($data)) {
            $filename = 'og_' . time() . '_' . rand(100, 999) . '.' . $ext;
            file_put_contents($uploadDir . $filename, $data);
            echo json_encode([
                'success' => true,
                'message' => 'Gambar berhasil diambil!',
                'img' => 'images/infografis/' . $filename,
                'title' => ucwords(str_replace(['-', '_'], ' ', pathinfo($pathOnly, PATHINFO_FILENAME))),
                'link' => $url
            ]);
            exit;
        }
    }

    // B. Tangani tautan Instagram secara khusus untuk mengambil gambar utuh beresolusi tinggi (tanpa crop bujursangkar)
    $imgData = null;
    $dlType = null;
    $sourceMediaUrl = null;

    $isInstagram = preg_match('~instagram\.com/(?:p|reel|tv)/([a-zA-Z0-9_-]+)~i', $url, $mShort);
    if ($isInstagram) {
        $shortcode = $mShort[1];
        $mediaEndpoints = [
            "https://www.instagram.com/p/{$shortcode}/media/?size=l",
            "https://instagram.com/p/{$shortcode}/media/?size=l"
        ];
        foreach ($mediaEndpoints as $mUrl) {
            $chMedia = curl_init();
            curl_setopt($chMedia, CURLOPT_URL, $mUrl);
            curl_setopt($chMedia, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chMedia, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($chMedia, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
            curl_setopt($chMedia, CURLOPT_TIMEOUT, 15);
            curl_setopt($chMedia, CURLOPT_SSL_VERIFYPEER, false);
            $resData = curl_exec($chMedia);
            $resCode = curl_getinfo($chMedia, CURLINFO_HTTP_CODE);
            $resType = curl_getinfo($chMedia, CURLINFO_CONTENT_TYPE);
            $resFinalUrl = curl_getinfo($chMedia, CURLINFO_EFFECTIVE_URL);
            curl_close($chMedia);

            if ($resCode === 200 && !empty($resData) && strlen($resData) > 5000 && stripos($resType, 'image/') !== false) {
                $imgData = $resData;
                $dlType = $resType;
                $sourceMediaUrl = $resFinalUrl;
                break;
            }
        }
    }

    // C. Tarik halaman web dengan User-Agent Crawler Resmi Instagram/Facebook untuk metadata (judul & caption)
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)');
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
        'Accept-Language: id,en-US;q=0.8,en;q=0.6'
    ]);
    $html = curl_exec($ch);
    curl_close($ch);

    if (empty($html) && empty($imgData)) {
        echo json_encode(['success' => false, 'message' => 'Gagal mengambil data dari URL tersebut (halaman kosong atau waktu koneksi habis).']);
        exit;
    }

    // Ekstrak meta og:image jika gambar belum didapat dari endpoint media resmi
    $imgUrl = $sourceMediaUrl;
    if (empty($imgData)) {
        if (preg_match('/<meta[^>]+property=[\"\x27]og:image[\"\x27][^>]+content=[\"\x27]([^\"]+)[\"\x27]/i', $html, $m)) {
            $imgUrl = html_entity_decode($m[1]);
        } elseif (preg_match('/<meta[^>]+content=[\"\x27]([^\"]+)[\"\x27][^>]+property=[\"\x27]og:image[\"\x27]/i', $html, $m)) {
            $imgUrl = html_entity_decode($m[1]);
        } elseif (preg_match('/<meta[^>]+name=[\"\x27]twitter:image[\"\x27][^>]+content=[\"\x27]([^\"]+)[\"\x27]/i', $html, $m)) {
            $imgUrl = html_entity_decode($m[1]);
        } elseif (preg_match('/<meta[^>]+property=[\"\x27]og:image:secure_url[\"\x27][^>]+content=[\"\x27]([^\"]+)[\"\x27]/i', $html, $m)) {
            $imgUrl = html_entity_decode($m[1]);
        } elseif (preg_match('/(https:\\/\\/scontent[^\s\"\\x27\\\\]+)/i', $html, $m)) {
            $imgUrl = html_entity_decode(stripslashes($m[1]));
        }
    }

    // Coba ekstrak judul / caption
    $title = '';
    if (!empty($html)) {
        if (preg_match('/<meta[^>]+property=[\"\x27]og:title[\"\x27][^>]+content=[\"\x27]([^\"]+)[\"\x27]/i', $html, $tm)) {
            $title = html_entity_decode($tm[1]);
        } elseif (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $tm)) {
            $title = html_entity_decode(strip_tags($tm[1]));
        }
    }

    // Bersihkan format caption Instagram jika terbungkus kutipan (mendukung "on Instagram" atau "di Instagram")
    if (preg_match('/(?:on|di)\s+Instagram:\s*[\"\x{201C}]?(.+?)(?:[\"\x{201D}]|$)/su', $title, $mCap)) {
        $title = $mCap[1];
    }
    // Jika ada baris baru, cari baris pertama yang bukan hanya hashtag
    $titleLines = explode("\n", str_replace("\r", "", $title));
    $chosenTitle = '';
    foreach ($titleLines as $line) {
        $cleanLine = trim($line);
        if (!empty($cleanLine)) {
            // Hindari baris yang murni hashtag seperti #SahabatReligiKaltara
            if (!preg_match('/^#[\w_]+$/', $cleanLine)) {
                $chosenTitle = $cleanLine;
                break;
            } elseif (empty($chosenTitle)) {
                $chosenTitle = $cleanLine;
            }
        }
    }
    if (!empty($chosenTitle)) {
        $title = $chosenTitle;
    }
    $title = ltrim($title, "# \t\n\r\0\x0B");
    if (mb_strlen($title) > 120) {
        $title = mb_substr($title, 0, 117) . '...';
    }

    // Unduh gambar ke folder lokal images/infografis/ jika belum diunduh
    if (empty($imgData) && !empty($imgUrl)) {
        $dlCh = curl_init();
        curl_setopt($dlCh, CURLOPT_URL, $imgUrl);
        curl_setopt($dlCh, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($dlCh, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($dlCh, CURLOPT_USERAGENT, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($dlCh, CURLOPT_TIMEOUT, 15);
        curl_setopt($dlCh, CURLOPT_SSL_VERIFYPEER, false);
        $imgData = curl_exec($dlCh);
        $dlCode = curl_getinfo($dlCh, CURLINFO_HTTP_CODE);
        $dlType = curl_getinfo($dlCh, CURLINFO_CONTENT_TYPE);
        curl_close($dlCh);

        if ($dlCode !== 200 || empty($imgData)) {
            $imgData = null;
        }
    }

    if (empty($imgData)) {
        echo json_encode([
            'success' => false,
            'message' => 'Tidak dapat mengunduh gambar utuh dari tautan tersebut. Pastikan postingan bersifat publik atau unggah berkas gambar secara manual.'
        ]);
        exit;
    }

    $imgExt = 'jpg';
    if (stripos($dlType, 'png') !== false) {
        $imgExt = 'png';
    } elseif (stripos($dlType, 'webp') !== false) {
        $imgExt = 'webp';
    }
    $filename = 'ig_og_' . time() . '_' . rand(100, 999) . '.' . $imgExt;
    $savedImg = 'images/infografis/' . $filename;
    file_put_contents($uploadDir . $filename, $imgData);

    echo json_encode([
        'success' => true,
        'message' => 'Berhasil mengambil gambar infografis utuh tanpa crop!',
        'img' => $savedImg,
        'original_img' => $imgUrl,
        'title' => trim($title),
        'link' => $url
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi API tidak dikenali.']);
