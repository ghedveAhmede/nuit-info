-- =====================================================================
-- LogWatch sample data (generated, realistic, relative to NOW()).
-- Every account uses the password: LogWatch2026!
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE actions; TRUNCATE TABLE incident_logs; TRUNCATE TABLE incidents; TRUNCATE TABLE logs; TRUNCATE TABLE components; TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (id, name, email, password_hash, role, created_at) VALUES
(1, 'Camille Laurent', 'admin@logwatch.local', '$2y$10$WRX1M5STFzCfvJL2PqJqr.CfGW9coak9ehdp2ItU0U9bXzTmp/25q', 'admin', NOW() - INTERVAL 60 DAY),
(2, 'Yanis Benali', 'yanis@logwatch.local', '$2y$10$WRX1M5STFzCfvJL2PqJqr.CfGW9coak9ehdp2ItU0U9bXzTmp/25q', 'operator', NOW() - INTERVAL 60 DAY),
(3, 'Inès Moreau', 'ines@logwatch.local', '$2y$10$WRX1M5STFzCfvJL2PqJqr.CfGW9coak9ehdp2ItU0U9bXzTmp/25q', 'operator', NOW() - INTERVAL 60 DAY),
(4, 'Hugo Martin', 'hugo@logwatch.local', '$2y$10$WRX1M5STFzCfvJL2PqJqr.CfGW9coak9ehdp2ItU0U9bXzTmp/25q', 'developer', NOW() - INTERVAL 60 DAY);

INSERT INTO components (id, name, type, environment, status, host, description, owner_id, created_at) VALUES
(1, 'api-paiement', 'service', 'production', 'degraded', 'pay-api.prod.internal', 'API REST qui valide les paiements par carte et dialogue avec la passerelle bancaire.', 2, NOW() - INTERVAL 60 DAY),
(2, 'mysql-principal', 'database', 'production', 'operational', 'db01.prod.internal', 'Base MySQL principale : commandes, clients, factures.', 1, NOW() - INTERVAL 60 DAY),
(3, 'web-front-01', 'server', 'production', 'operational', 'web01.prod.internal', 'Serveur Nginx frontal, nœud 1 du cluster web.', 2, NOW() - INTERVAL 60 DAY),
(4, 'web-front-02', 'server', 'production', 'operational', 'web02.prod.internal', 'Serveur Nginx frontal, nœud 2 du cluster web.', 2, NOW() - INTERVAL 60 DAY),
(5, 'service-auth', 'service', 'production', 'operational', 'auth.prod.internal', 'Émission et vérification des jetons JWT pour le site et l''application mobile.', 4, NOW() - INTERVAL 60 DAY),
(6, 'worker-files', 'application', 'production', 'degraded', 'worker01.prod.internal', 'Traite les tâches asynchrones : e-mails de facture, exports, miniatures.', 4, NOW() - INTERVAL 60 DAY),
(7, 'nas-sauvegardes', 'storage', 'production', 'maintenance', 'nas01.backup.internal', 'Stockage des sauvegardes nocturnes (rétention 30 jours).', 3, NOW() - INTERVAL 60 DAY),
(8, 'pare-feu-dmz', 'network', 'production', 'operational', 'fw-dmz.net.internal', 'Pare-feu entre Internet et la DMZ.', 1, NOW() - INTERVAL 60 DAY),
(9, 'redis-cache', 'database', 'production', 'operational', 'redis01.prod.internal', 'Cache des sessions et des pages catalogue.', 1, NOW() - INTERVAL 60 DAY),
(10, 'relais-smtp', 'service', 'production', 'down', 'smtp-relay.prod.internal', 'Relais SMTP sortant pour tous les e-mails transactionnels.', 3, NOW() - INTERVAL 60 DAY),
(11, 'api-paiement-staging', 'service', 'staging', 'operational', 'pay-api.staging.internal', 'Environnement de recette de l''API paiement.', 4, NOW() - INTERVAL 60 DAY);

INSERT INTO logs (id, component_id, severity, status, message, error_code, details, probable_cause, fingerprint, occurred_at, created_by, created_at) VALUES
(1, 2, 'warning', 'resolved', 'Slow query detected (5 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', 'Index manquant sur orders(status, created_at).', '', NOW() - INTERVAL 19804 MINUTE, 3, NOW() - INTERVAL 19801 MINUTE),
(2, 8, 'warning', 'new', 'Dropped 2825 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, 'Scan de ports automatisé depuis un nœud Tor.', '', NOW() - INTERVAL 19197 MINUTE, 2, NOW() - INTERVAL 19194 MINUTE),
(3, 2, 'warning', 'resolved', 'Slow query detected (4 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 18061 MINUTE, 1, NOW() - INTERVAL 18058 MINUTE),
(4, 1, 'warning', 'new', 'Payment capture took 3193 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 17993 MINUTE, 1, NOW() - INTERVAL 17990 MINUTE),
(5, 2, 'info', 'resolved', 'Replication lag back to normal (2 s)', NULL, NULL, NULL, '', NOW() - INTERVAL 17990 MINUTE, 3, NOW() - INTERVAL 17987 MINUTE),
(6, 8, 'warning', 'acknowledged', 'Dropped 3105 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, NULL, '', NOW() - INTERVAL 16501 MINUTE, 3, NOW() - INTERVAL 16498 MINUTE),
(7, 1, 'warning', 'acknowledged', 'Payment capture took 4754 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 16378 MINUTE, 1, NOW() - INTERVAL 16375 MINUTE),
(8, 2, 'warning', 'resolved', 'Slow query detected (3 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 16330 MINUTE, 2, NOW() - INTERVAL 16327 MINUTE),
(9, 4, 'info', 'resolved', 'TLS certificate for shop.example.com renewed, expires in 90 days', NULL, NULL, NULL, '', NOW() - INTERVAL 14987 MINUTE, 3, NOW() - INTERVAL 14984 MINUTE),
(10, 1, 'warning', 'new', 'Payment capture took 4287 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 14744 MINUTE, 3, NOW() - INTERVAL 14741 MINUTE),
(11, 2, 'warning', 'resolved', 'Slow query detected (4 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 14608 MINUTE, 2, NOW() - INTERVAL 14605 MINUTE),
(12, 5, 'warning', 'new', '74 failed login attempts for account admin@shop.example.com in 10 minutes', 'AUTH_BRUTEFORCE', NULL, NULL, '', NOW() - INTERVAL 14420 MINUTE, 3, NOW() - INTERVAL 14417 MINUTE),
(13, 8, 'warning', 'new', 'Dropped 2766 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, 'Scan de ports automatisé depuis un nœud Tor.', '', NOW() - INTERVAL 13797 MINUTE, 1, NOW() - INTERVAL 13794 MINUTE),
(14, 2, 'info', 'resolved', 'Replication lag back to normal (0 s)', NULL, NULL, NULL, '', NOW() - INTERVAL 13575 MINUTE, 1, NOW() - INTERVAL 13572 MINUTE),
(15, 1, 'warning', 'new', 'Payment capture took 3654 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 13091 MINUTE, 3, NOW() - INTERVAL 13088 MINUTE),
(16, 2, 'warning', 'resolved', 'Slow query detected (3 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 12896 MINUTE, 3, NOW() - INTERVAL 12893 MINUTE),
(17, 11, 'debug', 'resolved', 'Sandbox gateway answered 201 in 120 ms', NULL, NULL, NULL, '', NOW() - INTERVAL 12014 MINUTE, 3, NOW() - INTERVAL 12011 MINUTE),
(18, 2, 'error', 'acknowledged', 'Deadlock found when trying to get lock; transaction 854639 rolled back', 'ER_LOCK_DEADLOCK', 'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction', NULL, '', NOW() - INTERVAL 12010 MINUTE, 3, NOW() - INTERVAL 12007 MINUTE),
(19, 1, 'warning', 'new', 'Payment capture took 4381 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 11496 MINUTE, 2, NOW() - INTERVAL 11493 MINUTE),
(20, 7, 'critical', 'resolved', 'Backup job nightly-full exited with code 2: disk quota exceeded', 'BACKUP_FAILED', 'rsync: write failed on "/volume1/backups/2026-11-26/db01.sql.gz": Disk quota exceeded (122)
rsync error: error in file IO (code 11)', 'Quota du volume /volume1 atteint : rétention non appliquée.', '', NOW() - INTERVAL 11410 MINUTE, 1, NOW() - INTERVAL 11407 MINUTE),
(21, 2, 'warning', 'resolved', 'Slow query detected (6 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 11179 MINUTE, 3, NOW() - INTERVAL 11176 MINUTE),
(22, 8, 'warning', 'new', 'Dropped 1826 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, NULL, '', NOW() - INTERVAL 11089 MINUTE, 2, NOW() - INTERVAL 11086 MINUTE),
(23, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.222.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 10218 MINUTE, 2, NOW() - INTERVAL 10215 MINUTE),
(24, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.71.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 10014 MINUTE, 3, NOW() - INTERVAL 10011 MINUTE),
(25, 7, 'critical', 'resolved', 'Backup job nightly-full exited with code 2: disk quota exceeded', 'BACKUP_FAILED', 'rsync: write failed on "/volume1/backups/2026-11-26/db01.sql.gz": Disk quota exceeded (122)
rsync error: error in file IO (code 11)', NULL, '', NOW() - INTERVAL 9988 MINUTE, 1, NOW() - INTERVAL 9985 MINUTE),
(26, 5, 'warning', 'new', '46 failed login attempts for account admin@shop.example.com in 10 minutes', 'AUTH_BRUTEFORCE', NULL, NULL, '', NOW() - INTERVAL 9987 MINUTE, 1, NOW() - INTERVAL 9984 MINUTE),
(27, 3, 'critical', 'resolved', '502 Bad Gateway rate at 14% over the last 5 minutes', 'HTTP_502_SPIKE', NULL, NULL, '', NOW() - INTERVAL 9887 MINUTE, 3, NOW() - INTERVAL 9884 MINUTE),
(28, 1, 'warning', 'new', 'Payment capture took 2329 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 9837 MINUTE, 2, NOW() - INTERVAL 9834 MINUTE),
(29, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.30.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 9818 MINUTE, 2, NOW() - INTERVAL 9815 MINUTE),
(30, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.27.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', NULL, '', NOW() - INTERVAL 9599 MINUTE, 3, NOW() - INTERVAL 9596 MINUTE),
(31, 2, 'warning', 'resolved', 'Slow query detected (9 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 9472 MINUTE, 2, NOW() - INTERVAL 9469 MINUTE),
(32, 3, 'critical', 'resolved', '502 Bad Gateway rate at 30% over the last 5 minutes', 'HTTP_502_SPIKE', NULL, NULL, '', NOW() - INTERVAL 9472 MINUTE, 2, NOW() - INTERVAL 9469 MINUTE),
(33, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.42.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 9401 MINUTE, 2, NOW() - INTERVAL 9398 MINUTE),
(34, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.150.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 9198 MINUTE, 2, NOW() - INTERVAL 9195 MINUTE),
(35, 2, 'info', 'resolved', 'Replication lag back to normal (2 s)', NULL, NULL, NULL, '', NOW() - INTERVAL 9162 MINUTE, 2, NOW() - INTERVAL 9159 MINUTE),
(36, 3, 'error', 'resolved', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.165.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', NULL, '', NOW() - INTERVAL 9001 MINUTE, 2, NOW() - INTERVAL 8998 MINUTE),
(37, 7, 'critical', 'resolved', 'Backup job nightly-full exited with code 2: disk quota exceeded', 'BACKUP_FAILED', 'rsync: write failed on "/volume1/backups/2026-11-26/db01.sql.gz": Disk quota exceeded (122)
rsync error: error in file IO (code 11)', NULL, '', NOW() - INTERVAL 8590 MINUTE, 3, NOW() - INTERVAL 8587 MINUTE),
(38, 8, 'warning', 'new', 'Dropped 4196 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, 'Scan de ports automatisé depuis un nœud Tor.', '', NOW() - INTERVAL 8346 MINUTE, 1, NOW() - INTERVAL 8343 MINUTE),
(39, 1, 'warning', 'new', 'Payment capture took 3392 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 8192 MINUTE, 2, NOW() - INTERVAL 8189 MINUTE),
(40, 11, 'debug', 'resolved', 'Sandbox gateway answered 201 in 120 ms', NULL, NULL, NULL, '', NOW() - INTERVAL 8017 MINUTE, 3, NOW() - INTERVAL 8014 MINUTE),
(41, 2, 'warning', 'resolved', 'Slow query detected (3 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 7733 MINUTE, 3, NOW() - INTERVAL 7730 MINUTE),
(42, 7, 'critical', 'resolved', 'Backup job nightly-full exited with code 2: disk quota exceeded', 'BACKUP_FAILED', 'rsync: write failed on "/volume1/backups/2026-11-26/db01.sql.gz": Disk quota exceeded (122)
rsync error: error in file IO (code 11)', NULL, '', NOW() - INTERVAL 7220 MINUTE, 1, NOW() - INTERVAL 7217 MINUTE),
(43, 7, 'info', 'resolved', 'Backup job nightly-full completed in 41 min', NULL, NULL, NULL, '', NOW() - INTERVAL 6623 MINUTE, 2, NOW() - INTERVAL 6620 MINUTE),
(44, 1, 'warning', 'new', 'Payment capture took 4423 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 6562 MINUTE, 3, NOW() - INTERVAL 6559 MINUTE),
(45, 2, 'error', 'new', 'Deadlock found when trying to get lock; transaction 624902 rolled back', 'ER_LOCK_DEADLOCK', 'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction', NULL, '', NOW() - INTERVAL 6288 MINUTE, 3, NOW() - INTERVAL 6285 MINUTE),
(46, 4, 'warning', 'new', 'Disk usage on /var/log at 85%', 'DISK_USAGE', 'Filesystem /dev/sda3 40G used, logrotate last run 3 days ago', 'Logrotate désactivé après la mise à jour du paquet nginx.', '', NOW() - INTERVAL 6004 MINUTE, 3, NOW() - INTERVAL 6001 MINUTE),
(47, 2, 'warning', 'resolved', 'Slow query detected (5 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', NULL, '', NOW() - INTERVAL 6001 MINUTE, 2, NOW() - INTERVAL 5998 MINUTE),
(48, 8, 'warning', 'acknowledged', 'Dropped 1038 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, NULL, '', NOW() - INTERVAL 5638 MINUTE, 2, NOW() - INTERVAL 5635 MINUTE),
(49, 5, 'warning', 'new', '45 failed login attempts for account admin@shop.example.com in 10 minutes', 'AUTH_BRUTEFORCE', NULL, NULL, '', NOW() - INTERVAL 5586 MINUTE, 2, NOW() - INTERVAL 5583 MINUTE),
(50, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', 'L''application mobile 4.2.0 utilise encore l''ancienne clé de signature.', '', NOW() - INTERVAL 5414 MINUTE, 2, NOW() - INTERVAL 5411 MINUTE),
(51, 1, 'warning', 'new', 'Payment capture took 4784 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 4943 MINUTE, 3, NOW() - INTERVAL 4940 MINUTE),
(52, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', NULL, '', NOW() - INTERVAL 4785 MINUTE, 2, NOW() - INTERVAL 4782 MINUTE),
(53, 2, 'info', 'resolved', 'Replication lag back to normal (0 s)', NULL, NULL, NULL, '', NOW() - INTERVAL 4745 MINUTE, 2, NOW() - INTERVAL 4742 MINUTE),
(54, 7, 'info', 'resolved', 'Backup job nightly-full completed in 44 min', NULL, NULL, NULL, '', NOW() - INTERVAL 4579 MINUTE, 1, NOW() - INTERVAL 4576 MINUTE),
(55, 4, 'warning', 'new', 'Disk usage on /var/log at 85%', 'DISK_USAGE', 'Filesystem /dev/sda3 40G used, logrotate last run 3 days ago', 'Logrotate désactivé après la mise à jour du paquet nginx.', '', NOW() - INTERVAL 4524 MINUTE, 3, NOW() - INTERVAL 4521 MINUTE),
(56, 9, 'warning', 'acknowledged', 'Memory usage at 93% of maxmemory (2 GB)', 'REDIS_MEMORY', 'used_memory_human:1.86G
evicted_keys:0
maxmemory_policy:noeviction', 'Les sessions expirées ne sont pas purgées (TTL absent).', '', NOW() - INTERVAL 4336 MINUTE, 2, NOW() - INTERVAL 4333 MINUTE),
(57, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', NULL, '', NOW() - INTERVAL 4205 MINUTE, 1, NOW() - INTERVAL 4202 MINUTE),
(58, 11, 'debug', 'resolved', 'Sandbox gateway answered 200 in 120 ms', NULL, NULL, NULL, '', NOW() - INTERVAL 4075 MINUTE, 2, NOW() - INTERVAL 4072 MINUTE),
(59, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', 'L''application mobile 4.2.0 utilise encore l''ancienne clé de signature.', '', NOW() - INTERVAL 3637 MINUTE, 2, NOW() - INTERVAL 3634 MINUTE),
(60, 11, 'error', 'new', 'Missing configuration key BANK_SANDBOX_SECRET', 'CONFIG_MISSING', NULL, 'Variable d''environnement oubliée lors du déploiement de recette.', '', NOW() - INTERVAL 3577 MINUTE, 3, NOW() - INTERVAL 3574 MINUTE),
(61, 11, 'error', 'new', 'Missing configuration key BANK_SANDBOX_SECRET', 'CONFIG_MISSING', NULL, NULL, '', NOW() - INTERVAL 3466 MINUTE, 2, NOW() - INTERVAL 3463 MINUTE),
(62, 1, 'warning', 'new', 'Payment capture took 4733 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 3340 MINUTE, 3, NOW() - INTERVAL 3337 MINUTE),
(63, 9, 'warning', 'acknowledged', 'Memory usage at 86% of maxmemory (2 GB)', 'REDIS_MEMORY', 'used_memory_human:1.86G
evicted_keys:0
maxmemory_policy:noeviction', 'Les sessions expirées ne sont pas purgées (TTL absent).', '', NOW() - INTERVAL 3250 MINUTE, 1, NOW() - INTERVAL 3247 MINUTE),
(64, 4, 'warning', 'new', 'Disk usage on /var/log at 90%', 'DISK_USAGE', 'Filesystem /dev/sda3 40G used, logrotate last run 3 days ago', 'Logrotate désactivé après la mise à jour du paquet nginx.', '', NOW() - INTERVAL 3109 MINUTE, 1, NOW() - INTERVAL 3106 MINUTE),
(65, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', 'L''application mobile 4.2.0 utilise encore l''ancienne clé de signature.', '', NOW() - INTERVAL 3029 MINUTE, 1, NOW() - INTERVAL 3026 MINUTE),
(66, 8, 'warning', 'new', 'Dropped 1754 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, NULL, '', NOW() - INTERVAL 2932 MINUTE, 3, NOW() - INTERVAL 2929 MINUTE),
(67, 7, 'info', 'resolved', 'Backup job nightly-full completed in 49 min', NULL, NULL, NULL, '', NOW() - INTERVAL 2582 MINUTE, 3, NOW() - INTERVAL 2579 MINUTE),
(68, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', 'L''application mobile 4.2.0 utilise encore l''ancienne clé de signature.', '', NOW() - INTERVAL 2408 MINUTE, 1, NOW() - INTERVAL 2405 MINUTE),
(69, 1, 'error', 'new', 'Timeout after 30704 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 30704 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 2380 MINUTE, 1, NOW() - INTERVAL 2377 MINUTE),
(70, 9, 'warning', 'acknowledged', 'Memory usage at 90% of maxmemory (2 GB)', 'REDIS_MEMORY', 'used_memory_human:1.86G
evicted_keys:0
maxmemory_policy:noeviction', 'Les sessions expirées ne sont pas purgées (TTL absent).', '', NOW() - INTERVAL 2201 MINUTE, 3, NOW() - INTERVAL 2198 MINUTE),
(71, 1, 'error', 'new', 'Timeout after 30088 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 30088 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 2108 MINUTE, 1, NOW() - INTERVAL 2105 MINUTE),
(72, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', 'L''application mobile 4.2.0 utilise encore l''ancienne clé de signature.', '', NOW() - INTERVAL 1812 MINUTE, 3, NOW() - INTERVAL 1809 MINUTE),
(73, 1, 'error', 'acknowledged', 'Timeout after 30775 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 30775 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 1809 MINUTE, 2, NOW() - INTERVAL 1806 MINUTE),
(74, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 48/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', 'Les connexions ne sont pas libérées quand la passerelle bancaire répond en retard.', '', NOW() - INTERVAL 1806 MINUTE, 3, NOW() - INTERVAL 1803 MINUTE),
(75, 1, 'warning', 'new', 'Payment capture took 3110 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 1679 MINUTE, 3, NOW() - INTERVAL 1676 MINUTE),
(76, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 48/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', 'Les connexions ne sont pas libérées quand la passerelle bancaire répond en retard.', '', NOW() - INTERVAL 1633 MINUTE, 3, NOW() - INTERVAL 1630 MINUTE),
(77, 4, 'warning', 'new', 'Disk usage on /var/log at 92%', 'DISK_USAGE', 'Filesystem /dev/sda3 40G used, logrotate last run 3 days ago', 'Logrotate désactivé après la mise à jour du paquet nginx.', '', NOW() - INTERVAL 1622 MINUTE, 2, NOW() - INTERVAL 1619 MINUTE),
(78, 3, 'error', 'new', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.148.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 1546 MINUTE, 3, NOW() - INTERVAL 1543 MINUTE),
(79, 1, 'error', 'acknowledged', 'Timeout after 31287 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 31287 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 1501 MINUTE, 1, NOW() - INTERVAL 1498 MINUTE),
(80, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 50/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', NULL, '', NOW() - INTERVAL 1454 MINUTE, 3, NOW() - INTERVAL 1451 MINUTE),
(81, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 50/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', NULL, '', NOW() - INTERVAL 1267 MINUTE, 2, NOW() - INTERVAL 1264 MINUTE),
(82, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', NULL, '', NOW() - INTERVAL 1252 MINUTE, 3, NOW() - INTERVAL 1249 MINUTE),
(83, 1, 'error', 'acknowledged', 'Timeout after 31182 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 31182 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 1232 MINUTE, 3, NOW() - INTERVAL 1229 MINUTE),
(84, 2, 'warning', 'new', 'Slow query detected (4 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', 'Index manquant sur orders(status, created_at).', '', NOW() - INTERVAL 1192 MINUTE, 2, NOW() - INTERVAL 1189 MINUTE),
(85, 5, 'warning', 'new', '20 failed login attempts for account admin@shop.example.com in 10 minutes', 'AUTH_BRUTEFORCE', NULL, NULL, '', NOW() - INTERVAL 1183 MINUTE, 3, NOW() - INTERVAL 1180 MINUTE),
(86, 9, 'warning', 'acknowledged', 'Memory usage at 88% of maxmemory (2 GB)', 'REDIS_MEMORY', 'used_memory_human:1.86G
evicted_keys:0
maxmemory_policy:noeviction', NULL, '', NOW() - INTERVAL 1139 MINUTE, 2, NOW() - INTERVAL 1136 MINUTE),
(87, 3, 'error', 'new', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.186.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', 'L''API paiement ne répond plus dans le délai de 60 s.', '', NOW() - INTERVAL 1072 MINUTE, 3, NOW() - INTERVAL 1069 MINUTE),
(88, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 48/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', 'Les connexions ne sont pas libérées quand la passerelle bancaire répond en retard.', '', NOW() - INTERVAL 1064 MINUTE, 3, NOW() - INTERVAL 1061 MINUTE),
(89, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 50/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', 'Les connexions ne sont pas libérées quand la passerelle bancaire répond en retard.', '', NOW() - INTERVAL 913 MINUTE, 3, NOW() - INTERVAL 910 MINUTE),
(90, 1, 'error', 'acknowledged', 'Timeout after 31354 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 31354 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 898 MINUTE, 1, NOW() - INTERVAL 895 MINUTE),
(91, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 50/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', NULL, '', NOW() - INTERVAL 737 MINUTE, 2, NOW() - INTERVAL 734 MINUTE),
(92, 10, 'error', 'acknowledged', '451 4.7.1 Temporary failure, 536 messages deferred', 'SMTP_DEFERRED', NULL, NULL, '', NOW() - INTERVAL 712 MINUTE, 2, NOW() - INTERVAL 709 MINUTE),
(93, 10, 'error', 'acknowledged', '451 4.7.1 Temporary failure, 278 messages deferred', 'SMTP_DEFERRED', NULL, NULL, '', NOW() - INTERVAL 670 MINUTE, 2, NOW() - INTERVAL 667 MINUTE),
(94, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', 'L''application mobile 4.2.0 utilise encore l''ancienne clé de signature.', '', NOW() - INTERVAL 654 MINUTE, 2, NOW() - INTERVAL 651 MINUTE),
(95, 7, 'info', 'new', 'Backup job nightly-full completed in 49 min', NULL, NULL, NULL, '', NOW() - INTERVAL 618 MINUTE, 3, NOW() - INTERVAL 615 MINUTE),
(96, 1, 'error', 'acknowledged', 'Timeout after 30163 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 30163 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 612 MINUTE, 2, NOW() - INTERVAL 609 MINUTE),
(97, 2, 'error', 'new', 'Deadlock found when trying to get lock; transaction 211579 rolled back', 'ER_LOCK_DEADLOCK', 'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock; try restarting transaction', NULL, '', NOW() - INTERVAL 600 MINUTE, 2, NOW() - INTERVAL 597 MINUTE),
(98, 10, 'critical', 'acknowledged', 'SMTP relay unreachable: connection refused on port 25', 'SMTP_DOWN', 'postfix/smtp[2231]: connect to smtp-relay.prod.internal[10.0.4.20]:25: Connection refused
systemctl status postfix: failed (Result: exit-code)', NULL, '', NOW() - INTERVAL 566 MINUTE, 2, NOW() - INTERVAL 563 MINUTE),
(99, 10, 'error', 'acknowledged', '451 4.7.1 Temporary failure, 286 messages deferred', 'SMTP_DEFERRED', NULL, NULL, '', NOW() - INTERVAL 563 MINUTE, 3, NOW() - INTERVAL 560 MINUTE),
(100, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 49/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', NULL, '', NOW() - INTERVAL 550 MINUTE, 3, NOW() - INTERVAL 547 MINUTE),
(101, 3, 'error', 'new', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.181.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', NULL, '', NOW() - INTERVAL 550 MINUTE, 3, NOW() - INTERVAL 547 MINUTE),
(102, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #47454 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', 'Le relais SMTP est indisponible.', '', NOW() - INTERVAL 528 MINUTE, 1, NOW() - INTERVAL 525 MINUTE),
(103, 6, 'warning', 'new', 'Queue invoices has 1686 pending jobs (threshold 500)', 'QUEUE_BACKLOG', NULL, NULL, '', NOW() - INTERVAL 501 MINUTE, 3, NOW() - INTERVAL 498 MINUTE),
(104, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #49105 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', NULL, '', NOW() - INTERVAL 462 MINUTE, 3, NOW() - INTERVAL 459 MINUTE),
(105, 10, 'critical', 'acknowledged', 'SMTP relay unreachable: connection refused on port 25', 'SMTP_DOWN', 'postfix/smtp[2231]: connect to smtp-relay.prod.internal[10.0.4.20]:25: Connection refused
systemctl status postfix: failed (Result: exit-code)', NULL, '', NOW() - INTERVAL 439 MINUTE, 2, NOW() - INTERVAL 436 MINUTE),
(106, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #43111 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', 'Le relais SMTP est indisponible.', '', NOW() - INTERVAL 405 MINUTE, 2, NOW() - INTERVAL 402 MINUTE),
(107, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #49489 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', NULL, '', NOW() - INTERVAL 362 MINUTE, 3, NOW() - INTERVAL 359 MINUTE),
(108, 10, 'critical', 'acknowledged', 'SMTP relay unreachable: connection refused on port 25', 'SMTP_DOWN', 'postfix/smtp[2231]: connect to smtp-relay.prod.internal[10.0.4.20]:25: Connection refused
systemctl status postfix: failed (Result: exit-code)', NULL, '', NOW() - INTERVAL 361 MINUTE, 3, NOW() - INTERVAL 358 MINUTE),
(109, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 48/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', NULL, '', NOW() - INTERVAL 350 MINUTE, 1, NOW() - INTERVAL 347 MINUTE),
(110, 1, 'error', 'acknowledged', 'Timeout after 30778 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 30778 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 343 MINUTE, 2, NOW() - INTERVAL 340 MINUTE),
(111, 6, 'warning', 'new', 'Queue invoices has 1737 pending jobs (threshold 500)', 'QUEUE_BACKLOG', NULL, NULL, '', NOW() - INTERVAL 311 MINUTE, 1, NOW() - INTERVAL 308 MINUTE),
(112, 2, 'info', 'new', 'Replication lag back to normal (0 s)', NULL, NULL, NULL, '', NOW() - INTERVAL 299 MINUTE, 3, NOW() - INTERVAL 296 MINUTE),
(113, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #45138 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', 'Le relais SMTP est indisponible.', '', NOW() - INTERVAL 251 MINUTE, 3, NOW() - INTERVAL 248 MINUTE),
(114, 8, 'warning', 'new', 'Dropped 1433 packets from 185.220.101.4 (rate limit rule 14)', 'FW_RATE_LIMIT', NULL, NULL, '', NOW() - INTERVAL 250 MINUTE, 2, NOW() - INTERVAL 247 MINUTE),
(115, 10, 'critical', 'acknowledged', 'SMTP relay unreachable: connection refused on port 25', 'SMTP_DOWN', 'postfix/smtp[2231]: connect to smtp-relay.prod.internal[10.0.4.20]:25: Connection refused
systemctl status postfix: failed (Result: exit-code)', NULL, '', NOW() - INTERVAL 211 MINUTE, 3, NOW() - INTERVAL 208 MINUTE),
(116, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #48238 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', NULL, '', NOW() - INTERVAL 210 MINUTE, 3, NOW() - INTERVAL 207 MINUTE),
(117, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 48/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', 'Les connexions ne sont pas libérées quand la passerelle bancaire répond en retard.', '', NOW() - INTERVAL 188 MINUTE, 3, NOW() - INTERVAL 185 MINUTE),
(118, 4, 'warning', 'new', 'Disk usage on /var/log at 94%', 'DISK_USAGE', 'Filesystem /dev/sda3 40G used, logrotate last run 3 days ago', NULL, '', NOW() - INTERVAL 162 MINUTE, 3, NOW() - INTERVAL 159 MINUTE),
(119, 6, 'warning', 'new', 'Queue invoices has 1715 pending jobs (threshold 500)', 'QUEUE_BACKLOG', NULL, NULL, '', NOW() - INTERVAL 147 MINUTE, 1, NOW() - INTERVAL 144 MINUTE),
(120, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #40931 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', NULL, '', NOW() - INTERVAL 140 MINUTE, 1, NOW() - INTERVAL 137 MINUTE),
(121, 10, 'critical', 'acknowledged', 'SMTP relay unreachable: connection refused on port 25', 'SMTP_DOWN', 'postfix/smtp[2231]: connect to smtp-relay.prod.internal[10.0.4.20]:25: Connection refused
systemctl status postfix: failed (Result: exit-code)', NULL, '', NOW() - INTERVAL 135 MINUTE, 1, NOW() - INTERVAL 132 MINUTE),
(122, 11, 'debug', 'new', 'Sandbox gateway answered 200 in 120 ms', NULL, NULL, NULL, '', NOW() - INTERVAL 133 MINUTE, 2, NOW() - INTERVAL 130 MINUTE),
(123, 2, 'warning', 'new', 'Slow query detected (4 s) on table orders', 'SLOW_QUERY', 'SELECT o.*, c.email FROM orders o JOIN customers c ON c.id = o.customer_id
WHERE o.created_at >= ''2026-11-01'' AND o.status = ''pending''
ORDER BY o.created_at DESC;
Rows examined: 1 842 311', 'Index manquant sur orders(status, created_at).', '', NOW() - INTERVAL 116 MINUTE, 3, NOW() - INTERVAL 113 MINUTE),
(124, 9, 'warning', 'acknowledged', 'Memory usage at 93% of maxmemory (2 GB)', 'REDIS_MEMORY', 'used_memory_human:1.86G
evicted_keys:0
maxmemory_policy:noeviction', NULL, '', NOW() - INTERVAL 78 MINUTE, 2, NOW() - INTERVAL 75 MINUTE),
(125, 5, 'error', 'acknowledged', 'Invalid JWT signature for client mobile-app (kid=2026-10-key)', 'AUTH_INVALID_SIGNATURE', 'Token header: {"alg":"RS256","kid":"2026-10-key"}
Known keys: 2026-11-key, 2026-12-key
User-Agent: ShopApp/4.2.0 (Android 14)', NULL, '', NOW() - INTERVAL 65 MINUTE, 3, NOW() - INTERVAL 62 MINUTE),
(126, 1, 'warning', 'new', 'Payment capture took 4494 ms (threshold 2000 ms)', 'SLOW_RESPONSE', NULL, NULL, '', NOW() - INTERVAL 61 MINUTE, 3, NOW() - INTERVAL 58 MINUTE),
(127, 3, 'error', 'new', 'upstream timed out (110: Connection timed out) while reading response header from upstream', 'NGINX_504', 'client: 81.64.142.12, server: shop.example.com, request: "POST /checkout HTTP/2.0", upstream: "http://10.0.2.15:8080/checkout"', NULL, '', NOW() - INTERVAL 57 MINUTE, 3, NOW() - INTERVAL 54 MINUTE),
(128, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #43044 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', 'Le relais SMTP est indisponible.', '', NOW() - INTERVAL 52 MINUTE, 2, NOW() - INTERVAL 49 MINUTE),
(129, 1, 'error', 'acknowledged', 'Timeout after 30747 ms calling bank-gateway /v2/authorize', 'GW_TIMEOUT', 'cURL error 28: Operation timed out after 30747 milliseconds with 0 bytes received
upstream: https://gateway.bank.example/v2/authorize
retry: 2/3', NULL, '', NOW() - INTERVAL 36 MINUTE, 3, NOW() - INTERVAL 33 MINUTE),
(130, 1, 'critical', 'acknowledged', 'Connection pool exhausted: 48/50 connections in use, request rejected', 'DB_POOL_EXHAUSTED', 'PDOException: SQLSTATE[HY000] [1040] Too many connections
  at PaymentRepository->save() src/Repository/PaymentRepository.php:88
  at PaymentController->capture() src/Controller/PaymentController.php:142
  at Kernel->handle() src/Kernel.php:57', 'Les connexions ne sont pas libérées quand la passerelle bancaire répond en retard.', '', NOW() - INTERVAL 30 MINUTE, 3, NOW() - INTERVAL 27 MINUTE),
(131, 6, 'error', 'acknowledged', 'Job SendInvoiceEmail #43853 failed after 3 attempts', 'JOB_FAILED', 'Swift_TransportException: Connection could not be established with host smtp-relay.prod.internal :stream_socket_client(): unable to connect to tcp://smtp-relay.prod.internal:25 (Connection refused)', NULL, '', NOW() - INTERVAL 3 MINUTE, 3, NOW() - INTERVAL 0 MINUTE),
(132, 6, 'warning', 'new', 'Queue invoices has 1054 pending jobs (threshold 500)', 'QUEUE_BACKLOG', NULL, NULL, '', NOW() - INTERVAL 3 MINUTE, 2, NOW() - INTERVAL 0 MINUTE),
(133, 10, 'critical', 'acknowledged', 'SMTP relay unreachable: connection refused on port 25', 'SMTP_DOWN', 'postfix/smtp[2231]: connect to smtp-relay.prod.internal[10.0.4.20]:25: Connection refused
systemctl status postfix: failed (Result: exit-code)', NULL, '', NOW() - INTERVAL 3 MINUTE, 3, NOW() - INTERVAL 0 MINUTE);

-- Same formula as App\Services\LogFingerprint::make()
UPDATE logs SET fingerprint = SHA1(CONCAT(component_id, '|', LOWER(REGEXP_REPLACE(TRIM(message), '[0-9]+', '#'))));

INSERT INTO incidents (id, title, description, severity, status, component_id, assigned_to, reported_by, root_cause, opened_at, resolved_at) VALUES
(1, 'Saturation du pool de connexions de l''API paiement', 'Les paiements par carte échouent par intermittence depuis hier soir. Le pool de 50 connexions MySQL est plein lors des pics.', 'critical', 'investigating', 1, 2, 1, NULL, NOW() - INTERVAL 1740 MINUTE, NULL),
(2, 'Relais SMTP hors service : factures non envoyées', 'Postfix est arrêté sur smtp-relay. Les tâches SendInvoiceEmail échouent en cascade.', 'high', 'open', 10, 3, 3, NULL, NOW() - INTERVAL 540 MINUTE, NULL),
(3, 'Sauvegarde nocturne en échec (quota disque)', 'La sauvegarde complète échoue depuis trois nuits.', 'high', 'resolved', 7, 3, 2, 'Le script de rétention ne supprimait plus les sauvegardes de plus de 30 jours après le changement de chemin du volume. Le quota de /volume1 était atteint.', NOW() - INTERVAL 11160 MINUTE, NOW() - INTERVAL 7080 MINUTE),
(4, 'Requêtes lentes sur la table orders', 'Le back-office met plus de 8 s à afficher les commandes en attente.', 'medium', 'resolved', 2, 4, 2, 'Absence d''index composite sur orders(status, created_at). Index ajouté en production le soir même.', NOW() - INTERVAL 19200 MINUTE, NOW() - INTERVAL 5880 MINUTE),
(5, 'Pic d''erreurs 502 sur le cluster web', 'Les clients voient des erreurs 502 au moment de valider leur panier.', 'high', 'closed', 3, 2, 2, 'Redémarrage en boucle de l''API paiement après un déploiement raté. Retour à la version précédente.', NOW() - INTERVAL 10080 MINUTE, NOW() - INTERVAL 9000 MINUTE),
(6, 'Signature JWT refusée pour l''application mobile', 'Les utilisateurs Android 4.2.0 sont déconnectés à chaque ouverture de l''application.', 'medium', 'investigating', 5, 4, 3, NULL, NOW() - INTERVAL 5280 MINUTE, NULL),
(7, 'Mémoire Redis proche de la limite', 'La mémoire utilisée dépasse 90 % régulièrement.', 'low', 'open', 9, NULL, 2, NULL, NOW() - INTERVAL 4200 MINUTE, NULL);

INSERT INTO incident_logs (incident_id, log_id, linked_by, linked_at) VALUES
(1, 73, 2, NOW() - INTERVAL 1799 MINUTE),
(1, 74, 2, NOW() - INTERVAL 1796 MINUTE),
(1, 76, 2, NOW() - INTERVAL 1623 MINUTE),
(1, 79, 2, NOW() - INTERVAL 1491 MINUTE),
(1, 80, 2, NOW() - INTERVAL 1444 MINUTE),
(1, 81, 2, NOW() - INTERVAL 1257 MINUTE),
(1, 83, 2, NOW() - INTERVAL 1222 MINUTE),
(1, 88, 2, NOW() - INTERVAL 1054 MINUTE),
(1, 89, 2, NOW() - INTERVAL 903 MINUTE),
(1, 90, 2, NOW() - INTERVAL 888 MINUTE),
(1, 91, 2, NOW() - INTERVAL 727 MINUTE),
(1, 96, 2, NOW() - INTERVAL 602 MINUTE),
(1, 100, 2, NOW() - INTERVAL 540 MINUTE),
(1, 109, 2, NOW() - INTERVAL 340 MINUTE),
(1, 110, 2, NOW() - INTERVAL 333 MINUTE),
(1, 117, 2, NOW() - INTERVAL 178 MINUTE),
(1, 129, 2, NOW() - INTERVAL 26 MINUTE),
(1, 130, 2, NOW() - INTERVAL 20 MINUTE),
(2, 92, 2, NOW() - INTERVAL 702 MINUTE),
(2, 93, 2, NOW() - INTERVAL 660 MINUTE),
(2, 98, 2, NOW() - INTERVAL 556 MINUTE),
(2, 99, 2, NOW() - INTERVAL 553 MINUTE),
(2, 102, 2, NOW() - INTERVAL 518 MINUTE),
(2, 104, 2, NOW() - INTERVAL 452 MINUTE),
(2, 105, 2, NOW() - INTERVAL 429 MINUTE),
(2, 106, 2, NOW() - INTERVAL 395 MINUTE),
(2, 107, 2, NOW() - INTERVAL 352 MINUTE),
(2, 108, 2, NOW() - INTERVAL 351 MINUTE),
(2, 113, 2, NOW() - INTERVAL 241 MINUTE),
(2, 115, 2, NOW() - INTERVAL 201 MINUTE),
(2, 116, 2, NOW() - INTERVAL 200 MINUTE),
(2, 120, 2, NOW() - INTERVAL 130 MINUTE),
(2, 121, 2, NOW() - INTERVAL 125 MINUTE),
(2, 128, 2, NOW() - INTERVAL 42 MINUTE),
(2, 131, 2, NOW() - INTERVAL 0 MINUTE),
(2, 133, 2, NOW() - INTERVAL 0 MINUTE),
(3, 20, 2, NOW() - INTERVAL 11400 MINUTE),
(3, 25, 2, NOW() - INTERVAL 9978 MINUTE),
(3, 37, 2, NOW() - INTERVAL 8580 MINUTE),
(3, 42, 2, NOW() - INTERVAL 7210 MINUTE),
(4, 1, 2, NOW() - INTERVAL 19794 MINUTE),
(4, 3, 2, NOW() - INTERVAL 18051 MINUTE),
(4, 8, 2, NOW() - INTERVAL 16320 MINUTE),
(4, 11, 2, NOW() - INTERVAL 14598 MINUTE),
(4, 16, 2, NOW() - INTERVAL 12886 MINUTE),
(4, 21, 2, NOW() - INTERVAL 11169 MINUTE),
(4, 31, 2, NOW() - INTERVAL 9462 MINUTE),
(4, 41, 2, NOW() - INTERVAL 7723 MINUTE),
(4, 47, 2, NOW() - INTERVAL 5991 MINUTE),
(5, 23, 2, NOW() - INTERVAL 10208 MINUTE),
(5, 24, 2, NOW() - INTERVAL 10004 MINUTE),
(5, 27, 2, NOW() - INTERVAL 9877 MINUTE),
(5, 29, 2, NOW() - INTERVAL 9808 MINUTE),
(5, 30, 2, NOW() - INTERVAL 9589 MINUTE),
(5, 32, 2, NOW() - INTERVAL 9462 MINUTE),
(5, 33, 2, NOW() - INTERVAL 9391 MINUTE),
(5, 34, 2, NOW() - INTERVAL 9188 MINUTE),
(5, 36, 2, NOW() - INTERVAL 8991 MINUTE),
(6, 50, 2, NOW() - INTERVAL 5404 MINUTE),
(6, 52, 2, NOW() - INTERVAL 4775 MINUTE),
(6, 57, 2, NOW() - INTERVAL 4195 MINUTE),
(6, 59, 2, NOW() - INTERVAL 3627 MINUTE),
(6, 65, 2, NOW() - INTERVAL 3019 MINUTE),
(6, 68, 2, NOW() - INTERVAL 2398 MINUTE),
(6, 72, 2, NOW() - INTERVAL 1802 MINUTE),
(6, 82, 2, NOW() - INTERVAL 1242 MINUTE),
(6, 94, 2, NOW() - INTERVAL 644 MINUTE),
(6, 125, 2, NOW() - INTERVAL 55 MINUTE),
(7, 56, 2, NOW() - INTERVAL 4326 MINUTE),
(7, 63, 2, NOW() - INTERVAL 3240 MINUTE),
(7, 70, 2, NOW() - INTERVAL 2191 MINUTE),
(7, 86, 2, NOW() - INTERVAL 1129 MINUTE),
(7, 124, 2, NOW() - INTERVAL 68 MINUTE);

INSERT INTO actions (incident_id, user_id, type, description, created_at) VALUES
(1, 2, 'investigation', 'Graphes MySQL consultés : 50/50 connexions à chaque pic de 21 h. Les threads sont bloqués en attente de la passerelle bancaire.', NOW() - INTERVAL 1620 MINUTE),
(1, 4, 'note', 'Côté code, la connexion PDO est ouverte avant l''appel HTTP à la banque et gardée pendant tout le timeout (30 s). On peut la libérer avant l''appel.', NOW() - INTERVAL 1200 MINUTE),
(1, 2, 'fix', 'Contournement : timeout passerelle réduit à 10 s et max_connections passé à 80 en attendant le correctif.', NOW() - INTERVAL 360 MINUTE),
(1, 1, 'status_change', 'Statut changé : Ouvert → En cours d''analyse', NOW() - INTERVAL 1620 MINUTE),
(2, 3, 'investigation', 'postfix arrêté après la mise à jour automatique d''OpenSSL ; le service ne redémarre pas (certificat introuvable).', NOW() - INTERVAL 420 MINUTE),
(2, 3, 'note', '1 800 tâches en attente dans la file invoices. Elles repartiront dès que le relais sera rétabli.', NOW() - INTERVAL 120 MINUTE),
(3, 2, 'investigation', 'Le volume /volume1 est plein à 100 %. Les sauvegardes de plus de 30 jours n''ont pas été supprimées.', NOW() - INTERVAL 11040 MINUTE),
(3, 3, 'fix', 'Chemin corrigé dans le script de rétention, purge manuelle de 1,2 To. Sauvegarde relancée avec succès.', NOW() - INTERVAL 7200 MINUTE),
(3, 3, 'status_change', 'Statut changé : En cours d''analyse → Résolu', NOW() - INTERVAL 7080 MINUTE),
(4, 4, 'investigation', 'EXPLAIN montre un full scan de 1,8 M lignes sur orders.', NOW() - INTERVAL 18000 MINUTE),
(4, 4, 'fix', 'CREATE INDEX idx_orders_status_created ON orders(status, created_at) appliqué en production.', NOW() - INTERVAL 6000 MINUTE),
(4, 2, 'status_change', 'Statut changé : En cours d''analyse → Résolu', NOW() - INTERVAL 5880 MINUTE),
(5, 2, 'investigation', 'Les 502 coïncident avec le déploiement 3.8.0 de l''API paiement.', NOW() - INTERVAL 9960 MINUTE),
(5, 2, 'fix', 'Retour à la version 3.7.4. Taux de 502 revenu à 0 %.', NOW() - INTERVAL 9060 MINUTE),
(5, 1, 'status_change', 'Statut changé : Résolu → Clos', NOW() - INTERVAL 8400 MINUTE),
(6, 4, 'investigation', 'Les jetons rejetés portent kid=2026-10-key, clé retirée le 1er décembre. Il faut republier la clé publique ou forcer la mise à jour de l''app.', NOW() - INTERVAL 4800 MINUTE),
(6, 1, 'assignment', 'Incident assigné à Hugo Martin', NOW() - INTERVAL 5220 MINUTE);

-- Last activity of an incident = its latest timeline entry (or its opening).
UPDATE incidents i SET updated_at = COALESCE((SELECT MAX(a.created_at) FROM actions a WHERE a.incident_id = i.id), i.opened_at);

ALTER TABLE users AUTO_INCREMENT = 5;
ALTER TABLE components AUTO_INCREMENT = 12;
ALTER TABLE logs AUTO_INCREMENT = 134;
ALTER TABLE incidents AUTO_INCREMENT = 8;
