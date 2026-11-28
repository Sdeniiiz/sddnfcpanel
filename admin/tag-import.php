<?php
/**
 * Admin - NFC Uretim Paneli / Toplu Ice Aktarma (CSV & Metin)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'NFC Üretim - Toplu İçe Aktar';

$results = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu (CSRF).';
    } else {
        $defaultBusinessId = !empty($_POST['default_business_id']) ? (int)$_POST['default_business_id'] : null;
        $prodStatus = $_POST['production_status'] ?? 'pending';
        $status = $_POST['status'] ?? 'active';

        $rows = [];

        // 1. CSV Dosyasi Yuklenmisse
        if (!empty($_FILES['csv_file']['tmp_name'])) {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if ($handle !== false) {
                while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                    // Eger baslik satiri ise gec (UID kelimesi iceriyorsa)
                    if (isset($data[0]) && stripos($data[0], 'UID') !== false) {
                        continue;
                    }
                    if (!empty($data[0])) {
                        $rows[] = $data;
                    }
                }
                fclose($handle);
            }
        } 
        // 2. Metin Alanina Yapistirilmissa
        elseif (!empty($_POST['csv_text'])) {
            $lines = explode("\n", trim($_POST['csv_text']));
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || stripos($line, 'UID') !== false) continue;
                $parts = str_getcsv($line, ',');
                if (!empty($parts[0])) {
                    $rows[] = $parts;
                }
            }
        }

        if (empty($rows)) {
            $error = 'Lütfen bir CSV dosyası yükleyin veya metin alanına veri yapıştırın.';
        } else {
            $importedCount = 0;
            $skippedCount = 0;
            $errorsList = [];

            $insertStmt = $db->prepare("
                INSERT INTO tags (tag_code, uid, business_id, label, production_status, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");

            $checkUidStmt = $db->prepare("SELECT id FROM tags WHERE uid = ?");
            $checkCodeStmt = $db->prepare("SELECT id FROM tags WHERE tag_code = ?");

            foreach ($rows as $index => $row) {
                $uidRaw = trim($row[0] ?? '');
                $cleanUid = strtoupper(preg_replace('/[^A-F0-9]/', '', $uidRaw));

                if (empty($cleanUid)) {
                    $errorsList[] = "Satır #" . ($index + 1) . ": Geçersiz UID formatı.";
                    $skippedCount++;
                    continue;
                }

                // UID Kontrol
                $checkUidStmt->execute([$cleanUid]);
                if ($checkUidStmt->fetch()) {
                    $errorsList[] = "Satır #" . ($index + 1) . ": UID ({$cleanUid}) zaten sistemde kayıtlı!";
                    $skippedCount++;
                    continue;
                }

                // Tag Code Belirle
                $tagCode = strtoupper(trim($row[1] ?? ''));
                if (empty($tagCode)) {
                    $tagCode = strtoupper(bin2hex(random_bytes(3))); // Otomatik 6 karakter
                }

                // Tag Code kontrol
                $checkCodeStmt->execute([$tagCode]);
                if ($checkCodeStmt->fetch()) {
                    $tagCode = $tagCode . rand(10, 99);
                }

                $label = trim($row[2] ?? '');
                $rowBizId = !empty($row[3]) ? (int)$row[3] : $defaultBusinessId;

                try {
                    $insertStmt->execute([$tagCode, $cleanUid, $rowBizId, $label, $prodStatus, $status]);
                    $importedCount++;
                } catch (Exception $e) {
                    $errorsList[] = "Satır #" . ($index + 1) . ": Kayıt hatası - " . $e->getMessage();
                    $skippedCount++;
                }
            }

            log_audit(current_user()['id'], 'tags_bulk_imported', 'tags', null, "{$importedCount} adet etiket toplu aktarıldı, {$skippedCount} atlandı");

            $results = [
                'imported' => $importedCount,
                'skipped'  => $skippedCount,
                'errors'   => $errorsList
            ];
        }
    }
}

$businesses = $db->query("SELECT id, name FROM businesses ORDER BY name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 800px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($results !== null): ?>
        <div class="alert alert-success">
            <strong>İşlem Tamamlandı!</strong><br>
            Başarıyla İçe Aktarılan: <strong><?= $results['imported'] ?></strong> etiket<br>
            Atlanan / Hatalı: <strong><?= $results['skipped'] ?></strong> etiket
        </div>

        <?php if (!empty($results['errors'])): ?>
            <div class="card" style="margin-bottom: 2rem; border-color: #fecaca; background: #fff5f5;">
                <h4 style="color: var(--danger); margin-bottom: 0.75rem;">Atlanan Satırlar ve Sebepleri:</h4>
                <ul style="padding-left: 1.25rem; font-size: 0.85rem; color: #991b1b;">
                    <?php foreach (array_slice($results['errors'], 0, 15) as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                    <?php if (count($results['errors']) > 15): ?>
                        <li>... ve <?= count($results['errors']) - 15 ?> hata daha.</li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="form-card">
        <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1rem;">
            Fiziksel NFC Üretim Entegrasyonu (Excel / CSV)
        </h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.5rem;">
            Fabrikadan veya masaüstü NFC yazma uygulamanızdan aldığınız donanım UID listesini sisteme yükleyin. Sistem her birine benzersiz URL atayarak veritabanına işleyecektir.
        </p>

        <form action="<?= e(BASE_URL) ?>/admin/tag-import.php" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Varsayılan İşletme (İsteğe Bağlı)</label>
                <select name="default_business_id" class="form-control">
                    <option value="">-- İşletmesiz Olarak Depoya Aktar --</option>
                    <?php foreach ($businesses as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">CSV satırında özel bir işletme ID belirtilmemişse bu işletme atanır.</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Başlangıç Üretim Durumu</label>
                    <select name="production_status" class="form-control">
                        <option value="pending">Bekliyor (Henüz yazılmadı)</option>
                        <option value="written">Yazıldı (NFC çipe yazıldı)</option>
                        <option value="verified" selected>Doğrulandı (Hazır ve test edildi)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Yayın Durumu</label>
                    <select name="status" class="form-control">
                        <option value="active" selected>Aktif</option>
                        <option value="inactive">Pasif</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-top: 1rem;">
                <label class="form-label">1. Seçenek: CSV Dosyası Yükle</label>
                <input type="file" name="csv_file" class="form-control" accept=".csv,text/csv">
                <div class="form-text">CSV Formatı: <code>UID, TagKodu (Opsiyonel), Etiket/Masa (Opsiyonel)</code></div>
            </div>

            <div style="text-align: center; margin: 1.5rem 0; color: var(--text-muted); font-weight: 600;">
                — VEYA —
            </div>

            <div class="form-group">
                <label class="form-label">2. Seçenek: Metin Alanına Yapıştır</label>
                <textarea name="csv_text" class="form-control" rows="6" placeholder="04A291B2C3D4E5, TAG001, Masa 1&#10;04F1827394A5B6, TAG002, Kasa&#10;04C83910F72B51, TAG003, Masa 2" style="font-family: monospace; font-size: 0.88rem;"></textarea>
                <div class="form-text">Her satıra bir etiket gelecek şekilde virgülle ayrılmış veri yapıştırabilirsiniz.</div>
            </div>

            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                <a href="<?= e(BASE_URL) ?>/admin/tags.php" class="btn btn-outline btn-lg">Geri Dön</a>
                <button type="submit" class="btn btn-primary btn-lg">
                    <span>Etiketleri İçe Aktar</span>
                    <?= get_svg_icon('download', '', 18) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
