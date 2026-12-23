<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

send_no_cache_headers();
logout_user_session();

header('Location: ../login.php?logged_out=1', true, 302);
exit;
