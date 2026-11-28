<?php
/**
 * Guvenli Cikis Islemi
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

$userId = current_user()['id'] ?? null;
if ($userId) {
    log_audit($userId, 'user_logged_out', 'users', $userId, 'Kullanıcı çıkış yaptı');
}

logout_user();
flash('login_error', 'Başarıyla çıkış yaptınız.', 'success');
redirect('/auth/login.php');
