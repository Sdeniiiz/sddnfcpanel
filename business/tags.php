<?php
/**
 * Isletme Paneli - NFC Etiketlerim & QR Kodlar
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$businessId = current_business_id();
$pageTitle = 'NFC Etiketlerim & QR Kodlar';

// Etiket Adi / Masa No Guncelleme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/business/tags.php');
    }

    if ($_POST['action'] === 'update_label') {
        $tagId = (int)$_POST['tag_id'];
        $label = trim($_POST['label'] ?? '');

        $stmt = $db->prepare("UPDATE tags SET label = ? WHERE id = ? AND business_id = ?");
        $stmt->execute([$label, $tagId, $businessId]);
        flash('default', 'Etiket / Masa adı başarıyla güncellendi.', 'success');
        redirect('/business/tags.php');
    }
}

// Isletmeye Ait Etiketleri Cek
$tagsStmt = $db->prepare("
    SELECT t.*, 
           COUNT(r.id) as read_count, 
           MAX(r.created_at) as last_read_at
    FROM tags t
    LEFT JOIN tag_reads r ON t.id = r.tag_id
    WHERE t.business_id = ?
    GROUP BY t.id
    ORDER BY t.id ASC
");
$tagsStmt->execute([$businessId]);
$tags = $tagsStmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="card" style="margin-bottom: 2rem;">
    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem;">
        Fiziksel NFC Etiketleriniz ve QR Kodlarınız
    </h3>
    <p style="font-size: 0.9rem; color: var(--text-muted);">
        İşletmenize tanımlı olan tüm masa etiketlerini, stant kartlarını ve bunlara karşılık gelen yüksek çözünürlüklü QR kodları buradan görebilir ve çıktı alabilirsiniz.
    </p>
</div>

<div class="table-card">
    <div class="table-header">
        <div class="table-title">Tanımlı Etiketleriniz (<?= count($tags) ?> Adet)</div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Etiket / Masa Adı</th>
                    <th>Yönlendirme Linki</th>
                    <th>Toplam Okutma</th>
                    <th>Son Etkileşim</th>
                    <th>Durum</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tags)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                            İşletmenize henüz bir NFC etiketi atanmamış. Yeni etiket tanımlaması için lütfen sistem yöneticisiyle iletişime geçin.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tags as $t): ?>
                        <tr>
                            <td>
                                <strong><?= e($t['label'] ?: 'NFC Kartı #' . $t['id']) ?></strong>
                            </td>
                            <td>
                                <a href="<?= e(BASE_URL) ?>/t/<?= e($t['tag_code']) ?>" target="_blank" style="font-family: monospace; font-size: 0.9rem; color: var(--primary);">
                                    /t/<?= e($t['tag_code']) ?>
                                </a>
                            </td>
                            <td>
                                <strong style="font-size: 1rem;"><?= number_format($t['read_count']) ?></strong>
                            </td>
                            <td style="font-size: 0.82rem; color: var(--text-muted);">
                                <?= $t['last_read_at'] ? date('d.m.Y H:i', strtotime($t['last_read_at'])) : 'Henüz okutulmadı' ?>
                            </td>
                            <td>
                                <?= $t['status'] === 'active' ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-danger">Pasif</span>' ?>
                            </td>
                            <td>
                                <div class="table-actions" style="justify-content: flex-end;">
                                    <button type="button" class="btn btn-outline btn-sm" onclick='editTagLabel(<?= $t['id'] ?>, "<?= e(addslashes($t['label'] ?? '')) ?>")' title="Masa Adını Değiştir">
                                        <?= get_svg_icon('edit', '', 14) ?>
                                        <span>Adı Değiştir</span>
                                    </button>

                                    <a href="<?= e(BASE_URL) ?>/public/qr.php?code=<?= e($t['tag_code']) ?>" target="_blank" class="btn btn-outline btn-sm" title="QR Kodu İndir & Yazdır">
                                        <?= get_svg_icon('qr', '', 14) ?>
                                        <span>QR Kod</span>
                                    </a>

                                    <a href="<?= e(BASE_URL) ?>/t/<?= e($t['tag_code']) ?>" target="_blank" class="btn btn-primary btn-sm" title="Canlı Önizleme">
                                        <?= get_svg_icon('external-link', '', 14) ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MASA ADI DUZENLEME MODAL -->
<div class="modal-overlay" id="modalTagLabel">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Etiket / Masa Adını Düzenle</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalTagLabel')">&times;</button>
        </div>
        <form action="<?= e(BASE_URL) ?>/business/tags.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_label">
            <input type="hidden" name="tag_id" id="editTagId" value="0">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Konum / Masa Adı</label>
                    <input type="text" name="label" id="editTagLabelInput" class="form-control" placeholder="Örn: Masa 3, Bahçe 1, Kasa Standı" required>
                    <div class="form-text">Bu isim sadece yönetim panelinizde hangi masanın ne kadar okutulduğunu takip etmeniz içindir.</div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalTagLabel')">İptal</button>
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
function editTagLabel(id, label) {
    document.getElementById('editTagId').value = id;
    document.getElementById('editTagLabelInput').value = label;
    openModal('modalTagLabel');
}
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
