<?php
/**
 * Admin - Kullanici Yonetimi (Roller: Super Admin, Admin, Business)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Kullanıcılar';

// Kullanici Ekleme veya Guncelleme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/users.php');
    }

    if ($_POST['action'] === 'save_user') {
        $userId   = (int)($_POST['user_id'] ?? 0);
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = $_POST['role'] ?? 'business';
        $bizId    = ($role === 'business' && !empty($_POST['business_id'])) ? (int)$_POST['business_id'] : null;
        $status   = $_POST['status'] ?? 'active';
        $password = $_POST['password'] ?? '';

        if (empty($fullName) || empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('default', 'Lütfen geçerli bir ad soyad ve e-posta adresi girin.', 'danger');
            redirect('/admin/users.php');
        }

        // E-Posta benzersizlik kontrolu
        $emailSql = "SELECT id FROM users WHERE email = ?" . ($userId > 0 ? " AND id != ?" : "");
        $emailParams = ($userId > 0) ? [$email, $userId] : [$email];
        $chk = $db->prepare($emailSql);
        $chk->execute($emailParams);
        if ($chk->fetch()) {
            flash('default', 'Bu e-posta adresi başka bir kullanıcı tarafından kullanılıyor.', 'danger');
            redirect('/admin/users.php');
        }

        if ($userId > 0) {
            // Guncelleme
            if (!empty($password)) {
                $pwdHash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("
                    UPDATE users SET full_name = ?, email = ?, role = ?, business_id = ?, status = ?, password_hash = ?
                    WHERE id = ?
                ");
                $stmt->execute([$fullName, $email, $role, $bizId, $status, $pwdHash, $userId]);
            } else {
                $stmt = $db->prepare("
                    UPDATE users SET full_name = ?, email = ?, role = ?, business_id = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$fullName, $email, $role, $bizId, $status, $userId]);
            }
            log_audit(current_user()['id'], 'user_updated', 'users', $userId, "Kullanıcı güncellendi: {$email}");
            flash('default', 'Kullanıcı bilgileri güncellendi.', 'success');
        } else {
            $generatedPass = '';
            if (empty($password)) {
                $password = bin2hex(random_bytes(4)); // Rastgele 8 karakterli gecici sifre
                $generatedPass = $password;
            }
            $pwdHash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("
                INSERT INTO users (full_name, email, password_hash, role, business_id, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$fullName, $email, $pwdHash, $role, $bizId, $status]);
            $newId = (int)$db->lastInsertId();
            log_audit(current_user()['id'], 'user_created', 'users', $newId, "Yeni kullanıcı oluşturuldu: {$email} ({$role})");
            
            $msg = 'Yeni kullanıcı başarıyla oluşturuldu.';
            if (!empty($generatedPass)) {
                $msg .= " Oluşturulan geçici şifre: <strong>{$generatedPass}</strong> (Lütfen kaydedin).";
            }
            flash('default', $msg, 'success');
        }

        redirect('/admin/users.php');
    }
}

$users = $db->query("
    SELECT u.*, b.name as business_name
    FROM users u
    LEFT JOIN businesses b ON u.business_id = b.id
    ORDER BY u.id DESC
")->fetchAll();

$allBusinesses = $db->query("SELECT id, name FROM businesses ORDER BY name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div class="table-title">Sistem Kullanıcıları (<?= count($users) ?>)</div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openNewUserModal()">
            + Yeni Kullanıcı Ekle
        </button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kullanıcı</th>
                    <th>E-Posta</th>
                    <th>Rol</th>
                    <th>Bağlı İşletme</th>
                    <th>Durum</th>
                    <th>Kayıt Tarihi</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <strong><?= e($u['full_name']) ?></strong>
                        </td>
                        <td><?= e($u['email']) ?></td>
                        <td>
                            <?php if ($u['role'] === 'super_admin'): ?>
                                <span class="badge badge-primary">Süper Yönetici</span>
                            <?php elseif ($u['role'] === 'admin'): ?>
                                <span class="badge badge-warning">Yönetici</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">İşletme Sahibi</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= e($u['business_name'] ?? '-') ?>
                        </td>
                        <td>
                            <?= $u['status'] === 'active' ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-danger">Pasif</span>' ?>
                        </td>
                        <td style="font-size: 0.82rem; color: var(--text-muted);">
                            <?= date('d.m.Y', strtotime($u['created_at'])) ?>
                        </td>
                        <td>
                            <div class="table-actions" style="justify-content: flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" onclick='editUser(<?= json_encode($u) ?>)'>
                                    <?= get_svg_icon('edit', '', 14) ?>
                                    <span>Düzenle</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- KULLANICI MODAL -->
<div class="modal-overlay" id="modalUser">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalUserTitle">Kullanıcı Ekle / Düzenle</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalUser')">&times;</button>
        </div>
        <form action="<?= e(BASE_URL) ?>/admin/users.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_user">
            <input type="hidden" name="user_id" id="userId" value="0">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Ad Soyad <span class="req">*</span></label>
                    <input type="text" name="full_name" id="userName" class="form-control" required placeholder="Ad Soyad">
                </div>

                <div class="form-group">
                    <label class="form-label">E-Posta Adresi <span class="req">*</span></label>
                    <input type="email" name="email" id="userEmail" class="form-control" required placeholder="ornek@alanadi.com">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kullanıcı Rolü</label>
                        <select name="role" id="userRole" class="form-control" onchange="toggleBizField()">
                            <option value="business">İşletme Sahibi</option>
                            <option value="admin">Yönetici (Admin)</option>
                            <option value="super_admin">Süper Yönetici</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Hesap Durumu</label>
                        <select name="status" id="userStatus" class="form-control">
                            <option value="active">Aktif</option>
                            <option value="inactive">Pasif</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" id="bizSelectGroup">
                    <label class="form-label">Bağlı Olduğu İşletme</label>
                    <select name="business_id" id="userBusinessId" class="form-control">
                        <option value="">-- İşletme Seçin --</option>
                        <?php foreach ($allBusinesses as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">İşletme sahibi yalnızca bu işletmenin paneline erişebilir.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Şifre <span id="pwdNotice" class="req">*</span></label>
                    <input type="password" name="password" id="userPwd" class="form-control" placeholder="••••••••">
                    <div class="form-text" id="pwdHelp">Düzenlerken şifreyi değiştirmek istemiyorsanız boş bırakın.</div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalUser')">İptal</button>
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleBizField() {
    const role = document.getElementById('userRole').value;
    const bizGroup = document.getElementById('bizSelectGroup');
    if (role === 'business') {
        bizGroup.style.display = 'block';
    } else {
        bizGroup.style.display = 'none';
    }
}

function openNewUserModal() {
    document.getElementById('modalUserTitle').textContent = 'Yeni Kullanıcı Oluştur';
    document.getElementById('userId').value = '0';
    document.getElementById('userName').value = '';
    document.getElementById('userEmail').value = '';
    document.getElementById('userRole').value = 'business';
    document.getElementById('userStatus').value = 'active';
    document.getElementById('userBusinessId').value = '';
    document.getElementById('userPwd').value = '';
    document.getElementById('pwdNotice').style.display = 'inline';
    toggleBizField();
    openModal('modalUser');
}

function editUser(u) {
    document.getElementById('modalUserTitle').textContent = 'Kullanıcıyı Düzenle';
    document.getElementById('userId').value = u.id;
    document.getElementById('userName').value = u.full_name;
    document.getElementById('userEmail').value = u.email;
    document.getElementById('userRole').value = u.role;
    document.getElementById('userStatus').value = u.status;
    document.getElementById('userBusinessId').value = u.business_id || '';
    document.getElementById('userPwd').value = '';
    document.getElementById('pwdNotice').style.display = 'none';
    toggleBizField();
    openModal('modalUser');
}
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
