<?php
/**
 * MGO网站空间管理面板 MGO-WSCP V2.9.0
 * 英文全名: MGO Web Space Control Panel
 * 英文缩写: MGO-WSCP
 * 中文全名: MGO网站空间管理面板 / 忙狗网站空间管理面板
 * BSD 3-Clause License
 * Copyright (c) 2022-2026 Mango团队
 * 本文件由 AI 辅助生成
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $encoding = null) { $str = (string)$str; return strlen(preg_replace('/[\x80-\xBF]/', '', $str)); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($str, $start, $length = null, $encoding = null) {
        $str = (string)$str; preg_match_all('/./us', $str, $m); $chars = $m[0]; $count = count($chars);
        if ($start < 0) $start = max(0, $count + $start);
        if ($length === null) $length = $count - $start;
        elseif ($length < 0) $length = max(0, $count + $length - $start);
        return implode('', array_slice($chars, $start, $length));
    }
}
if (!function_exists('mb_strwidth')) { function mb_strwidth($str, $encoding = null) { return mb_strlen($str, $encoding); } }

/* ================= 面板常量 ================= */
define('PANEL_VERSION', 'V2.9.0');
define('PANEL_NAME_EN', 'MGO Web Space Control Panel');
define('PANEL_NAME_ABBR', 'MGO-WSCP');
define('PANEL_NAME_CN', 'MGO网站空间管理面板');
define('PANEL_NAME_CN_ALT', '忙狗网站空间管理面板');
define('PANEL_NAME_SHORT', 'MGO-SPACE');
define('PANEL_TEAM', 'Mango团队');
define('PANEL_REPO', 'https://gitcode.com/Mango_Club/MGO-WSCP');
define('PANEL_AI_NOTE', '本文件由 AI 辅助生成');
define('PANEL_API_VERSION', '1.1');

define('ADMIN_DIR', __DIR__ . '/Space_Admin');
define('DATA_DIR', ADMIN_DIR);
define('LOG_FILE', DATA_DIR . '/log.json');
define('FAILED_ATTEMPTS_FILE', DATA_DIR . '/failed_attempts.json');
define('USERNAME_FILE', DATA_DIR . '/username.txt');
define('PASSWORD_FILE', DATA_DIR . '/password.txt');
define('IP_FILE', DATA_DIR . '/ip.txt');
define('SPACE_TOTAL_FILE', DATA_DIR . '/space.txt');
define('NOTE_FILE', DATA_DIR . '/note.txt');
define('SETTINGS_FILE', DATA_DIR . '/settings.json');
define('TRASH_DIR', DATA_DIR . '/trash');
define('TRASH_META_FILE', DATA_DIR . '/trash_meta.json');
define('NOTES_FILE', DATA_DIR . '/notes.json');
define('FILE_META_FILE', DATA_DIR . '/file_meta.json');
define('STATS_SPACE_FILE', DATA_DIR . '/stats_space.json');
define('STATS_VISIT_FILE', DATA_DIR . '/stats_visit.json');
define('DEPLOY_LOG_FILE', DATA_DIR . '/deploy.log');
define('API_SETTINGS_FILE', DATA_DIR . '/api_settings.json');
define('NODES_FILE', DATA_DIR . '/nodes.json');
define('TERMINAL_SERVERS_FILE', DATA_DIR . '/terminal_servers.json');
define('TERMINAL_LOG_FILE', DATA_DIR . '/terminal.log');
define('COLLAB_FILE', DATA_DIR . '/collaborators.json');

/* ================= 弱网 gzip ================= */
if (extension_loaded('zlib') && !ini_get('zlib.output_compression') && !ob_get_level()) {
    @ob_start('ob_gzhandler');
}

/* ================= 强哈希 ================= */
function hashPassword($password) { return password_hash((string)$password, PASSWORD_DEFAULT); }
function isModernHash($hash) { return strlen((string)$hash) >= 60 && substr($hash, 0, 1) === '$'; }
function verifyPassword($password, $storedHash) {
    if (!$storedHash) return false;
    if (isModernHash($storedHash)) return password_verify((string)$password, $storedHash);
    if (strlen($storedHash) === 32 && ctype_xdigit($storedHash)) return hash_equals($storedHash, md5((string)$password));
    return false;
}

function readJson($f, $d = []) { if (!file_exists($f)) return $d; $v = json_decode(@file_get_contents($f), true); return is_array($v) ? $v : $d; }
function writeJson($f, $d) { @file_put_contents($f, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
function md5_hash($s) { return md5($s); }
function is_md5($s) { return (bool)preg_match('/^[a-f0-9]{32}$/i', (string)$s); }
function upgrade_credentials_to_md5() { /* noop：登录时自动升级 */ }

/* ================= 协作账号 ================= */
function getCollaborators() { return readJson(COLLAB_FILE, []); }
function saveCollaborators($c) { writeJson(COLLAB_FILE, array_values($c)); }

function currentRole() {
    if (!empty($_SESSION['mgo_role'])) return $_SESSION['mgo_role'];
    if (!empty($_SESSION['mgo_logged_in'])) return 'admin';
    return null;
}
function isAdmin()  { return currentRole() === 'admin'; }
function isMember() { return currentRole() === 'member'; }
function isViewer() { return currentRole() === 'viewer'; }
function canViewTab($tab) {
    $r = currentRole();
    if ($r === 'admin') return true;
    if ($r === 'member') return in_array($tab, ['home', 'stats', 'files', 'logs', 'database']);
    if ($r === 'viewer') return in_array($tab, ['stats', 'files', 'logs', 'database']);
    return false;
}
function canWriteFiles() { return in_array(currentRole(), ['admin', 'member']); }
function canExecDb()     { return isAdmin(); }
function canUseAdvanced() { return isAdmin(); }

/* ================= IP & 登录限制 ================= */
function getRealClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
function isLoginLocked($ip) {
    $d = readJson(FAILED_ATTEMPTS_FILE, []);
    if (!isset($d[$ip])) return false;
    return ($d[$ip]['count'] >= 5 && time() - $d[$ip]['last_attempt'] < 900);
}
function recordFailedAttempt($ip) {
    $d = readJson(FAILED_ATTEMPTS_FILE, []);
    if (!isset($d[$ip])) $d[$ip] = ['count' => 0, 'last_attempt' => 0];
    $d[$ip]['count']++; $d[$ip]['last_attempt'] = time();
    writeJson(FAILED_ATTEMPTS_FILE, $d);
}
function clearFailedAttempts($ip) { $d = readJson(FAILED_ATTEMPTS_FILE, []); unset($d[$ip]); writeJson(FAILED_ATTEMPTS_FILE, $d); }

function addLog($action, $details = '') {
    $logs = readJson(LOG_FILE, []);
    $s = readJson(SETTINGS_FILE, []);
    $max = $s['log_retention'] ?? 30;
    array_unshift($logs, [
        'time' => date('Y-m-d H:i:s'),
        'ip' => getRealClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
        'action' => $action, 'details' => $details
    ]);
    if (count($logs) > $max) $logs = array_slice($logs, 0, $max);
    writeJson(LOG_FILE, $logs);
}

function getDirectorySize($path) {
    $size = 0;
    if (!is_dir($path)) return 0;
    try {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (strpos($file->getPathname(), ADMIN_DIR) !== false) continue;
            $size += $file->getSize();
        }
    } catch (Exception $e) {}
    return $size;
}
function formatSize($bytes) {
    if (!$bytes) return '0 B';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0; while ($bytes >= 1024 && $i < 4) { $bytes /= 1024; $i++; }
    return round($bytes, 2) . ' ' . $units[$i];
}
function getSafePath($sub) {
    $base = realpath(__DIR__);
    $sub = str_replace("\0", '', (string)$sub);
    $full = realpath(__DIR__ . '/' . ltrim($sub, '/'));
    if (!$full) return false;
    if (strpos($full, $base) !== 0) return false;
    if (strpos($full, ADMIN_DIR) !== false) return false;
    if (basename($full) === basename(__FILE__)) return false;
    return $full;
}
function deleteDirectory($dir) {
    if (!is_dir($dir)) return false;
    foreach (array_diff(scandir($dir), ['.', '..']) as $item) {
        $p = $dir . '/' . $item;
        is_dir($p) ? deleteDirectory($p) : @unlink($p);
    }
    return @rmdir($dir);
}
function getUniquePath($path) {
    if (!file_exists($path)) return $path;
    $dir = dirname($path); $fn = basename($path);
    $ext = strrchr($fn, '.'); $name = $ext ? substr($fn, 0, -strlen($ext)) : $fn;
    $i = 1;
    while (file_exists($dir . '/' . $name . '_' . $i . $ext)) $i++;
    return $dir . '/' . $name . '_' . $i . $ext;
}
function recurseCopy($src, $dst) {
    $dst = getUniquePath($dst); @mkdir($dst);
    $dir = opendir($src);
    while (false !== ($f = readdir($dir))) {
        if ($f == '.' || $f == '..') continue;
        if (is_dir($src . '/' . $f)) recurseCopy($src . '/' . $f, $dst . '/' . $f);
        else copy($src . '/' . $f, getUniquePath($dst . '/' . $f));
    }
    closedir($dir); return $dst;
}
function setFlash($t, $m) { $_SESSION['flash'] = ['type' => $t, 'message' => $m]; }
function getFlash() { if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; } return null; }

function recordStats() {
    $s = readJson(SETTINGS_FILE, []);
    if (!($s['stats_enabled'] ?? true)) return;
    $today = date('Y-m-d');
    $sd = readJson(STATS_SPACE_FILE, []);
    $sd[$today] = getDirectorySize(__DIR__);
    foreach ($sd as $d => $v) if ($d < date('Y-m-d', strtotime('-30 days'))) unset($sd[$d]);
    writeJson(STATS_SPACE_FILE, $sd);
    $vd = readJson(STATS_VISIT_FILE, []);
    $vd[$today] = ($vd[$today] ?? 0) + 1;
    foreach ($vd as $d => $v) if ($d < date('Y-m-d', strtotime('-30 days'))) unset($vd[$d]);
    writeJson(STATS_VISIT_FILE, $vd);
}

function moveToTrash($path) {
    if (!file_exists($path)) return false;
    if (!is_dir(TRASH_DIR)) @mkdir(TRASH_DIR, 0755, true);
    $tn = basename($path) . '_' . time() . '_' . bin2hex(random_bytes(4));
    if (@rename($path, TRASH_DIR . '/' . $tn)) {
        $m = readJson(TRASH_META_FILE, []);
        $m[] = ['trash_name' => $tn, 'original_path' => $path, 'deleted_at' => date('Y-m-d H:i:s')];
        writeJson(TRASH_META_FILE, $m);
        return true;
    }
    return false;
}
function restoreFromTrash($tn) {
    $m = readJson(TRASH_META_FILE, []);
    foreach ($m as $k => $it) {
        if ($it['trash_name'] === $tn) {
            $src = TRASH_DIR . '/' . $tn; $dst = $it['original_path'];
            if (!file_exists($src)) return false;
            if (!is_dir(dirname($dst))) @mkdir(dirname($dst), 0777, true);
            if (@rename($src, $dst)) { unset($m[$k]); writeJson(TRASH_META_FILE, array_values($m)); return true; }
            return false;
        }
    }
    return false;
}
function permanentlyDelete($tn) {
    $p = TRASH_DIR . '/' . $tn;
    if (file_exists($p)) is_dir($p) ? deleteDirectory($p) : @unlink($p);
    $m = readJson(TRASH_META_FILE, []);
    $m = array_values(array_filter($m, fn($i) => $i['trash_name'] !== $tn));
    writeJson(TRASH_META_FILE, $m);
    return true;
}

function getFileMeta($path = null) {
    $m = readJson(FILE_META_FILE, []);
    if ($path === null) return $m;
    return $m[$path] ?? ['note' => '', 'color' => '', 'star' => false];
}
function setFileMeta($path, $data) {
    $m = readJson(FILE_META_FILE, []);
    $cur = $m[$path] ?? ['note' => '', 'color' => '', 'star' => false];
    $m[$path] = array_merge($cur, $data);
    writeJson(FILE_META_FILE, $m);
}
function removeFileMeta($path) { $m = readJson(FILE_META_FILE, []); unset($m[$path]); writeJson(FILE_META_FILE, $m); }
function getAllStarred() {
    $m = readJson(FILE_META_FILE, []);
    return array_filter($m, fn($v) => !empty($v['star']));
}

function urlDownload($url, $destDir) {
    if (!is_dir($destDir)) return [false, '目录不存在'];
    if (!filter_var($url, FILTER_VALIDATE_URL)) return [false, '无效URL'];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_USERAGENT => 'MGO-WSCP/' . PANEL_VERSION,
        CURLOPT_MAXREDIRS => 5, CURLOPT_SSL_VERIFYPEER => false
    ]);
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($data === false || $code >= 400) return [false, '下载失败: ' . ($err ?: "HTTP $code")];
    $fn = basename(parse_url($url, PHP_URL_PATH)) ?: 'download_' . time();
    $save = $destDir . '/' . $fn;
    if (file_exists($save)) $save = getUniquePath($save);
    if (file_put_contents($save, $data)) return [true, basename($save)];
    return [false, '保存失败'];
}

function compressZip($path, $password = '', $format = 'zip') {
    if (!class_exists('ZipArchive')) return [false, '服务器未启用Zip扩展'];
    $zipFile = $path . '.zip';
    if (file_exists($zipFile)) $zipFile = getUniquePath($zipFile);
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE) !== true) return [false, '无法创建压缩包'];
    if ($password !== '' && method_exists($zip, 'setPassword')) $zip->setPassword($password);
    $base = basename($path);
    if (is_dir($path)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($it as $f) {
            $rel = $base . '/' . substr($f->getPathname(), strlen($path) + 1);
            if ($f->isDir()) { $zip->addEmptyDir($rel); }
            else { $zip->addFile($f->getPathname(), $rel); if ($password !== '' && method_exists($zip, 'setEncryptionName')) $zip->setEncryptionName($rel, ZipArchive::EM_AES_256, $password); }
        }
    } else {
        $zip->addFile($path, $base);
        if ($password !== '' && method_exists($zip, 'setEncryptionName')) $zip->setEncryptionName($base, ZipArchive::EM_AES_256, $password);
    }
    $zip->close();
    return [true, basename($zipFile)];
}

function compressMultipleZip($paths, $destDir, $password = '', $zipName = '') {
    if (!class_exists('ZipArchive')) return [false, '服务器未启用Zip扩展'];
    if (!is_dir($destDir)) return [false, '目标目录不存在'];
    $zipFile = $destDir . '/' . ($zipName !== '' ? $zipName : ('archive_' . date('Ymd_His'))) . '.zip';
    if (file_exists($zipFile)) $zipFile = getUniquePath($zipFile);
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE) !== true) return [false, '无法创建压缩包'];
    if ($password !== '' && method_exists($zip, 'setPassword')) $zip->setPassword($password);
    $added = 0;
    foreach ($paths as $path) {
        if (!file_exists($path)) continue;
        $base = basename($path);
        if (is_dir($path)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
            foreach ($it as $f) {
                $rel = $base . '/' . substr($f->getPathname(), strlen($path) + 1);
                if ($f->isDir()) { $zip->addEmptyDir($rel); }
                else { $zip->addFile($f->getPathname(), $rel); if ($password !== '' && method_exists($zip, 'setEncryptionName')) $zip->setEncryptionName($rel, ZipArchive::EM_AES_256, $password); }
                $added++;
            }
        } else {
            $zip->addFile($path, $base);
            if ($password !== '' && method_exists($zip, 'setEncryptionName')) $zip->setEncryptionName($base, ZipArchive::EM_AES_256, $password);
            $added++;
        }
    }
    $zip->close();
    if ($added === 0) { @unlink($zipFile); return [false, '没有可压缩的内容']; }
    return [true, basename($zipFile)];
}

function extractZip($zipPath, $targetName = '', $password = '') {
    if (!class_exists('ZipArchive')) return [false, '服务器未启用Zip扩展'];
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) return [false, '无法打开压缩包'];
    if ($password !== '' && method_exists($zip, 'setPassword')) $zip->setPassword($password);
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = $zip->getNameIndex($i);
        if (strpos($n, '..') !== false || strpos($n, '/') === 0) { $zip->close(); return [false, '压缩包包含不安全路径']; }
    }
    $dir = dirname($zipPath);
    $dest = $dir;
    if ($targetName !== '') $dest = $dir . '/' . preg_replace('/[\/\\\\]/', '', $targetName);
    if (!is_dir($dest)) @mkdir($dest, 0755, true);
    $ok = $zip->extractTo($dest);
    $zip->close();
    return $ok ? [true, '解压成功'] : [false, '解压失败（可能是密码错误）'];
}

function censorBadWords() {
    $kw = ['fuck', 'shit', 'damn', 'fuckyou', 'sex', 'porn'];
    $count = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        if (!in_array(strtolower($f->getExtension()), ['txt','php','html','htm','js','css','json'])) continue;
        if (strpos($f->getPathname(), ADMIN_DIR) !== false) continue;
        if (basename($f->getPathname()) === basename(__FILE__)) continue;
        $c = @file_get_contents($f->getPathname());
        if ($c === false) continue;
        $n = str_ireplace($kw, '***', $c);
        if ($c !== $n) { @file_put_contents($f->getPathname(), $n); $count++; }
    }
    return $count;
}

function getDbConfig() { $s = readJson(SETTINGS_FILE, []); return $s['db'] ?? null; }
function testDbConnection($config) {
    try {
        if (!extension_loaded('pdo')) return [false, 'PDO 扩展未加载'];
        $type = strtolower(trim($config['type'] ?? 'mysql'));
        $host = trim($config['host'] ?? 'localhost');
        $port = trim((string)($config['port'] ?? ''));
        $dbname = trim($config['dbname'] ?? '');
        $user = (string)($config['user'] ?? '');
        $pass = (string)($config['pass'] ?? '');
        if (strpos($host, ':') !== false && $port === '') { [$host, $port] = explode(':', $host, 2); }
        if ($type === 'sqlite') $pdo = new PDO('sqlite:' . $dbname);
        elseif ($type === 'mysql') {
            $dsn = "mysql:host={$host};" . ($port !== '' ? "port={$port};" : "port=3306;") . "dbname={$dbname};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 5]);
        } elseif ($type === 'pgsql') {
            $dsn = "pgsql:host={$host};" . ($port !== '' ? "port={$port};" : "port=5432;") . "dbname={$dbname}";
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 5]);
        } else return [false, '不支持的数据库类型: ' . $type];
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return [true, $pdo];
    } catch (Throwable $e) { return [false, $e->getMessage()]; }
}
function executeSql($pdo, $sql) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        if (preg_match('/^\s*(select|show|describe|desc|explain)/i', $sql)) return [true, $stmt->fetchAll(PDO::FETCH_ASSOC)];
        return [true, '执行成功，影响行数：' . $stmt->rowCount()];
    } catch (Throwable $e) { return [false, $e->getMessage()]; }
}

function getFileIntegrity() {
    $hashFile = DATA_DIR . '/integrity.json';
    $current = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && strpos($f->getPathname(), ADMIN_DIR) === false && $f->getFilename() !== basename(__FILE__)) {
            $current[$f->getPathname()] = md5_file($f->getPathname());
        }
    }
    if (file_exists($hashFile)) {
        $saved = readJson($hashFile, []);
        $changed = [];
        foreach ($current as $p => $h) if (!isset($saved[$p]) || $saved[$p] !== $h) $changed[] = $p;
        return ['status' => count($changed) === 0 ? 'ok' : 'changed', 'changed' => $changed, 'total' => count($current)];
    }
    writeJson($hashFile, $current);
    return ['status' => 'first_run', 'total' => count($current)];
}
function getPhpConfig() {
    return [
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_execution_time' => ini_get('max_execution_time'),
        'memory_limit' => ini_get('memory_limit'),
        'max_input_vars' => ini_get('max_input_vars'),
        'display_errors' => ini_get('display_errors'),
        'opcache.enable' => ini_get('opcache.enable'),
    ];
}

function deployGit($repoUrl, $targetDir) {
    if (!filter_var($repoUrl, FILTER_VALIDATE_URL) || !preg_match('/\.git$/i', $repoUrl)) return ['error' => '无效的仓库URL，需以 .git 结尾'];
    $targetPath = __DIR__ . '/' . ltrim($targetDir, '/');
    if (strpos($targetPath, __DIR__) !== 0) return ['error' => '目标目录必须在项目根目录下'];
    if (file_exists($targetPath)) return ['error' => '目标目录已存在'];
    $logFile = DEPLOY_LOG_FILE;
    @file_put_contents($logFile, '');
    $cmd = 'git clone ' . escapeshellarg($repoUrl) . ' ' . escapeshellarg($targetPath) . ' 2>&1';
    $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = @proc_open($cmd, $desc, $pipes);
    if (!is_resource($proc)) return ['error' => '无法启动进程，请检查系统是否安装git'];
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $output = '';
    while (!feof($pipes[1]) || !feof($pipes[2])) {
        $read = [$pipes[1], $pipes[2]]; $w = null; $e = null;
        if (stream_select($read, $w, $e, 1)) {
            foreach ($read as $p) {
                $chunk = fread($p, 4096);
                if ($chunk !== false && $chunk !== '') { $output .= $chunk; @file_put_contents($logFile, $output); }
            }
        }
    }
    fclose($pipes[1]); fclose($pipes[2]);
    $ret = proc_close($proc);
    @file_put_contents($logFile, "\n--- 完成，返回码: $ret ---", FILE_APPEND);
    return $ret === 0 ? ['success' => true, 'message' => '部署成功'] : ['error' => '部署失败，请查看日志'];
}

/* ================= 终端 ================= */
function termCommandAvailable($cmd) {
    static $cache = [];
    if (isset($cache[$cmd])) return $cache[$cmd];
    if (!function_exists('exec')) return $cache[$cmd] = false;
    $out = []; $code = -1;
    @exec('command -v ' . escapeshellarg($cmd) . ' 2>/dev/null', $out, $code);
    return $cache[$cmd] = ($code === 0 && !empty($out));
}
function tmuxAvailable() { return termCommandAvailable('tmux'); }
function getTerminalServers() { return readJson(TERMINAL_SERVERS_FILE, []); }
function saveTerminalServers($servers) { writeJson(TERMINAL_SERVERS_FILE, array_values($servers)); }
function termSessionName($serverId) {
    $sid = preg_replace('/[^A-Za-z0-9_]/', '', session_id());
    $nid = preg_replace('/[^A-Za-z0-9_]/', '', $serverId);
    return 'mgo_' . substr($sid ?: 'x', 0, 16) . '_' . substr($nid ?: 'local', 0, 16);
}
function termBuildConnectCmd($server) {
    $type = $server['type'] ?? 'local';
    if ($type === 'local') {
        $cwd = $server['cwd'] ?? (getcwd() ?: '/');
        return 'cd ' . escapeshellarg($cwd) . ' && exec bash -l';
    }
    $host = trim($server['host'] ?? '');
    $port = (int)($server['port'] ?? 22) ?: 22;
    $user = trim($server['user'] ?? 'root');
    if ($host === '') return null;
    $sshBase = 'ssh -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -p ' . $port . ' ';
    $auth = $server['auth'] ?? 'key';
    $target = escapeshellarg($user . '@' . $host);
    if ($auth === 'password' && !empty($server['password'])) {
        if (termCommandAvailable('sshpass')) {
            return 'sshpass -p ' . escapeshellarg($server['password']) . ' ' . $sshBase . $target;
        }
        return null;
    }
    if (!empty($server['key_path'])) {
        return $sshBase . '-i ' . escapeshellarg($server['key_path']) . ' ' . $target;
    }
    return $sshBase . $target;
}
function termEnsureSession($serverId) {
    if (!tmuxAvailable()) return [false, '服务器未安装 tmux，无法使用持久会话终端'];
    $servers = getTerminalServers();
    $server = null;
    foreach ($servers as $s) if ($s['id'] === $serverId) { $server = $s; break; }
    if (!$server) return [false, '服务器配置不存在'];
    $sess = termSessionName($serverId);
    @shell_exec('tmux kill-session -t ' . escapeshellarg($sess) . ' 2>/dev/null');
    $connectCmd = termBuildConnectCmd($server);
    if ($connectCmd === null) return [false, '无法构建连接命令（缺少依赖：sshpass 或密钥）'];
    $startCmd = 'tmux new-session -d -s ' . escapeshellarg($sess) . ' ' . escapeshellarg($connectCmd) . ' 2>&1';
    @shell_exec($startCmd);
    usleep(400000);
    $check = @shell_exec('tmux list-sessions 2>/dev/null');
    if (strpos((string)$check, $sess) === false) {
        return [false, '会话创建失败，请检查命令或认证'];
    }
    return [true, '连接成功', $sess];
}
function termSend($session, $command) {
    if (!tmuxAvailable()) return [false, 'tmux 不可用'];
    $sessEsc = escapeshellarg($session);
    if ($command === '__CTRL_C__') { @shell_exec('tmux send-keys -t ' . $sessEsc . ' C-c 2>&1'); return [true, '已发送 Ctrl+C']; }
    if ($command === '__CLEAR__') { @shell_exec('tmux send-keys -t ' . $sessEsc . ' C-l 2>&1'); return [true, '已清屏']; }
    $escaped = str_replace("\r", '', str_replace("\n", ' ', $command));
    @shell_exec('tmux send-keys -t ' . $sessEsc . ' -l ' . escapeshellarg($escaped . "\n") . ' 2>&1');
    return [true, '已发送'];
}
function termCapture($session) {
    if (!tmuxAvailable()) return '';
    $sessEsc = escapeshellarg($session);
    $out = @shell_exec('tmux capture-pane -t ' . $sessEsc . ' -p -J -S -2000 2>/dev/null');
    return $out ?: '';
}
function termKillSession($serverId) {
    $sess = termSessionName($serverId);
    @shell_exec('tmux kill-session -t ' . escapeshellarg($sess) . ' 2>/dev/null');
    return true;
}

/* ================= 图标库（5 套） ================= */
function iconMap() {
    static $m = null;
    if ($m !== null) return $m;
    $fa = [
        'home'=>'fas fa-home','shield'=>'fas fa-shield-alt','chart'=>'fas fa-chart-bar',
        'folder'=>'fas fa-folder','folder-open'=>'fas fa-folder-open','file'=>'fas fa-file',
        'database'=>'fas fa-database','rocket'=>'fas fa-rocket','history'=>'fas fa-history',
        'cog'=>'fas fa-cog','logout'=>'fas fa-sign-out-alt','trash'=>'fas fa-trash-alt',
        'star'=>'fas fa-star','star-o'=>'far fa-star','edit'=>'fas fa-pen-to-square',
        'download'=>'fas fa-download','upload'=>'fas fa-upload','archive'=>'fas fa-file-archive',
        'unzip'=>'fas fa-file-import','copy'=>'fas fa-copy','cut'=>'fas fa-scissors',
        'image'=>'fas fa-image','video'=>'fas fa-video','music'=>'fas fa-music',
        'plus'=>'fas fa-plus','check'=>'fas fa-check','times'=>'fas fa-times',
        'palette'=>'fas fa-palette','power'=>'fas fa-power-off','code'=>'fas fa-code-branch',
        'note'=>'fas fa-sticky-note','paste'=>'fas fa-paste','link'=>'fas fa-link',
        'refresh'=>'fas fa-sync-alt','info'=>'fas fa-info-circle','crown'=>'fas fa-crown',
        'wrench'=>'fas fa-tools','save'=>'fas fa-save','search'=>'fas fa-search',
        'grid'=>'fas fa-th-large','list'=>'fas fa-list','pen'=>'fas fa-pen',
        'tag'=>'fas fa-tag','eye'=>'fas fa-eye','folder-plus'=>'fas fa-folder-plus',
        'file-plus'=>'fas fa-file-plus','cloud'=>'fas fa-cloud-download-alt',
        'user'=>'fas fa-user','lock'=>'fas fa-lock','bars'=>'fas fa-bars',
        'chevron-down'=>'fas fa-chevron-down','times-circle'=>'fas fa-times-circle',
        'check-circle'=>'fas fa-check-circle','exclamation'=>'fas fa-exclamation-triangle',
        'window-min'=>'fas fa-window-minimize','window-max'=>'fas fa-window-maximize',
        'sign'=>'fas fa-signature','fire'=>'fas fa-dumpster-fire','undo'=>'fas fa-undo-alt',
        'play'=>'fas fa-play','pause'=>'fas fa-pause','media'=>'fas fa-photo-video',
        'check-square'=>'fas fa-check-square','square'=>'far fa-square',
        'server'=>'fas fa-server','api'=>'fas fa-plug','terminal'=>'fas fa-terminal',
        'arrow-up'=>'fas fa-arrow-up','arrow-down'=>'fas fa-arrow-down',
    ];
    $bi = [
        'home'=>'bi bi-house-door','shield'=>'bi bi-shield-check','chart'=>'bi bi-bar-chart',
        'folder'=>'bi bi-folder','folder-open'=>'bi bi-folder2-open','file'=>'bi bi-file-earmark',
        'database'=>'bi bi-database','rocket'=>'bi bi-rocket','history'=>'bi bi-clock-history',
        'cog'=>'bi bi-gear','logout'=>'bi bi-box-arrow-right','trash'=>'bi bi-trash',
        'star'=>'bi bi-star-fill','star-o'=>'bi bi-star','edit'=>'bi bi-pencil-square',
        'download'=>'bi bi-download','upload'=>'bi bi-upload','archive'=>'bi bi-file-zip',
        'unzip'=>'bi bi-file-earmark-arrow-down','copy'=>'bi bi-files','cut'=>'bi bi-scissors',
        'image'=>'bi bi-image','video'=>'bi bi-camera-video','music'=>'bi bi-music-note-beamed',
        'plus'=>'bi bi-plus-lg','check'=>'bi bi-check-lg','times'=>'bi bi-x-lg',
        'palette'=>'bi bi-palette','power'=>'bi bi-power','code'=>'bi bi-code-slash',
        'note'=>'bi bi-sticky','paste'=>'bi bi-clipboard','link'=>'bi bi-link-45deg',
        'refresh'=>'bi bi-arrow-clockwise','info'=>'bi bi-info-circle','crown'=>'bi bi-crown',
        'wrench'=>'bi bi-tools','save'=>'bi bi-save','search'=>'bi bi-search',
        'grid'=>'bi bi-grid-3x3-gap','list'=>'bi bi-list-ul','pen'=>'bi bi-pencil',
        'tag'=>'bi bi-tag','eye'=>'bi bi-eye','folder-plus'=>'bi bi-folder-plus',
        'file-plus'=>'bi bi-file-earmark-plus','cloud'=>'bi bi-cloud-download',
        'user'=>'bi bi-person','lock'=>'bi bi-lock','bars'=>'bi bi-list',
        'chevron-down'=>'bi bi-chevron-down','times-circle'=>'bi bi-x-circle',
        'check-circle'=>'bi bi-check-circle','exclamation'=>'bi bi-exclamation-triangle',
        'window-min'=>'bi bi-dash-square','window-max'=>'bi bi-fullscreen',
        'sign'=>'bi bi-pen','fire'=>'bi bi-fire','undo'=>'bi bi-arrow-counterclockwise',
        'play'=>'bi bi-play-fill','pause'=>'bi bi-pause-fill','media'=>'bi bi-collection-play',
        'check-square'=>'bi bi-check-square','square'=>'bi bi-square',
        'server'=>'bi bi-server','api'=>'bi bi-plug','terminal'=>'bi bi-terminal',
        'arrow-up'=>'bi bi-arrow-up','arrow-down'=>'bi bi-arrow-down',
    ];
    $ti = [
        'home'=>'ti ti-home','shield'=>'ti ti-shield-check','chart'=>'ti ti-chart-bar',
        'folder'=>'ti ti-folder','folder-open'=>'ti ti-folder-open','file'=>'ti ti-file',
        'database'=>'ti ti-database','rocket'=>'ti ti-rocket','history'=>'ti ti-history',
        'cog'=>'ti ti-settings','logout'=>'ti ti-logout','trash'=>'ti ti-trash',
        'star'=>'ti ti-star-filled','star-o'=>'ti ti-star','edit'=>'ti ti-edit',
        'download'=>'ti ti-download','upload'=>'ti ti-upload','archive'=>'ti ti-file-zip',
        'unzip'=>'ti ti-file-import','copy'=>'ti ti-copy','cut'=>'ti ti-cut',
        'image'=>'ti ti-photo','video'=>'ti ti-video','music'=>'ti ti-music',
        'plus'=>'ti ti-plus','check'=>'ti ti-check','times'=>'ti ti-x',
        'palette'=>'ti ti-palette','power'=>'ti ti-power','code'=>'ti ti-code',
        'note'=>'ti ti-note','paste'=>'ti ti-clipboard','link'=>'ti ti-link',
        'refresh'=>'ti ti-refresh','info'=>'ti ti-info-circle','crown'=>'ti ti-crown',
        'wrench'=>'ti ti-tool','save'=>'ti ti-device-floppy','search'=>'ti ti-search',
        'grid'=>'ti ti-layout-grid','list'=>'ti ti-list','pen'=>'ti ti-pencil',
        'tag'=>'ti ti-tag','eye'=>'ti ti-eye','folder-plus'=>'ti ti-folder-plus',
        'file-plus'=>'ti ti-file-plus','cloud'=>'ti ti-cloud-download',
        'user'=>'ti ti-user','lock'=>'ti ti-lock','bars'=>'ti ti-menu-2',
        'chevron-down'=>'ti ti-chevron-down','times-circle'=>'ti ti-circle-x',
        'check-circle'=>'ti ti-circle-check','exclamation'=>'ti ti-alert-triangle',
        'window-min'=>'ti ti-window-minimize','window-max'=>'ti ti-maximize',
        'sign'=>'ti ti-signature','fire'=>'ti ti-flame','undo'=>'ti ti-arrow-back-up',
        'play'=>'ti ti-player-play','pause'=>'ti ti-player-pause','media'=>'ti ti-device-tv',
        'check-square'=>'ti ti-square-check','square'=>'ti ti-square',
        'server'=>'ti ti-server','api'=>'ti ti-plug','terminal'=>'ti ti-terminal',
        'arrow-up'=>'ti ti-arrow-up','arrow-down'=>'ti ti-arrow-down',
    ];
    $emoji = [
        'home'=>'🏠','shield'=>'🛡️','chart'=>'📊','folder'=>'📁','folder-open'=>'📂',
        'file'=>'📄','database'=>'🗄️','rocket'=>'🚀','history'=>'⏱️','cog'=>'⚙️',
        'logout'=>'🚪','trash'=>'🗑️','star'=>'⭐','star-o'=>'☆','edit'=>'✏️',
        'download'=>'⬇️','upload'=>'⬆️','archive'=>'📦','unzip'=>'📥','copy'=>'📋',
        'cut'=>'✂️','image'=>'🖼️','video'=>'🎬','music'=>'🎵','plus'=>'➕',
        'check'=>'✅','times'=>'❌','palette'=>'🎨','power'=>'⏻','code'=>'👨‍💻',
        'note'=>'📝','paste'=>'📋','link'=>'🔗','refresh'=>'🔄','info'=>'ℹ️',
        'crown'=>'👑','wrench'=>'🛠️','save'=>'💾','search'=>'🔍','grid'=>'▦',
        'list'=>'☰','pen'=>'✒️','tag'=>'🏷️','eye'=>'👁️','folder-plus'=>'📁➕',
        'file-plus'=>'📄➕','cloud'=>'☁️','user'=>'👤','lock'=>'🔒','bars'=>'☰',
        'chevron-down'=>'▼','times-circle'=>'❌','check-circle'=>'✅',
        'exclamation'=>'⚠️','window-min'=>'➖','window-max'=>'⛶','sign'=>'✍️',
        'fire'=>'🔥','undo'=>'↩️','play'=>'▶️','pause'=>'⏸️','media'=>'🎞️',
        'check-square'=>'☑️','square'=>'⬜','server'=>'🖥️','api'=>'🔌',
        'terminal'=>'⌨️','arrow-up'=>'⬆️','arrow-down'=>'⬇️',
    ];
    $symbol = [
        'home'=>'⌂','shield'=>'◈','chart'=>'▤','folder'=>'▣','folder-open'=>'▤',
        'file'=>'▢','database'=>'◫','rocket'=>'✧','history'=>'↺','cog'=>'⚙',
        'logout'=>'⏻','trash'=>'⊗','star'=>'★','star-o'=>'☆','edit'=>'✎',
        'download'=>'↓','upload'=>'↑','archive'=>'▦','unzip'=>'▧','copy'=>'⎘',
        'cut'=>'✂','image'=>'◱','video'=>'◉','music'=>'♪','plus'=>'+',
        'check'=>'✓','times'=>'×','palette'=>'◐','power'=>'⏻','code'=>'〈〉',
        'note'=>'◧','paste'=>'⎗','link'=>'⚯','refresh'=>'↻','info'=>'ⓘ',
        'crown'=>'♛','wrench'=>'⚒','save'=>'▣','search'=>'⌕','grid'=>'⊞',
        'list'=>'☰','pen'=>'✐','tag'=>'◈','eye'=>'◉','folder-plus'=>'▣+',
        'file-plus'=>'▢+','cloud'=>'☁','user'=>'☺','lock'=>'⚿','bars'=>'≡',
        'chevron-down'=>'▾','times-circle'=>'⊗','check-circle'=>'⊙',
        'exclamation'=>'⚠','window-min'=>'—','window-max'=>'◱','sign'=>'✐',
        'fire'=>'♨','undo'=>'↶','play'=>'▷','pause'=>'❚❚','media'=>'◈',
        'check-square'=>'☑','square'=>'☐','server'=>'▤','api'=>'⊞',
        'terminal'=>'▯','arrow-up'=>'↑','arrow-down'=>'↓',
    ];
    $m = ['fa'=>$fa,'bi'=>$bi,'ti'=>$ti,'emoji'=>$emoji,'symbol'=>$symbol];
    return $m;
}
function icon($name, $extra = '') {
    global $settings;
    $lib = $settings['icon_library'] ?? 'fa';
    $map = iconMap();
    if (!isset($map[$lib])) $lib = 'fa';
    if ($lib === 'emoji' || $lib === 'symbol') {
        $ch = $map[$lib][$name] ?? ($map['fa'][$name] ?? '•');
        return '<span class="ico-' . $lib . '">' . $ch . '</span>';
    }
    $cls = $map[$lib][$name] ?? ($map['fa'][$name] ?? 'fas fa-circle');
    return '<i class="' . $cls . ($extra ? ' ' . $extra : '') . '"></i>';
}

/* ================= 主题系统（10 + 3 预设） ================= */
function themeList() {
    return [
        'light_yellow' => ['name' => '日间黄', 'colors' => ['#ffffff', '#f5c542', '#1e1e1e']],
        'dark_yellow'  => ['name' => '夜间黄', 'colors' => ['#1a1a1a', '#d4a017', '#f0e6d0']],
        'lime'         => ['name' => '青柠绿', 'colors' => ['#f0f7e6', '#8bc34a', '#1e2b1e']],
        'white_peach'  => ['name' => '白桃粉', 'colors' => ['#fff5f7', '#ff9eb5', '#4a2f38']],
        'black_gold'   => ['name' => '黑金',   'colors' => ['#0a0a0a', '#d4a017', '#f0d080']],
        'sky_blue'     => ['name' => '碧天蓝', 'colors' => ['#f0f8ff', '#4a9eff', '#1a2f45']],
        'emerald'      => ['name' => '祖母绿', 'colors' => ['#f0faf5', '#10b981', '#1a3528']],
        'warm_sun'     => ['name' => '暖阳橙', 'colors' => ['#fffaf3', '#ff8c42', '#2b1a0e']],
        'bamboo'       => ['name' => '翠竹青', 'colors' => ['#f4faf5', '#2fa87a', '#14261c']],
        'monochrome'   => ['name' => '极简灰', 'colors' => ['#f5f5f5', '#333333', '#1a1a1a']],
    ];
}
function isDarkTheme($theme) { return in_array($theme, ['dark_yellow', 'black_gold']); }
function systemThemePresets() {
    return [
        ['id'=>'day',     'name'=>'日间', 'icon'=>'☀️', 'theme'=>'light_yellow', 'radius'=>20],
        ['id'=>'night',   'name'=>'夜间', 'icon'=>'🌙', 'theme'=>'dark_yellow',  'radius'=>20],
        ['id'=>'minimal', 'name'=>'极简', 'icon'=>'⬜', 'theme'=>'monochrome',   'radius'=>0],
    ];
}
function getThemeCss($theme, $custom, $radius = 20) {
    $r  = max(0, min(50, (int)$radius));
    $rs = round($r * 0.6, 2);
    $rl = round($r * 1.2, 2);
    $radiusVars = ":root{--radius:{$r}px;--radius-sm:{$rs}px;--radius-lg:{$rl}px}";
    if ($theme === 'custom' && $custom) {
        $bg = $custom['bg'] ?? '#ffffff';
        $text = $custom['text'] ?? '#1e1e1e';
        $accent = $custom['accent'] ?? '#f5c542';
        return $radiusVars . "\n" . ":root{--bg:$bg;--text:$text;--accent:$accent;--sidebar:#f8f9fa;--border:#dee2e6;--card-bg:#fff;--hover:#f1f3f5}
        body.dark{--bg:#121212;--text:#e0e0e0;--accent:$accent;--sidebar:#1e1e1e;--border:#2c2c2c;--card-bg:#1e1e1e;--hover:#2a2a2a}";
    }
    $themes = [
        'light_yellow' => [':root{--bg:#ffffff;--text:#1e1e1e;--accent:#f5c542;--sidebar:#f8f9fa;--border:#dee2e6;--card-bg:#ffffff;--hover:#f1f3f5}',
            'body.dark{--bg:#121212;--text:#e0e0e0;--accent:#f5c542;--sidebar:#1e1e1e;--border:#2c2c2c;--card-bg:#1e1e1e;--hover:#2a2a2a}'],
        'dark_yellow' => [':root{--bg:#1a1a1a;--text:#f0e6d0;--accent:#d4a017;--sidebar:#2a2a2a;--border:#3a3a3a;--card-bg:#2a2a2a;--hover:#3a3a3a}',
            'body.dark{--bg:#0d0d0d;--text:#e0d6c0;--accent:#c49010;--sidebar:#1a1a1a;--border:#2a2a2a;--card-bg:#1a1a1a;--hover:#2a2a2a}'],
        'lime' => [':root{--bg:#f0f7e6;--text:#1e2b1e;--accent:#8bc34a;--sidebar:#e6f0d9;--border:#c5d6b0;--card-bg:#ffffff;--hover:#d9e8c0}',
            'body.dark{--bg:#1a2a1a;--text:#d0e0c0;--accent:#7cb342;--sidebar:#2a3a2a;--border:#3a4a3a;--card-bg:#2a3a2a;--hover:#3a4a3a}'],
        'white_peach' => [':root{--bg:#fff5f7;--text:#4a2f38;--accent:#ff9eb5;--sidebar:#ffeef2;--border:#ffd9e1;--card-bg:#ffffff;--hover:#ffe4ea}',
            'body.dark{--bg:#2a1e22;--text:#f0d5dd;--accent:#ff8fa8;--sidebar:#352528;--border:#463035;--card-bg:#352528;--hover:#463035}'],
        'black_gold' => [':root{--bg:#0a0a0a;--text:#f0d080;--accent:#d4a017;--sidebar:#151515;--border:#2a2a2a;--card-bg:rgba(20,20,20,.7);--hover:#2a2a2a}',
            'body.dark{--bg:#050505;--text:#e8c870;--accent:#c49010;--sidebar:#101010;--border:#202020;--card-bg:rgba(20,20,20,.8);--hover:#2a2a2a}
            body,body.dark{background:radial-gradient(circle at 20% 30%,#1a1a0a,#0a0a0a)!important}
            .card,.sidebar{backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);background:var(--card-bg)!important;border-color:rgba(212,160,23,.3)!important;box-shadow:0 4px 30px rgba(212,160,23,.1)}
            .sidebar{border-right-color:rgba(212,160,23,.2)}
            .btn{background:rgba(212,160,23,.2);border-color:rgba(212,160,23,.4);color:var(--text)}
            .btn-accent{background:linear-gradient(135deg,#d4a017,#b8860b);color:#000;border:none}
            .btn:hover{background:rgba(212,160,23,.4)}
            .nav li a:hover,.nav li a.active{background:linear-gradient(135deg,rgba(212,160,23,.3),rgba(184,134,11,.3));color:#f0d080}'],
        'sky_blue' => [':root{--bg:#f0f8ff;--text:#1a2f45;--accent:#4a9eff;--sidebar:#e3f2fd;--border:#b8dcf5;--card-bg:#ffffff;--hover:#d6ecfb}',
            'body.dark{--bg:#0d1a2a;--text:#c8e0f5;--accent:#64b5f6;--sidebar:#14273d;--border:#1e3550;--card-bg:#14273d;--hover:#1e3550}'],
        'emerald' => [':root{--bg:#f0faf5;--text:#1a3528;--accent:#10b981;--sidebar:#e0f5eb;--border:#b3e0cd;--card-bg:#ffffff;--hover:#d0eee0}',
            'body.dark{--bg:#0a1f17;--text:#c0e8d5;--accent:#34d399;--sidebar:#122b20;--border:#1c4030;--card-bg:#122b20;--hover:#1c4030}'],
        'warm_sun' => [':root{--bg:#fffaf3;--text:#2b1a0e;--accent:#ff8c42;--sidebar:#fff2e3;--border:#ffd8b8;--card-bg:#ffffff;--hover:#ffe8d2}',
            'body.dark{--bg:#1a1109;--text:#f0d9c0;--accent:#ff9d55;--sidebar:#241608;--border:#3a2515;--card-bg:#241608;--hover:#33200e}'],
        'bamboo' => [':root{--bg:#f4faf5;--text:#14261c;--accent:#2fa87a;--sidebar:#e6f5ec;--border:#b8dfc9;--card-bg:#ffffff;--hover:#d6efe1}',
            'body.dark{--bg:#0c1a12;--text:#c8e8d6;--accent:#3dc28d;--sidebar:#12251a;--border:#1e3a28;--card-bg:#12251a;--hover:#1a3423}'],
        'monochrome' => [':root{--bg:#f5f5f5;--text:#1a1a1a;--accent:#333333;--sidebar:#ebebeb;--border:#d0d0d0;--card-bg:#ffffff;--hover:#e0e0e0}',
            'body.dark{--bg:#0a0a0a;--text:#e8e8e8;--accent:#d0d0d0;--sidebar:#141414;--border:#2a2a2a;--card-bg:#141414;--hover:#222222}
            body,body.dark{background:var(--bg)}
            .btn-accent{background:#1a1a1a;color:#fff}
            body.dark .btn-accent{background:#e8e8e8;color:#000}
            .badge.ok{background:#2b2b2b;color:#fff}
            body.dark .badge.ok{background:#c8c8c8;color:#000}'],
    ];
    if (!isset($themes[$theme])) $theme = 'light_yellow';
    return $radiusVars . "\n" . implode("\n", $themes[$theme]);
}

/* ================= 侧边栏 ================= */
function getNavItems() {
    return [
        'home'     => ['icon'=>'home',     'label'=>'首页',        'url'=>'?tab=home',     'fixed'=>true],
        'security' => ['icon'=>'shield',   'label'=>'安全',        'url'=>'?tab=security'],
        'stats'    => ['icon'=>'chart',    'label'=>'统计',        'url'=>'?tab=stats'],
        'files'    => ['icon'=>'folder-open','label'=>'文件',      'url'=>'?tab=files',    'fixed'=>true],
        'nodes'    => ['icon'=>'server',   'label'=>'站点/节点',   'url'=>'?tab=nodes'],
        'database' => ['icon'=>'database', 'label'=>'数据库',      'url'=>'?tab=database'],
        'deploy'   => ['icon'=>'rocket',   'label'=>'部署',        'url'=>'?tab=deploy'],
        'terminal' => ['icon'=>'terminal', 'label'=>'终端',        'url'=>'?tab=terminal'],
        'logs'     => ['icon'=>'history',  'label'=>'日志',        'url'=>'?tab=logs'],
        'settings' => ['icon'=>'cog',      'label'=>'设置',        'url'=>'?tab=settings', 'fixed'=>true],
    ];
}
function getVisibleNav($settings) {
    $all = getNavItems();
    $hidden = $settings['nav_hidden'] ?? [];
    $order = $settings['nav_order'] ?? array_keys($all);
    $result = [];
    foreach ($order as $key) {
        if (!isset($all[$key])) continue;
        if (!canViewTab($key)) continue;
        if (!empty($all[$key]['fixed']) || !in_array($key, $hidden)) $result[$key] = $all[$key];
    }
    foreach ($all as $key => $item) {
        if (!isset($result[$key]) && !in_array($key, $hidden) && canViewTab($key)) $result[$key] = $item;
    }
    return $result;
}

/* ================= API ================= */
function apiResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: X-MGO-Token, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function generateApiToken($length = 10) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $token = '';
    for ($i = 0; $i < $length; $i++) $token .= $chars[random_int(0, strlen($chars) - 1)];
    return $token;
}
function handleApiRequest() {
    $token = $_GET['token'] ?? $_POST['token'] ?? $_SERVER['HTTP_X_MGO_TOKEN'] ?? '';
    if ($token === '') apiResponse(['ok' => false, 'msg' => '缺少访问token'], 401);
    $apiSettings = readJson(API_SETTINGS_FILE, []);
    if (empty($apiSettings['enabled']) || empty($apiSettings['token_hash'])) apiResponse(['ok' => false, 'msg' => 'API未启用'], 403);
    if (!hash_equals($apiSettings['token_hash'], hash('sha256', $token))) apiResponse(['ok' => false, 'msg' => 'token无效'], 401);

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    try {
        switch ($action) {
            case 'ping':
                apiResponse(['ok'=>true,'msg'=>'pong','time'=>time(),'version'=>PANEL_VERSION,'data'=>[
                    'version'=>PANEL_VERSION,'time'=>time(),'panel_name'=>PANEL_NAME_EN,'panel_abbr'=>PANEL_NAME_ABBR,
                    'panel_name_cn'=>PANEL_NAME_CN,'panel_name_cn_alt'=>PANEL_NAME_CN_ALT,'api_version'=>PANEL_API_VERSION,
                ]]);
                break;
            case 'version':
                apiResponse(['ok'=>true,'msg'=>'success','data'=>[
                    'version'=>PANEL_VERSION,'name'=>PANEL_NAME_EN,'name_abbr'=>PANEL_NAME_ABBR,
                    'name_cn'=>PANEL_NAME_CN,'name_cn_alt'=>PANEL_NAME_CN_ALT,'api_version'=>PANEL_API_VERSION,
                ]]);
                break;
            case 'info':
                $totalSpace = (int)@file_get_contents(SPACE_TOTAL_FILE) * 1024 * 1024;
                $used = getDirectorySize(__DIR__);
                apiResponse(['ok'=>true,'msg'=>'success','data'=>[
                    'version'=>PANEL_VERSION,'panel_name'=>PANEL_NAME_EN,'panel_abbr'=>PANEL_NAME_ABBR,
                    'panel_name_cn'=>PANEL_NAME_CN,'api_version'=>PANEL_API_VERSION,
                    'timezone'=>date_default_timezone_get(),'server_time'=>date('Y-m-d H:i:s'),
                    'ip'=>@file_get_contents(IP_FILE) ?: '','note'=>@file_get_contents(NOTE_FILE) ?: '',
                    'storage'=>['total'=>$totalSpace,'used'=>$used,'free'=>max(0,$totalSpace-$used),
                        'percent'=>$totalSpace>0?round($used/$totalSpace*100,2):0],
                    'php_version'=>PHP_VERSION,'os'=>php_uname('s').' '.php_uname('r'),
                ]]);
                break;
            case 'files':
                $path = $_GET['path'] ?? '';
                $full = getSafePath($path);
                if (!$full || !is_dir($full)) apiResponse(['ok' => false, 'msg' => '目录无效'], 400);
                $items = [];
                foreach (array_diff(scandir($full), ['.', '..']) as $f) {
                    $fp = $full . '/' . $f;
                    if (strpos($fp, ADMIN_DIR) !== false) continue;
                    if ($fp === __FILE__) continue;
                    $meta = getFileMeta(ltrim($path . '/' . $f, '/'));
                    $items[] = ['name'=>$f,'path'=>ltrim($path.'/'.$f,'/'),'is_dir'=>is_dir($fp),
                        'size'=>is_dir($fp)?0:filesize($fp),'mtime'=>filemtime($fp),
                        'star'=>!empty($meta['star']),'note'=>$meta['note']??'','color'=>$meta['color']??''];
                }
                usort($items, function($a, $b) {
                    if ($a['is_dir'] !== $b['is_dir']) return $a['is_dir'] ? -1 : 1;
                    return strnatcasecmp($a['name'], $b['name']);
                });
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => ['path' => $path, 'items' => $items]]);
                break;
            case 'file_get':
                $path = $_GET['path'] ?? '';
                $full = getSafePath($path);
                if (!$full || !is_file($full)) apiResponse(['ok' => false, 'msg' => '文件不存在'], 404);
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => [
                    'path' => $path, 'content' => file_get_contents($full),
                    'size' => filesize($full), 'mtime' => filemtime($full),
                ]]);
                break;
            case 'file_raw':
                $path = $_GET['path'] ?? '';
                $full = getSafePath($path);
                if (!$full || !is_file($full)) apiResponse(['ok' => false, 'msg' => '文件不存在'], 404);
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . rawurlencode(basename($full)) . '"');
                header('Content-Length: ' . filesize($full));
                readfile($full);
                exit;
            case 'file_put':
            case 'file_write':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $content = $_POST['content'] ?? '';
                $full = getSafePath($path);
                if (!$full) apiResponse(['ok' => false, 'msg' => '路径无效'], 400);
                if (is_file($full)) { file_put_contents($full, $content); }
                else { $full = getSafePath(dirname($path)) . '/' . basename($path); @file_put_contents($full, $content); }
                addLog('API写入文件', $path);
                apiResponse(['ok' => true, 'msg' => '保存成功']);
                break;
            case 'file_create':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $name = trim($_POST['name'] ?? '');
                $type = $_POST['type'] ?? 'file';
                if ($name === '') apiResponse(['ok' => false, 'msg' => '名称不能为空'], 400);
                $dir = getSafePath($path);
                if (!$dir || !is_dir($dir)) apiResponse(['ok' => false, 'msg' => '目录无效'], 400);
                $new = $dir . '/' . basename($name);
                if (file_exists($new)) apiResponse(['ok' => false, 'msg' => '已存在'], 409);
                if ($type === 'dir') { if (!@mkdir($new, 0755, true)) apiResponse(['ok' => false, 'msg' => '创建失败'], 500); }
                else { if (@file_put_contents($new, '') === false) apiResponse(['ok' => false, 'msg' => '创建失败'], 500); }
                addLog('API创建' . ($type === 'dir' ? '目录' : '文件'), $path . '/' . $name);
                apiResponse(['ok' => true, 'msg' => '创建成功']);
                break;
            case 'file_rename':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $newname = trim($_POST['newname'] ?? '');
                $full = getSafePath($path);
                if (!$full || $newname === '') apiResponse(['ok' => false, 'msg' => '参数无效'], 400);
                $new = dirname($full) . '/' . basename($newname);
                if (file_exists($new)) apiResponse(['ok' => false, 'msg' => '目标已存在'], 409);
                if (@rename($full, $new)) { addLog('API重命名', $path . ' -> ' . $newname); apiResponse(['ok' => true, 'msg' => '重命名成功']); }
                apiResponse(['ok' => false, 'msg' => '重命名失败'], 500);
                break;
            case 'file_copy':
            case 'file_move':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $dest = $_POST['dest'] ?? '';
                $src = getSafePath($path);
                $dstDir = getSafePath($dest);
                if (!$src || !file_exists($src)) apiResponse(['ok' => false, 'msg' => '源不存在'], 404);
                if (!$dstDir || !is_dir($dstDir)) apiResponse(['ok' => false, 'msg' => '目标目录无效'], 400);
                $final = $dstDir . '/' . basename($src);
                if (file_exists($final)) $final = getUniquePath($final);
                $ok = false;
                if ($action === 'file_copy') {
                    if (is_dir($src)) { recurseCopy($src, $final); $ok = true; }
                    else $ok = copy($src, $final);
                } else {
                    $ok = @rename($src, $final);
                }
                if ($ok) { addLog('API' . ($action === 'file_copy' ? '复制' : '移动'), $path . ' -> ' . $dest); apiResponse(['ok' => true, 'msg' => '操作成功']); }
                apiResponse(['ok' => false, 'msg' => '操作失败'], 500);
                break;
            case 'file_delete':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $full = getSafePath($path);
                if (!$full || !file_exists($full)) apiResponse(['ok' => false, 'msg' => '不存在'], 404);
                if (moveToTrash($full)) { addLog('API删除', $path); apiResponse(['ok' => true, 'msg' => '已移至回收站']); }
                apiResponse(['ok' => false, 'msg' => '删除失败'], 500);
                break;
            case 'file_zip':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $full = getSafePath($path);
                if (!$full || !file_exists($full)) apiResponse(['ok' => false, 'msg' => '不存在'], 404);
                list($ok, $msg) = compressZip($full, $_POST['password'] ?? '', 'zip');
                if ($ok) { addLog('API压缩', $path); apiResponse(['ok' => true, 'msg' => '压缩成功: ' . $msg]); }
                apiResponse(['ok' => false, 'msg' => $msg], 500);
                break;
            case 'file_unzip':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $path = $_POST['path'] ?? '';
                $full = getSafePath($path);
                if (!$full || !is_file($full) || !preg_match('/\.zip$/i', $full)) apiResponse(['ok' => false, 'msg' => '仅支持ZIP文件'], 400);
                list($ok, $msg) = extractZip($full, $_POST['target_name'] ?? '', $_POST['password'] ?? '');
                if ($ok) { addLog('API解压', $path); apiResponse(['ok' => true, 'msg' => $msg]); }
                apiResponse(['ok' => false, 'msg' => $msg], 500);
                break;
            case 'file_meta':
                if ($method === 'POST') {
                    $path = $_POST['path'] ?? '';
                    if ($path === '') apiResponse(['ok' => false, 'msg' => '参数缺失'], 400);
                    $data = [];
                    if (isset($_POST['note'])) $data['note'] = mb_substr($_POST['note'], 0, 100, 'UTF-8');
                    if (isset($_POST['color'])) $data['color'] = $_POST['color'];
                    if (isset($_POST['star'])) $data['star'] = (bool)$_POST['star'];
                    setFileMeta($path, $data);
                    apiResponse(['ok' => true, 'msg' => '已更新', 'data' => getFileMeta($path)]);
                }
                $path = $_GET['path'] ?? '';
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => getFileMeta($path)]);
                break;
            case 'starred':
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => getAllStarred()]);
                break;
            case 'trash_list':
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => readJson(TRASH_META_FILE, [])]);
                break;
            case 'trash_restore':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $item = $_POST['item'] ?? '';
                if ($item && restoreFromTrash($item)) apiResponse(['ok' => true, 'msg' => '已恢复']);
                apiResponse(['ok' => false, 'msg' => '恢复失败'], 500);
                break;
            case 'trash_delete':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $item = $_POST['item'] ?? '';
                if ($item && permanentlyDelete($item)) apiResponse(['ok' => true, 'msg' => '已删除']);
                apiResponse(['ok' => false, 'msg' => '删除失败'], 500);
                break;
            case 'trash_empty':
                foreach (readJson(TRASH_META_FILE, []) as $it) {
                    $p = TRASH_DIR . '/' . $it['trash_name'];
                    if (file_exists($p)) is_dir($p) ? deleteDirectory($p) : @unlink($p);
                }
                writeJson(TRASH_META_FILE, []);
                addLog('API清空回收站');
                apiResponse(['ok' => true, 'msg' => '回收站已清空']);
                break;
            case 'logs':
                $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => array_slice(readJson(LOG_FILE, []), 0, $limit)]);
                break;
            case 'storage':
                $total = (int)@file_get_contents(SPACE_TOTAL_FILE) * 1024 * 1024;
                $used = getDirectorySize(__DIR__);
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => [
                    'total'=>$total,'used'=>$used,'free'=>max(0,$total-$used),
                    'percent'=>$total>0?round($used/$total*100,2):0,
                    'total_human'=>formatSize($total),'used_human'=>formatSize($used),
                    'free_human'=>formatSize(max(0,$total-$used)),
                ]]);
                break;
            case 'note':
                if ($method === 'POST') {
                    $note = mb_substr(trim($_POST['note'] ?? ''), 0, 100, 'UTF-8');
                    file_put_contents(NOTE_FILE, $note);
                    addLog('API更新备忘');
                    apiResponse(['ok' => true, 'msg' => '已更新', 'data' => ['note' => $note]]);
                }
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => ['note' => @file_get_contents(NOTE_FILE) ?: '']]);
                break;
            case 'stats':
                $days = min(30, max(1, (int)($_GET['days'] ?? 3)));
                $sd = readJson(STATS_SPACE_FILE, []);
                $vd = readJson(STATS_VISIT_FILE, []);
                $space = []; $visits = [];
                for ($i = $days - 1; $i >= 0; $i--) {
                    $d = date('Y-m-d', strtotime("-$i days"));
                    $space[] = ['date' => $d, 'bytes' => $sd[$d] ?? 0];
                    $visits[] = ['date' => $d, 'count' => $vd[$d] ?? 0];
                }
                $fileCount = 0;
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) if ($f->isFile() && strpos($f->getPathname(), ADMIN_DIR) === false && $f->getFilename() !== basename(__FILE__)) $fileCount++;
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => ['space' => $space, 'visits' => $visits, 'file_count' => $fileCount]]);
                break;
            case 'setting':
                if ($method === 'POST') {
                    $key = $_POST['key'] ?? '';
                    $value = $_POST['value'] ?? '';
                    $s = readJson(SETTINGS_FILE, []);
                    $allowed = ['timezone', 'log_retention', 'stats_enabled', 'theme', 'icon_library', 'border_radius', 'storage_display', 'code_highlight'];
                    if (!in_array($key, $allowed)) apiResponse(['ok' => false, 'msg' => '不允许的键'], 400);
                    if ($key === 'timezone') { try { new DateTimeZone($value); } catch (Throwable $e) { apiResponse(['ok' => false, 'msg' => '时区格式错误'], 400); } }
                    if (in_array($key, ['log_retention', 'border_radius'])) $value = (int)$value;
                    if (in_array($key, ['stats_enabled', 'code_highlight'])) $value = (bool)$value;
                    $s[$key] = $value;
                    writeJson(SETTINGS_FILE, $s);
                    addLog('API更新设置', $key);
                    apiResponse(['ok' => true, 'msg' => '已更新']);
                }
                $s = readJson(SETTINGS_FILE, []);
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => [
                    'timezone'=>$s['timezone']??'Asia/Shanghai','log_retention'=>$s['log_retention']??30,
                    'theme'=>$s['theme']??'light_yellow','icon_library'=>$s['icon_library']??'fa',
                    'border_radius'=>$s['border_radius']??20,'storage_display'=>$s['storage_display']??'ring',
                    'version'=>PANEL_VERSION,'panel_name'=>PANEL_NAME_EN,'panel_abbr'=>PANEL_NAME_ABBR,
                    'api_version'=>PANEL_API_VERSION,
                ]]);
                break;
            case 'censor':
                $c = censorBadWords();
                addLog('API违禁词处理', "处理 {$c} 个文件");
                apiResponse(['ok' => true, 'msg' => "处理完成 {$c} 个文件"]);
                break;
            case 'terminal_servers':
                apiResponse(['ok' => true, 'msg' => 'success', 'data' => getTerminalServers()]);
                break;
            case 'terminal_exec':
                if ($method !== 'POST') apiResponse(['ok' => false, 'msg' => '需要POST'], 405);
                $serverId = $_POST['server'] ?? '';
                $command = $_POST['command'] ?? '';
                if ($serverId === '' || $command === '') apiResponse(['ok' => false, 'msg' => '参数缺失'], 400);
                $res = termEnsureSession($serverId);
                if (!$res[0]) apiResponse(['ok' => false, 'msg' => $res[1]], 500);
                termSend($res[2], $command);
                sleep(1);
                apiResponse(['ok' => true, 'msg' => 'success', 'output' => termCapture($res[2])]);
                break;
            default:
                apiResponse(['ok' => false, 'msg' => '未知操作: ' . $action], 400);
        }
    } catch (Throwable $e) {
        apiResponse(['ok' => false, 'msg' => '异常: ' . $e->getMessage()], 500);
    }
}

function getNodes() { return readJson(NODES_FILE, []); }
function saveNodes($nodes) { writeJson(NODES_FILE, array_values($nodes)); }

/* ================= 安装检测 ================= */
$isInstalled = false;
if (file_exists(SETTINGS_FILE)) {
    $st = readJson(SETTINGS_FILE, []);
    if (!empty($st['installed'])) $isInstalled = true;
}
if (!$isInstalled) {
    if (!is_dir(ADMIN_DIR)) @mkdir(ADMIN_DIR, 0755, true);
    if (!is_dir(TRASH_DIR)) @mkdir(TRASH_DIR, 0755, true);
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
        $u = trim($_POST['username'] ?? '');
        $p = trim($_POST['password'] ?? '');
        $c = trim($_POST['confirm'] ?? '');
        $ip = trim($_POST['ip'] ?? '');
        $sp = (int)trim($_POST['space'] ?? 0);
        $tz = trim($_POST['timezone'] ?? 'Asia/Shanghai');
        if ($u === '' || $p === '' || $ip === '' || $sp < 1) $err = '所有字段均为必填，空间至少为1MB。';
        elseif ($p !== $c) $err = '两次输入的密码不一致。';
        else {
            file_put_contents(USERNAME_FILE, hashPassword($u));
            file_put_contents(PASSWORD_FILE, hashPassword($p));
            file_put_contents(IP_FILE, $ip);
            file_put_contents(SPACE_TOTAL_FILE, (string)$sp);
            file_put_contents(NOTE_FILE, '欢迎使用' . PANEL_NAME_CN . '~');
            writeJson(LOG_FILE, []); writeJson(FAILED_ATTEMPTS_FILE, []); writeJson(TRASH_META_FILE, []);
            writeJson(NOTES_FILE, []); writeJson(FILE_META_FILE, []);
            writeJson(STATS_SPACE_FILE, []); writeJson(STATS_VISIT_FILE, []);
            writeJson(API_SETTINGS_FILE, ['enabled' => false, 'token_hash' => '', 'token_preview' => '']);
            writeJson(NODES_FILE, []); writeJson(TERMINAL_SERVERS_FILE, []); writeJson(COLLAB_FILE, []);
            @file_put_contents(DEPLOY_LOG_FILE, '');
            writeJson(SETTINGS_FILE, [
                'timezone' => $tz, 'theme' => 'light_yellow', 'log_retention' => 30,
                'stats_enabled' => true, 'installed' => true, 'db' => null,
                'custom_theme' => null, 'border_radius' => 20,
                'storage_display' => 'ring', 'icon_library' => 'fa', 'code_highlight' => true,
                'nav_order' => ['home','security','stats','files','nodes','database','deploy','terminal','logs','settings'],
                'nav_hidden' => [],
            ]);
            header('Location: ' . basename(__FILE__)); exit;
        }
    }
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>安装 <?= PANEL_NAME_ABBR ?> <?= PANEL_NAME_CN ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
    body{background:#f0f2f5;display:flex;justify-content:center;align-items:center;min-height:100vh;font-family:system-ui;margin:0;padding:20px}
    .box{background:#fff;max-width:500px;width:100%;padding:40px;border-radius:32px;box-shadow:0 8px 40px rgba(0,0,0,.1)}
    h1{color:#f5c542;margin-bottom:8px}.sub{color:#666;margin-bottom:24px}
    label{display:block;margin-top:16px;font-weight:500}
    input,select{width:100%;padding:12px 16px;border:1px solid #ddd;border-radius:20px;margin-top:4px;box-sizing:border-box}
    .btn{background:#f5c542;color:#000;border:none;padding:14px;width:100%;border-radius:30px;font-weight:bold;margin-top:24px;cursor:pointer;font-size:1rem}
    .error{background:#fee;color:#c00;padding:12px;border-radius:12px;margin-bottom:16px}
    .footer{margin-top:24px;text-align:center;color:#999;font-size:.8rem}
    </style></head><body>
    <div class="box">
        <h1><i class="fas fa-crown"></i> <?= PANEL_NAME_ABBR ?> <?= PANEL_NAME_CN ?></h1>
        <div class="sub">首次安装 <?= PANEL_VERSION ?>，请设置管理员信息</div>
        <?php if ($err): ?><div class="error"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        <form method="post">
            <label>管理员用户名</label><input name="username" required placeholder="例如 admin">
            <label>密码</label><input type="password" name="password" required placeholder="至少6位">
            <label>确认密码</label><input type="password" name="confirm" required>
            <label>服务器IP地址</label><input name="ip" value="<?= htmlspecialchars($_SERVER['SERVER_ADDR'] ?? '127.0.0.1') ?>" required>
            <label>总空间配额 (MB)</label><input type="number" name="space" value="10240" min="1" required>
            <label>时区</label>
            <select name="timezone"><?php foreach (DateTimeZone::listIdentifiers() as $tz): ?>
                <option value="<?= $tz ?>" <?= $tz == 'Asia/Shanghai' ? 'selected' : '' ?>><?= $tz ?></option>
            <?php endforeach; ?></select>
            <button type="submit" name="install" class="btn"><i class="fas fa-check"></i> 立即安装</button>
        </form>
        <div class="footer"><?= PANEL_NAME_ABBR ?> <?= PANEL_VERSION ?> © <?= PANEL_TEAM ?> 2022-2026</div>
    </div></body></html>
    <?php exit;
}

/* ================= 初始化数据 ================= */
$defaults = [
    USERNAME_FILE => hashPassword('admin'),
    PASSWORD_FILE => hashPassword('admin123'),
    IP_FILE => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
    SPACE_TOTAL_FILE => '10240',
    NOTE_FILE => '欢迎使用' . PANEL_NAME_CN,
];
foreach ($defaults as $f => $v) if (!file_exists($f)) @file_put_contents($f, $v);
foreach ([
    LOG_FILE => [], FAILED_ATTEMPTS_FILE => [], TRASH_META_FILE => [], NOTES_FILE => [],
    FILE_META_FILE => [], STATS_SPACE_FILE => [], STATS_VISIT_FILE => [],
    API_SETTINGS_FILE => ['enabled' => false, 'token_hash' => '', 'token_preview' => ''],
    NODES_FILE => [], TERMINAL_SERVERS_FILE => [], COLLAB_FILE => []
] as $f => $v) if (!file_exists($f)) writeJson($f, $v);
if (!file_exists(DEPLOY_LOG_FILE)) @file_put_contents(DEPLOY_LOG_FILE, '');
if (!file_exists(SETTINGS_FILE)) writeJson(SETTINGS_FILE, [
    'timezone' => 'Asia/Shanghai', 'theme' => 'light_yellow', 'log_retention' => 30,
    'stats_enabled' => true, 'installed' => true, 'db' => null,
    'custom_theme' => null, 'border_radius' => 20,
    'storage_display' => 'ring', 'icon_library' => 'fa', 'code_highlight' => true,
    'nav_order' => ['home','security','stats','files','nodes','database','deploy','terminal','logs','settings'],
    'nav_hidden' => [],
]);
if (!is_dir(TRASH_DIR)) @mkdir(TRASH_DIR, 0755, true);

$settings = readJson(SETTINGS_FILE, []);
foreach (['storage_display'=>'ring','icon_library'=>'fa','code_highlight'=>true,'theme'=>'light_yellow',
          'border_radius'=>20,'nav_order'=>['home','security','stats','files','nodes','database','deploy','terminal','logs','settings'],
          'nav_hidden'=>[]] as $k => $v)
    if (!isset($settings[$k])) $settings[$k] = $v;
$timezone = trim($settings['timezone'] ?? '') ?: 'Asia/Shanghai';
date_default_timezone_set($timezone);
$currentTheme = $settings['theme'] ?? 'light_yellow';
$customTheme = $settings['custom_theme'] ?? null;
$iconLib = $settings['icon_library'] ?? 'fa';
$codeHighlight = $settings['code_highlight'] ?? true;
$borderRadius = max(0, min(50, (int)($settings['border_radius'] ?? 20)));

/* ================= API（登录前） ================= */
if (isset($_GET['api']) && $_GET['api'] == 1) handleApiRequest();

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

/* ================= 登录 ================= */
$isLoggedIn = !empty($_SESSION['mgo_logged_in']);
if ($isLoggedIn && empty($_SESSION['mgo_role'])) $_SESSION['mgo_role'] = 'admin';

$loginError = ''; $lockMsg = '';

if (!$isLoggedIn && isset($_POST['username'], $_POST['password'])) {
    $ip = getRealClientIP();
    if (isLoginLocked($ip)) {
        $lockMsg = '账号已锁定，请前往服务器后台处理问题';
    } else {
        $su = trim((string)@file_get_contents(USERNAME_FILE));
        $sp = trim((string)@file_get_contents(PASSWORD_FILE));
        $loginOk = false;

        if (verifyPassword($_POST['password'], $sp)) {
            $userOk = false;
            if (isModernHash($su))         $userOk = password_verify($_POST['username'], $su);
            elseif (is_md5($su))           $userOk = hash_equals($su, md5($_POST['username']));
            else                           $userOk = ($su === $_POST['username']);
            if ($userOk) {
                if (!isModernHash($sp)) @file_put_contents(PASSWORD_FILE, hashPassword($_POST['password']));
                if (!isModernHash($su)) @file_put_contents(USERNAME_FILE, hashPassword($_POST['username']));
                $_SESSION['mgo_logged_in'] = true;
                $_SESSION['mgo_role'] = 'admin';
                $_SESSION['mgo_user'] = $_POST['username'];
                clearFailedAttempts($ip);
                addLog('管理员登录', '用户: ' . $_POST['username']);
                header('Location: ' . basename(__FILE__)); exit;
            }
        }

        if (!$loginOk) {
            foreach (getCollaborators() as $collab) {
                $un = $collab['username_hash'] ?? '';
                $pn = $collab['password_hash'] ?? '';
                $userOk = false;
                if (isModernHash($un))   $userOk = password_verify($_POST['username'], $un);
                elseif (is_md5($un))     $userOk = hash_equals($un, md5($_POST['username']));
                else                     $userOk = ($un === $_POST['username']);
                if ($userOk && verifyPassword($_POST['password'], $pn)) {
                    $_SESSION['mgo_logged_in'] = true;
                    $_SESSION['mgo_role'] = in_array($collab['role'] ?? '', ['viewer', 'member']) ? $collab['role'] : 'viewer';
                    $_SESSION['mgo_user'] = $collab['display_name'] ?? '';
                    $_SESSION['mgo_collab_id'] = $collab['id'] ?? '';
                    clearFailedAttempts($ip);
                    addLog('协作账号登录', '用户: ' . ($collab['display_name'] ?? ''));
                    header('Location: ' . basename(__FILE__)); exit;
                }
            }
        }

        recordFailedAttempt($ip);
        $loginError = '用户名或密码错误。如需帮助，请联系开发者 ' . PANEL_TEAM;
    }
}
if (!$isLoggedIn) {
    ?>
    <!DOCTYPE html><html lang="zh"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= PANEL_NAME_ABBR ?> <?= PANEL_VERSION ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
    <?= getThemeCss($currentTheme, $customTheme, $borderRadius) ?>
    *{margin:0;padding:0;box-sizing:border-box;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}
    body{background:var(--bg);color:var(--text);display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
    .card{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius-lg);padding:32px;max-width:400px;width:100%;box-shadow:0 8px 40px rgba(0,0,0,.08)}
    h2{color:var(--accent);margin-bottom:8px}
    .sub{color:#888;font-size:.85rem;margin-bottom:20px}
    label{display:block;margin:12px 0 4px;font-weight:500}
    input{width:100%;padding:12px 16px;border:1px solid var(--border);border-radius:var(--radius-sm);background:var(--bg);color:var(--text);box-sizing:border-box}
    .btn{background:var(--accent);color:#000;border:none;padding:14px;width:100%;border-radius:var(--radius);font-weight:bold;margin-top:24px;cursor:pointer;font-size:1rem}
    .err{color:#d32;margin-bottom:12px}
    .locked{background:#ffdddd;color:#a00;padding:16px;border-radius:var(--radius-sm)}
    .footer{margin-top:32px;text-align:center;color:#999;font-size:.8rem}
    a{color:var(--accent)}
    </style></head><body class="<?= isDarkTheme($currentTheme) ? 'dark' : '' ?>">
    <div class="card">
        <h2><i class="fas fa-crown"></i> <?= PANEL_NAME_SHORT ?></h2>
        <div class="sub"><?= PANEL_NAME_EN ?> (<?= PANEL_NAME_ABBR ?>)</div>
        <?php if ($lockMsg): ?><div class="locked"><?= $lockMsg ?></div>
        <?php else: ?>
            <?php if ($loginError): ?><div class="err"><?= $loginError ?></div><?php endif; ?>
            <form method="post">
                <label>用户名</label><input name="username" required>
                <label>密码</label><input type="password" name="password" required>
                <button type="submit" class="btn">登录</button>
            </form>
        <?php endif; ?>
        <div class="footer"><?= PANEL_NAME_ABBR ?> <?= PANEL_VERSION ?> © <?= PANEL_TEAM ?> 2022-2026<br><?= PANEL_AI_NOTE ?></div>
    </div></body></html>
    <?php exit;
}

/* ================= 已登录：处理动作 ================= */
recordStats();

if (isset($_GET['logout'])) { addLog('退出登录'); session_destroy(); header('Location: ' . basename(__FILE__)); exit; }

if (isset($_GET['restart'])) {
    if (function_exists('opcache_invalidate')) @opcache_invalidate(__FILE__, true);
    @clearstatcache(true, __FILE__);
    setFlash('success', '面板已重启（当前页面缓存已清除）');
    header('Location: ' . basename(__FILE__) . '?tab=' . ($_GET['tab'] ?? 'home')); exit;
}

/* 部署 */
if (isset($_POST['deploy']) && canUseAdvanced()) {
    $r = deployGit(trim($_POST['repo_url'] ?? ''), trim($_POST['target_dir'] ?? ''));
    if (isset($r['error'])) setFlash('error', $r['error']);
    else { addLog('一键部署', $_POST['repo_url']); setFlash('success', $r['message']); }
    header('Location: ' . basename(__FILE__) . '?tab=deploy'); exit;
}
if (isset($_GET['get_deploy_log'])) {
    header('Content-Type: text/plain');
    echo file_exists(DEPLOY_LOG_FILE) ? file_get_contents(DEPLOY_LOG_FILE) : '';
    exit;
}

/* 备忘录 */
if (isset($_POST['update_note']) && (isAdmin() || isMember())) {
    $note = mb_substr(trim($_POST['note_content'] ?? ''), 0, 100, 'UTF-8');
    file_put_contents(NOTE_FILE, $note);
    addLog('更新备忘录');
    setFlash('success', '备忘录已更新');
    header('Location: ' . basename(__FILE__) . '?tab=home'); exit;
}

/* 保存设置 */
if (isset($_POST['save_settings']) && isAdmin()) {
    $section = $_POST['settings_section'] ?? 'general';
    if ($section === 'general') {
        $settings['timezone'] = $_POST['timezone'] ?? $settings['timezone'];
        $settings['log_retention'] = max(1, (int)($_POST['log_retention'] ?? 30));
        $settings['stats_enabled'] = isset($_POST['stats_enabled']);
        $settings['storage_display'] = in_array($_POST['storage_display'] ?? '', ['ring', 'bar']) ? $_POST['storage_display'] : 'ring';
        $settings['code_highlight'] = isset($_POST['code_highlight']);
    } elseif ($section === 'theme') {
        $preset = $_POST['theme_preset'] ?? 'light_yellow';
        if ($preset === 'custom') {
            $settings['theme'] = 'custom';
            $settings['custom_theme'] = [
                'bg' => $_POST['custom_bg'] ?? '#ffffff',
                'text' => $_POST['custom_text'] ?? '#1e1e1e',
                'accent' => $_POST['custom_accent'] ?? '#f5c542'
            ];
        } else {
            $settings['theme'] = $preset;
            $settings['custom_theme'] = null;
        }
        $settings['border_radius'] = max(0, min(50, (int)($_POST['border_radius'] ?? 20)));
        if (isset($_POST['icon_library'])) $settings['icon_library'] = in_array($_POST['icon_library'], ['fa','bi','ti','emoji','symbol']) ? $_POST['icon_library'] : 'fa';
    } elseif ($section === 'database') {
        $settings['db'] = [
            'type' => $_POST['db_type'] ?? 'mysql',
            'host' => $_POST['db_host'] ?? 'localhost',
            'port' => $_POST['db_port'] ?? '3306',
            'dbname' => $_POST['db_name'] ?? '',
            'user' => $_POST['db_user'] ?? '',
            'pass' => $_POST['db_pass'] ?? '',
        ];
    } elseif ($section === 'nav') {
        $navOrder = json_decode($_POST['nav_order'] ?? '[]', true);
        $navHidden = json_decode($_POST['nav_hidden'] ?? '[]', true);
        if (is_array($navOrder)) $settings['nav_order'] = $navOrder;
        if (is_array($navHidden)) {
            $allowed = ['security','stats','nodes','database','deploy','terminal','logs'];
            $settings['nav_hidden'] = array_values(array_intersect($navHidden, $allowed));
        }
    }
    writeJson(SETTINGS_FILE, $settings);
    addLog('修改设置', '分区: ' . $section);
    setFlash('success', '设置已保存');
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=' . ($_POST['sub_tab'] ?? 'general')); exit;
}

/* 修改凭证 */
if (isset($_POST['change_credentials']) && isAdmin()) {
    $nu = trim($_POST['new_username'] ?? '');
    $np = trim($_POST['new_password'] ?? '');
    if ($nu !== '') file_put_contents(USERNAME_FILE, hashPassword($nu));
    if ($np !== '') file_put_contents(PASSWORD_FILE, hashPassword($np));
    addLog('修改面板凭证');
    setFlash('success', '凭证已更新');
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=security'); exit;
}

/* 协作账号 CRUD */
if (isset($_POST['collab_action']) && isAdmin()) {
    $action = $_POST['collab_action'];
    $list = getCollaborators();
    if ($action === 'add') {
        $dn = trim($_POST['display_name'] ?? '');
        $un = trim($_POST['username'] ?? '');
        $pw = trim($_POST['password'] ?? '');
        $role = in_array($_POST['role'] ?? '', ['viewer', 'member']) ? $_POST['role'] : 'viewer';
        if ($dn === '' || $un === '' || $pw === '') {
            setFlash('error', '请填写完整');
        } else {
            $dup = false;
            foreach ($list as $c) { if (verifyPassword($un, $c['username_hash'] ?? '')) { $dup = true; break; } }
            if ($dup) setFlash('error', '该用户名已存在');
            else {
                $list[] = [
                    'id' => bin2hex(random_bytes(8)),
                    'display_name' => $dn,
                    'username_hash' => hashPassword($un),
                    'password_hash' => hashPassword($pw),
                    'role' => $role,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                saveCollaborators($list);
                addLog('添加协作账号', $dn . ' (' . $role . ')');
                setFlash('success', '已添加协作账号');
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $list = array_values(array_filter($list, fn($c) => $c['id'] !== $id));
        saveCollaborators($list);
        addLog('删除协作账号', $id);
        setFlash('success', '已删除');
    } elseif ($action === 'update_role') {
        $id = $_POST['id'] ?? '';
        $role = in_array($_POST['role'] ?? '', ['viewer', 'member']) ? $_POST['role'] : 'viewer';
        foreach ($list as &$c) if ($c['id'] === $id) { $c['role'] = $role; break; }
        unset($c);
        saveCollaborators($list);
        setFlash('success', '等级已更新');
    }
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=collab'); exit;
}

/* API 操作 */
if (isset($_POST['api_generate']) && isAdmin()) {
    $newToken = generateApiToken(10);
    $apiSettings = readJson(API_SETTINGS_FILE, []);
    $apiSettings['enabled'] = true;
    $apiSettings['token_hash'] = hash('sha256', $newToken);
    $apiSettings['token_preview'] = substr($newToken, 0, 3) . '***' . substr($newToken, -3);
    $apiSettings['created_at'] = date('Y-m-d H:i:s');
    writeJson(API_SETTINGS_FILE, $apiSettings);
    $_SESSION['api_new_token'] = $newToken;
    addLog('生成API Token');
    setFlash('success', 'API Token 已生成，请立即复制保存（仅显示一次）');
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=api'); exit;
}
if (isset($_POST['api_toggle']) && isAdmin()) {
    $apiSettings = readJson(API_SETTINGS_FILE, []);
    $apiSettings['enabled'] = !empty($_POST['enabled']);
    writeJson(API_SETTINGS_FILE, $apiSettings);
    setFlash('success', $apiSettings['enabled'] ? 'API已启用' : 'API已禁用');
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=api'); exit;
}
if (isset($_POST['api_revoke']) && isAdmin()) {
    $apiSettings = readJson(API_SETTINGS_FILE, []);
    $apiSettings['enabled'] = false; $apiSettings['token_hash'] = ''; $apiSettings['token_preview'] = '';
    writeJson(API_SETTINGS_FILE, $apiSettings);
    addLog('撤销API');
    setFlash('success', 'API 已撤销');
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=api'); exit;
}

/* 节点操作 */
if (isset($_POST['node_action']) && canUseAdvanced()) {
    $na = $_POST['node_action'];
    $nodes = getNodes();
    if ($na === 'add') {
        $name = trim($_POST['name'] ?? '');
        $apiUrl = trim($_POST['api_url'] ?? '');
        $token = trim($_POST['token'] ?? '');
        if ($name === '' || $apiUrl === '' || $token === '') setFlash('error', '所有字段必填');
        else {
            $nodes[] = ['id'=>bin2hex(random_bytes(8)),'name'=>$name,'api_url'=>$apiUrl,'token'=>$token,'created_at'=>date('Y-m-d H:i:s')];
            saveNodes($nodes); addLog('添加节点', $name); setFlash('success', '节点已添加');
        }
        header('Location: ' . basename(__FILE__) . '?tab=nodes'); exit;
    }
    if ($na === 'delete') {
        $id = $_POST['id'] ?? '';
        $nodes = array_values(array_filter($nodes, fn($n) => $n['id'] !== $id));
        saveNodes($nodes); addLog('删除节点', $id); setFlash('success', '节点已删除');
        header('Location: ' . basename(__FILE__) . '?tab=nodes'); exit;
    }
}

if (isset($_GET['node_ajax']) && $isLoggedIn) {
    header('Content-Type: application/json; charset=utf-8');
    $nodeId = $_GET['node_ajax'];
    $nodes = getNodes();
    $node = null;
    foreach ($nodes as $n) if ($n['id'] === $nodeId) { $node = $n; break; }
    if (!$node) { echo json_encode(['ok' => false, 'msg' => '节点不存在']); exit; }
    if (($_GET['sub_action'] ?? '') === 'config') {
        echo json_encode(['ok' => true, 'data' => [
            'id' => $node['id'], 'name' => $node['name'],
            'api_url' => $node['api_url'], 'token' => $node['token'],
        ]], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['ok' => false, 'msg' => '未知操作']); exit;
}

/* 违禁词 */
if (isset($_GET['action']) && $_GET['action'] === 'censor' && canUseAdvanced()) {
    $c = censorBadWords();
    addLog('执行违禁词去除', "处理了 {$c} 个文件");
    setFlash('success', "扫描完成，共处理 {$c} 个文件");
    header('Location: ' . basename(__FILE__) . '?tab=security'); exit;
}

/* OpCache */
if (isset($_GET['action']) && $_GET['action'] === 'clear_opcache' && isAdmin()) {
    if (function_exists('opcache_reset')) { opcache_reset(); setFlash('success', 'OpCache 已清除'); }
    else setFlash('error', 'OpCache 未启用');
    header('Location: ' . basename(__FILE__) . '?tab=settings&sub=developer'); exit;
}

/* ================= 终端操作 ================= */
if (isset($_POST['term_action']) && canUseAdvanced()) {
    header('Content-Type: application/json');
    $ta = $_POST['term_action'];
    try {
        if ($ta === 'add_server') {
            $name = trim($_POST['name'] ?? '');
            $type = $_POST['type'] ?? 'local';
            if ($name === '') { echo json_encode(['ok'=>false,'msg'=>'名称不能为空']); exit; }
            $servers = getTerminalServers();
            $entry = ['id'=>bin2hex(random_bytes(6)),'name'=>$name,'type'=>in_array($type,['local','ssh'])?$type:'local','created_at'=>date('Y-m-d H:i:s')];
            if ($type === 'ssh') {
                $entry['host'] = trim($_POST['host'] ?? '');
                $entry['port'] = (int)($_POST['port'] ?? 22) ?: 22;
                $entry['user'] = trim($_POST['user'] ?? 'root');
                $entry['auth'] = $_POST['auth'] ?? 'key';
                if ($entry['auth'] === 'password') $entry['password'] = $_POST['password'] ?? '';
                else $entry['key_path'] = trim($_POST['key_path'] ?? '');
                if ($entry['host'] === '') { echo json_encode(['ok'=>false,'msg'=>'主机地址必填']); exit; }
            } else {
                $entry['cwd'] = trim($_POST['cwd'] ?? (getcwd() ?: '/'));
            }
            $servers[] = $entry;
            saveTerminalServers($servers);
            addLog('添加终端服务器', $name);
            echo json_encode(['ok'=>true,'msg'=>'已添加','id'=>$entry['id']]); exit;
        }
        if ($ta === 'delete_server') {
            $id = $_POST['id'] ?? '';
            $servers = array_values(array_filter(getTerminalServers(), fn($s) => $s['id'] !== $id));
            saveTerminalServers($servers);
            termKillSession($id);
            echo json_encode(['ok'=>true,'msg'=>'已删除']); exit;
        }
        if ($ta === 'connect') {
            $id = $_POST['id'] ?? '';
            if (!tmuxAvailable()) { echo json_encode(['ok'=>false,'msg'=>'服务器未安装 tmux']); exit; }
            $res = termEnsureSession($id);
            if (!$res[0]) { echo json_encode(['ok'=>false,'msg'=>$res[1]]); exit; }
            echo json_encode(['ok'=>true,'msg'=>'已连接','session'=>$res[2],'output'=>termCapture($res[2])]); exit;
        }
        if ($ta === 'send') {
            $id = $_POST['id'] ?? '';
            $command = $_POST['command'] ?? '';
            $sess = termSessionName($id);
            $res = termSend($sess, $command);
            echo json_encode(['ok'=>$res[0],'msg'=>$res[1]]); exit;
        }
        if ($ta === 'capture') {
            $id = $_POST['id'] ?? '';
            $sess = termSessionName($id);
            echo json_encode(['ok'=>true,'output'=>termCapture($sess)]); exit;
        }
        if ($ta === 'disconnect') {
            $id = $_POST['id'] ?? '';
            termKillSession($id);
            echo json_encode(['ok'=>true,'msg'=>'已断开']); exit;
        }
    } catch (Throwable $e) {
        echo json_encode(['ok'=>false,'msg'=>'异常: '.$e->getMessage()]); exit;
    }
    echo json_encode(['ok'=>false,'msg'=>'未知操作']); exit;
}

/* ================= 文件管理操作 ================= */
$fmJson = isset($_REQUEST['json']) && $_REQUEST['json'] == 1;

if (isset($_REQUEST['fm_action']) && $isLoggedIn) {
    $fm = $_REQUEST['fm_action'];
    $readOnlyFm = ['fetch_content', 'download', 'raw'];
    if (!canWriteFiles() && !in_array($fm, $readOnlyFm)) {
        $resp = ['ok' => false, 'msg' => '权限不足：当前账号（浏览）仅可查看'];
        if ($fmJson) { header('Content-Type: application/json'); echo json_encode($resp, JSON_UNESCAPED_UNICODE); exit; }
        setFlash('error', $resp['msg']);
        header('Location: ' . basename(__FILE__) . '?tab=files'); exit;
    }
    $path = $_REQUEST['path'] ?? '';
    $target = getSafePath($path);
    $resp = ['ok' => false, 'msg' => ''];

    if (!isset($_SESSION['clipboard'])) $_SESSION['clipboard'] = ['action' => null, 'path' => null];

    try {
        switch ($fm) {
            case 'fetch_content':
                if ($target && is_file($target)) { header('Content-Type: text/plain; charset=utf-8'); echo file_get_contents($target); exit; }
                http_response_code(404); echo 'File not found'; exit;
            case 'save_content':
                if ($target && is_file($target)) { file_put_contents($target, $_POST['content'] ?? ''); addLog('编辑文件', $path); $resp = ['ok' => true, 'msg' => '已保存']; }
                else $resp = ['ok' => false, 'msg' => '文件不存在'];
                break;
            case 'delete':
                if ($target && moveToTrash($target)) { addLog('移至回收站', $path); $resp = ['ok' => true, 'msg' => '已移至回收站']; }
                else $resp = ['ok' => false, 'msg' => '删除失败'];
                break;
            case 'download':
                if ($target && is_file($target)) {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . rawurlencode(basename($target)) . '"');
                    header('Content-Length: ' . filesize($target));
                    readfile($target); exit;
                }
                break;
            case 'raw':
                if ($target && is_file($target)) {
                    $ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
                    $mimes = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','bmp'=>'image/bmp','svg'=>'image/svg+xml','ico'=>'image/x-icon','mp4'=>'video/mp4','webm'=>'video/webm','ogv'=>'video/ogg','mov'=>'video/quicktime','mp3'=>'audio/mpeg','wav'=>'audio/wav','ogg'=>'audio/ogg','m4a'=>'audio/mp4','flac'=>'audio/flac','pdf'=>'application/pdf','txt'=>'text/plain; charset=utf-8'];
                    header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
                    readfile($target); exit;
                }
                break;
            case 'mkdir':
                $name = trim($_POST['name'] ?? '');
                if ($name && $target && is_dir($target)) {
                    $new = $target . '/' . basename($name);
                    if (!file_exists($new)) { @mkdir($new, 0755, true); addLog('新建文件夹', $path . '/' . $name); $resp = ['ok' => true, 'msg' => '文件夹已创建']; }
                    else $resp = ['ok' => false, 'msg' => '已存在'];
                } else $resp = ['ok' => false, 'msg' => '名称无效'];
                break;
            case 'newfile':
                $name = trim($_POST['name'] ?? '');
                if ($name && $target && is_dir($target)) {
                    $new = $target . '/' . basename($name);
                    if (!file_exists($new)) { file_put_contents($new, ''); addLog('新建文件', $path . '/' . $name); $resp = ['ok' => true, 'msg' => '文件已创建']; }
                    else $resp = ['ok' => false, 'msg' => '已存在'];
                } else $resp = ['ok' => false, 'msg' => '名称无效'];
                break;
            case 'rename':
                $newname = trim($_REQUEST['newname'] ?? '');
                if ($target && $newname !== '') {
                    $new = dirname($target) . '/' . basename($newname);
                    if (!file_exists($new)) { @rename($target, $new); addLog('重命名', $path . ' -> ' . $newname); $resp = ['ok' => true, 'msg' => '重命名成功']; }
                    else $resp = ['ok' => false, 'msg' => '目标已存在'];
                } else $resp = ['ok' => false, 'msg' => '参数无效'];
                break;
            case 'upload':
                if ($target && is_dir($target) && isset($_FILES['upload_file'])) {
                    $f = $_FILES['upload_file'];
                    $names = is_array($f['name']) ? $f['name'] : [$f['name']];
                    $tmps = is_array($f['tmp_name']) ? $f['tmp_name'] : [$f['tmp_name']];
                    $errs = is_array($f['error']) ? $f['error'] : [$f['error']];
                    $okCount = 0;
                    foreach ($names as $i => $n) {
                        if (($errs[$i] ?? 1) !== UPLOAD_ERR_OK) continue;
                        $dest = $target . '/' . basename($n);
                        if (file_exists($dest)) $dest = getUniquePath($dest);
                        if (@move_uploaded_file($tmps[$i], $dest)) $okCount++;
                    }
                    if ($okCount) { addLog('上传文件', $path . " ({$okCount} 个)"); $resp = ['ok' => true, 'msg' => "上传成功 {$okCount} 个文件"]; }
                    else $resp = ['ok' => false, 'msg' => '上传失败'];
                } else $resp = ['ok' => false, 'msg' => '参数无效'];
                break;
            case 'url_download':
                $url = trim($_POST['url'] ?? '');
                if ($target && is_dir($target)) {
                    list($ok, $msg) = urlDownload($url, $target);
                    if ($ok) { addLog('URL下载', $url); $resp = ['ok' => true, 'msg' => '下载成功: ' . $msg]; }
                    else $resp = ['ok' => false, 'msg' => $msg];
                } else $resp = ['ok' => false, 'msg' => '目标目录无效'];
                break;
            case 'copy':
                if ($target) { $_SESSION['clipboard'] = ['action' => 'copy', 'path' => $target]; $resp = ['ok' => true, 'msg' => '已复制']; }
                break;
            case 'cut':
                if ($target) { $_SESSION['clipboard'] = ['action' => 'cut', 'path' => $target]; $resp = ['ok' => true, 'msg' => '已剪切']; }
                break;
            case 'paste':
                $clip = $_SESSION['clipboard'] ?? null;
                if ($clip && $clip['path'] && file_exists($clip['path']) && $target && is_dir($target)) {
                    $src = $clip['path'];
                    $dest = $target . '/' . basename($src);
                    if (file_exists($dest)) $resp = ['ok' => false, 'msg' => '目标已存在'];
                    else {
                        if ($clip['action'] === 'copy') { is_dir($src) ? recurseCopy($src, $dest) : copy($src, $dest); $resp = ['ok' => true, 'msg' => '粘贴成功']; }
                        elseif ($clip['action'] === 'cut') { @rename($src, $dest); $_SESSION['clipboard'] = ['action' => null, 'path' => null]; $resp = ['ok' => true, 'msg' => '粘贴成功']; }
                    }
                } else $resp = ['ok' => false, 'msg' => '剪贴板无效'];
                break;
            case 'compress':
                if ($target) {
                    list($ok, $msg) = compressZip($target, $_POST['password'] ?? '', $_POST['format'] ?? 'zip');
                    if ($ok) { addLog('压缩', $path); $resp = ['ok' => true, 'msg' => '压缩成功: ' . $msg]; }
                    else $resp = ['ok' => false, 'msg' => '压缩失败: ' . $msg];
                }
                break;
            case 'extract':
                if ($target && preg_match('/\.zip$/i', $target)) {
                    list($ok, $msg) = extractZip($target, trim($_POST['target_name'] ?? ''), $_POST['password'] ?? '');
                    if ($ok) { addLog('解压', $path); $resp = ['ok' => true, 'msg' => $msg]; }
                    else $resp = ['ok' => false, 'msg' => '解压失败: ' . $msg];
                } else $resp = ['ok' => false, 'msg' => '仅支持ZIP格式'];
                break;
            case 'multi_delete':
                $paths = $_POST['paths'] ?? []; if (!is_array($paths)) $paths = [];
                $n = 0;
                foreach ($paths as $p) { $t = getSafePath($p); if ($t && moveToTrash($t)) $n++; }
                if ($n > 0) { addLog('批量删除', $n . ' 项'); $resp = ['ok' => true, 'msg' => "已将 {$n} 项移至回收站"]; }
                else $resp = ['ok' => false, 'msg' => '删除失败'];
                break;
            case 'multi_compress':
                $paths = $_POST['paths'] ?? []; if (!is_array($paths)) $paths = [];
                $destDir = getSafePath($_POST['target_path'] ?? '');
                if (!$destDir || !is_dir($destDir)) { $resp = ['ok' => false, 'msg' => '目标目录无效']; break; }
                $safe = [];
                foreach ($paths as $p) { $t = getSafePath($p); if ($t) $safe[] = $t; }
                if (!$safe) { $resp = ['ok' => false, 'msg' => '没有可压缩的内容']; break; }
                list($ok, $msg) = compressMultipleZip($safe, $destDir, $_POST['password'] ?? '');
                if ($ok) { addLog('批量压缩', count($safe) . ' 项'); $resp = ['ok' => true, 'msg' => '压缩成功: ' . $msg]; }
                else $resp = ['ok' => false, 'msg' => '压缩失败: ' . $msg];
                break;
            case 'multi_star':
                $paths = $_POST['paths'] ?? []; if (!is_array($paths)) $paths = [];
                $star = (string)($_POST['star'] ?? '1') === '1';
                $n = 0;
                foreach ($paths as $p) if (getSafePath($p)) { setFileMeta($p, ['star' => $star]); $n++; }
                $resp = ['ok' => $n > 0, 'msg' => $star ? "已星标 {$n} 项" : "已取消星标 {$n} 项"];
                break;
            case 'multi_copy':
                $paths = $_POST['paths'] ?? []; if (!is_array($paths)) $paths = [];
                $destDir = getSafePath($_POST['target_path'] ?? '');
                if (!$destDir || !is_dir($destDir)) { $resp = ['ok' => false, 'msg' => '目标目录无效']; break; }
                $n = 0;
                foreach ($paths as $p) {
                    $src = getSafePath($p);
                    if (!$src || !file_exists($src)) continue;
                    $dest = $destDir . '/' . basename($src);
                    if (file_exists($dest)) $dest = getUniquePath($dest);
                    if (is_dir($src)) { recurseCopy($src, $dest); $n++; }
                    elseif (@copy($src, $dest)) $n++;
                }
                $resp = ['ok' => $n > 0, 'msg' => "已复制 {$n} 项"];
                break;
            case 'multi_cut':
                $paths = $_POST['paths'] ?? []; if (!is_array($paths)) $paths = [];
                $destDir = getSafePath($_POST['target_path'] ?? '');
                if (!$destDir || !is_dir($destDir)) { $resp = ['ok' => false, 'msg' => '目标目录无效']; break; }
                $n = 0;
                foreach ($paths as $p) {
                    $src = getSafePath($p);
                    if (!$src || !file_exists($src)) continue;
                    if (dirname($src) === $destDir) continue;
                    $dest = $destDir . '/' . basename($src);
                    if (file_exists($dest)) $dest = getUniquePath($dest);
                    if (@rename($src, $dest)) $n++;
                }
                $resp = ['ok' => $n > 0, 'msg' => "已移动 {$n} 项"];
                break;
            case 'set_note':
                if ($target) { setFileMeta($path, ['note' => mb_substr($_POST['note'] ?? '', 0, 100, 'UTF-8')]); addLog('设置备注', $path); $resp = ['ok' => true, 'msg' => '备注已更新']; }
                break;
            case 'set_color':
                if ($target) { setFileMeta($path, ['color' => $_POST['color'] ?? '']); $resp = ['ok' => true, 'msg' => '标记已更新']; }
                break;
            case 'set_star':
                if ($target) {
                    $cur = getFileMeta($path);
                    setFileMeta($path, ['star' => empty($cur['star'])]);
                    $resp = ['ok' => true, 'msg' => '星标已更新', 'star' => !empty(getFileMeta($path)['star'])];
                }
                break;
            case 'restore_trash':
                $item = $_GET['item'] ?? '';
                if ($item && restoreFromTrash($item)) { addLog('恢复文件', $item); $resp = ['ok' => true, 'msg' => '已恢复']; }
                else $resp = ['ok' => false, 'msg' => '恢复失败'];
                break;
            case 'delete_trash':
                $item = $_GET['item'] ?? '';
                if ($item && permanentlyDelete($item)) { addLog('永久删除', $item); $resp = ['ok' => true, 'msg' => '已永久删除']; }
                break;
            case 'empty_trash':
                foreach (readJson(TRASH_META_FILE, []) as $it) {
                    $p = TRASH_DIR . '/' . $it['trash_name'];
                    if (file_exists($p)) is_dir($p) ? deleteDirectory($p) : @unlink($p);
                }
                writeJson(TRASH_META_FILE, []);
                addLog('清空回收站');
                $resp = ['ok' => true, 'msg' => '回收站已清空'];
                break;
            case 'unstar':
                if ($path) { setFileMeta($path, ['star' => false]); $resp = ['ok' => true, 'msg' => '已取消星标']; }
                break;
            default: $resp = ['ok' => false, 'msg' => '未知操作'];
        }
    } catch (Throwable $e) { $resp = ['ok' => false, 'msg' => '异常: ' . $e->getMessage()]; }

    if ($fmJson || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest')) {
        header('Content-Type: application/json');
        echo json_encode($resp, JSON_UNESCAPED_UNICODE);
        exit;
    }
    setFlash($resp['ok'] ? 'success' : 'error', $resp['msg'] ?? '');
    header('Location: ' . basename(__FILE__) . '?tab=files&path=' . urlencode(dirname($path))); exit;
}

/* 数据库查询 */
if (isset($_POST['db_query']) && isset($_POST['sql'])) {
    if (!canExecDb()) { setFlash('error', '权限不足：仅管理员可执行 SQL'); header('Location: '.basename(__FILE__).'?tab=database'); exit; }
    $cfg = getDbConfig();
    if (!$cfg) setFlash('error', '请先配置数据库连接');
    else {
        list($ok, $res) = testDbConnection($cfg);
        if (!$ok) setFlash('error', '数据库连接失败: ' . $res);
        else {
            list($ok2, $r) = executeSql($res, $_POST['sql']);
            if (!$ok2) setFlash('error', 'SQL执行失败: ' . $r);
            else { $_SESSION['db_result'] = $r; $_SESSION['db_sql'] = $_POST['sql']; setFlash('success', 'SQL执行成功'); }
        }
    }
    header('Location: ' . basename(__FILE__) . '?tab=database'); exit;
}

/* ================= 渲染 ================= */
$activeTab = $_GET['tab'] ?? 'home';
if (!canViewTab($activeTab)) {
    $candidates = ['files', 'stats', 'logs', 'database', 'home'];
    foreach ($candidates as $t) if (canViewTab($t)) { $activeTab = $t; break; }
    if (!canViewTab($activeTab)) $activeTab = 'files';
}
$subTab = $_GET['sub'] ?? 'general';
$flash = getFlash();
$ajax = isset($_GET['ajax']) && $_GET['ajax'] == 1;

function renderFileItem($file, $fullPath, $currentPath, $meta) {
    $p = ltrim($currentPath . '/' . $file, '/');
    $isDir = is_dir($fullPath . '/' . $file);
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $m = $meta[$p] ?? [];
    $note = $m['note'] ?? ''; $color = $m['color'] ?? ''; $star = !empty($m['star']);
    $mediaTypes = ['jpg'=>'image','jpeg'=>'image','png'=>'image','gif'=>'image','webp'=>'image','bmp'=>'image','svg'=>'image','ico'=>'image',
                   'mp4'=>'video','webm'=>'video','ogv'=>'video','mov'=>'video',
                   'mp3'=>'audio','wav'=>'audio','ogg'=>'audio','m4a'=>'audio','flac'=>'audio'];
    $media = $mediaTypes[$ext] ?? '';

    echo '<div class="file-item" data-path="' . htmlspecialchars($p) . '" data-isdir="' . ($isDir ? '1' : '0') . '" data-media="' . $media . '" data-ext="' . $ext . '">';
    echo '<span class="fname">';
    echo '<input type="checkbox" class="file-check" data-path="' . htmlspecialchars($p) . '" title="选择">';
    if ($color) echo '<i class="color-dot" style="background:var(--tag-' . $color . ')"></i>';
    if ($star) echo '<i class="star-on">' . icon('star') . '</i>';
    if ($isDir) echo icon('folder') . ' <a href="?tab=files&path=' . urlencode($p) . '" data-spa>' . htmlspecialchars($file) . '</a>';
    else echo icon('file') . ' <span class="fname-text">' . htmlspecialchars($file) . '</span>';
    if ($note) echo ' <span class="fnote" title="' . htmlspecialchars($note) . '">' . icon('note') . '</span>';
    echo '</span>';
    echo '<span class="file-actions">';
    if (!$isDir && $media) echo '<a href="#" class="btn mini act-preview" data-path="' . htmlspecialchars($p) . '" title="预览">' . icon('eye') . '</a>';
    if (!$isDir && in_array($ext, ['md','markdown'])) echo '<a href="#" class="btn mini act-md-preview" data-path="' . htmlspecialchars($p) . '" title="Markdown预览">' . icon('eye') . '</a>';
    if (!$isDir) echo '<a href="#" class="btn mini act-edit" data-path="' . htmlspecialchars($p) . '" title="编辑">' . icon('edit') . '</a>';
    echo '<a href="#" class="btn mini act-rename" data-path="' . htmlspecialchars($p) . '" title="重命名">' . icon('pen') . '</a>';
    echo '<a href="#" class="btn mini act-copy" data-path="' . htmlspecialchars($p) . '" title="复制">' . icon('copy') . '</a>';
    echo '<a href="#" class="btn mini act-cut" data-path="' . htmlspecialchars($p) . '" title="剪切">' . icon('cut') . '</a>';
    if (!$isDir) echo '<a href="?tab=files&fm_action=download&path=' . urlencode($p) . '" class="btn mini" title="下载">' . icon('download') . '</a>';
    echo '<a href="#" class="btn mini act-compress" data-path="' . htmlspecialchars($p) . '" title="压缩">' . icon('archive') . '</a>';
    if (!$isDir && $ext === 'zip') echo '<a href="#" class="btn mini act-extract" data-path="' . htmlspecialchars($p) . '" title="解压">' . icon('unzip') . '</a>';
    echo '<a href="#" class="btn mini act-tag" data-path="' . htmlspecialchars($p) . '" title="标记/备注">' . icon('tag') . '</a>';
    echo '<a href="#" class="btn mini act-delete" data-path="' . htmlspecialchars($p) . '" style="color:#e74c3c" title="删除">' . icon('trash') . '</a>';
    echo '</span></div>';
}

ob_start();
/* ---------- 首页 ---------- */
if ($activeTab === 'home'):
    $totalSpace = (int)file_get_contents(SPACE_TOTAL_FILE) * 1024 * 1024;
    $usedSpace = getDirectorySize(__DIR__);
    $percent = $totalSpace > 0 ? min(100, round(($usedSpace / $totalSpace) * 100, 1)) : 0;
    $note = file_get_contents(NOTE_FILE);
    $storageDisplay = $settings['storage_display'] ?? 'ring';
    $noteLen = mb_strlen($note, 'UTF-8');
?>
<div class="card">
    <h3><?= icon('database') ?> 储存空间</h3>
    <?php if ($storageDisplay === 'ring'):
        $r = 52; $c = 2 * M_PI * $r; $offset = $c * (1 - $percent / 100);
    ?>
    <div class="storage-ring-wrap">
        <div class="storage-ring">
            <svg viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="<?= $r ?>" class="ring-bg"></circle>
                <circle cx="60" cy="60" r="<?= $r ?>" class="ring-fill"
                    style="stroke-dasharray:<?= round($c,2) ?>;stroke-dashoffset:<?= round($offset,2) ?>"></circle>
            </svg>
            <div class="ring-text">
                <strong><?= $percent ?>%</strong>
                <small>已使用</small>
            </div>
        </div>
        <div class="ring-info">
            <div class="ring-line"><span>已用空间</span><b><?= formatSize($usedSpace) ?></b></div>
            <div class="ring-line"><span>总配额</span><b><?= formatSize($totalSpace) ?></b></div>
            <div class="ring-line"><span>剩余空间</span><b><?= formatSize(max(0, $totalSpace - $usedSpace)) ?></b></div>
        </div>
    </div>
    <?php else: ?>
    <div><?= formatSize($usedSpace) ?> / <?= formatSize($totalSpace) ?></div>
    <div class="progress-bar"><div class="progress-fill" style="width:<?= $percent ?>%"></div></div>
    <div style="display:flex;justify-content:space-between;margin-top:6px;">
        <span><?= $percent ?>% 已使用</span>
        <span>剩余 <?= formatSize(max(0, $totalSpace - $usedSpace)) ?></span>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3><?= icon('note') ?> 备忘录</h3>
    <form method="post">
        <textarea name="note_content" maxlength="100" rows="3" placeholder="最多 100 字" <?= !canWriteFiles() ? 'readonly' : '' ?>><?= htmlspecialchars($note) ?></textarea>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
            <small id="noteCounter" style="color:#888"><?= $noteLen ?>/100</small>
            <?php if (canWriteFiles()): ?><button type="submit" name="update_note" class="btn btn-accent"><?= icon('save') ?> 保存</button><?php endif; ?>
        </div>
    </form>
    <script>
    (function(){
        var ta = document.querySelector('textarea[name="note_content"]');
        var c = document.getElementById('noteCounter');
        if (ta && c) ta.addEventListener('input', function(){ c.textContent = ta.value.length + '/100'; });
    })();
    </script>
</div>

<div class="card ad-card">
    <h3><?= icon('rocket') ?> 推荐服务商</h3>
    <div class="ad-links">
        <a href="https://sadidc.com/aff/POLBAYNH" target="_blank" rel="noopener" class="ad-link">
            <span class="ad-text"><b>伤心的云服务器</b><small>稳定可靠，性价比高</small></span>
        </a>
        <a href="https://ycvps.com/" target="_blank" rel="noopener" class="ad-link">
            <span class="ad-text"><b>银钗互联</b><small>国内服务器，低延迟</small></span>
        </a>
    </div>
</div>

<?php /* ---------- 站点/节点 ---------- */
elseif ($activeTab === 'nodes'):
    $nodes = getNodes();
?>
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <h3 style="margin:0;"><?= icon('server') ?> 站点/节点</h3>
        <button class="btn btn-accent" onclick="openAddNodeModal()"><?= icon('plus') ?> 新增节点</button>
    </div>
    <?php if (empty($nodes)): ?>
        <p style="color:#888;margin-top:20px;">暂无节点，点击右上角按钮添加第一个节点。</p>
        <p style="color:#888;font-size:.85rem;margin-top:12px;">
            💡 在目标面板 → 设置 → API 中启用并生成 Token，然后在此处填写该面板的地址与 Token。
        </p>
    <?php else: ?>
        <div class="node-grid">
            <?php foreach ($nodes as $node): ?>
            <div class="node-card" id="node-card-<?= htmlspecialchars($node['id']) ?>">
                <div class="node-header">
                    <span class="node-name"><?= htmlspecialchars($node['name']) ?></span>
                    <span class="node-status checking" id="node-status-<?= htmlspecialchars($node['id']) ?>">检测中</span>
                </div>
                <div class="node-url"><?= htmlspecialchars($node['api_url']) ?></div>
                <div class="node-actions">
                    <button class="btn mini" onclick="testNode('<?= htmlspecialchars($node['id']) ?>')"><?= icon('refresh') ?> 测试</button>
                    <button class="btn mini" onclick="openNodeManage('<?= htmlspecialchars($node['id']) ?>', '<?= htmlspecialchars(addslashes($node['name'])) ?>')"><?= icon('cog') ?> 管理</button>
                    <form method="post" style="display:inline;" onsubmit="return confirm('确认删除节点 <?= htmlspecialchars(addslashes($node['name'])) ?>？')">
                        <input type="hidden" name="node_action" value="delete">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($node['id']) ?>">
                        <button type="submit" class="btn mini" style="color:#e74c3c;"><?= icon('trash') ?> 删除</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal" id="addNodeModal">
    <div class="modal-header"><span class="title">新增节点</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <form method="post">
        <input type="hidden" name="node_action" value="add">
        <div class="modal-body">
            <label>节点昵称</label>
            <input name="name" required placeholder="例如：海外节点1">
            <label>被控端 API 地址</label>
            <input name="api_url" required placeholder="https://example.com/panel.php">
            <label>Token</label>
            <input name="token" required placeholder="10位字母数字token" maxlength="20">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn modal-close-x">取消</button>
            <button type="submit" class="btn btn-accent"><?= icon('plus') ?> 添加</button>
        </div>
    </form>
</div>

<div class="modal" id="nodeManageModal" style="width:92vw;max-width:1100px;height:82vh;max-height:760px;">
    <div class="modal-header">
        <span class="title" id="nodeManageTitle">管理节点</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span>
    </div>
    <div style="display:flex;height:calc(100% - 52px);">
        <div class="node-tabs">
            <button class="node-tab active" data-tab="overview"><?= icon('info') ?> 总览</button>
            <button class="node-tab" data-tab="files"><?= icon('folder') ?> 文件</button>
            <button class="node-tab" data-tab="logs"><?= icon('history') ?> 日志</button>
            <button class="node-tab" data-tab="settings"><?= icon('cog') ?> 设置</button>
        </div>
        <div style="flex:1;padding:20px;overflow-y:auto;" id="nodePanel"></div>
    </div>
</div>

<div class="modal" id="nodeEditModal">
    <div class="modal-header"><span class="title" id="nodeEditTitle">编辑文件</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body">
        <textarea id="nodeEditContent" rows="18" style="font-family:monospace;font-size:.88rem;width:100%;"></textarea>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn modal-close-x">取消</button>
        <button type="button" class="btn btn-accent" id="nodeEditSaveBtn"><?= icon('save') ?> 保存</button>
    </div>
</div>

<script>
function testNode(id) {
    var el = document.getElementById('node-status-' + id);
    if (el) { el.className = 'node-status checking'; el.textContent = '检测中'; }
    fetch('?node_ajax=' + id + '&sub_action=config')
        .then(function(r){ return r.json(); })
        .then(function(cfg){
            if (!cfg.ok) throw new Error(cfg.msg || '获取配置失败');
            var base = cfg.data.api_url;
            var sep = base.indexOf('?') === -1 ? '?' : '&';
            var url = base + sep + 'api=1&action=ping&token=' + encodeURIComponent(cfg.data.token);
            return fetch(url, {cache:'no-store'}).then(function(r){ return r.json(); });
        })
        .then(function(d){
            var el = document.getElementById('node-status-' + id);
            if (!el) return;
            el.classList.remove('checking');
            if (d.ok) { el.classList.add('online'); el.textContent = '在线'; }
            else { el.classList.add('offline'); el.textContent = '离线'; el.title = d.msg || ''; }
        })
        .catch(function(err){
            var el = document.getElementById('node-status-' + id);
            if (el) { el.classList.remove('checking'); el.classList.add('offline'); el.textContent = '离线'; el.title = err.message || ''; }
        });
}
<?php if (!empty($nodes)): ?>
(function(){
    var nodes = <?= json_encode(array_map(fn($n) => ['id' => $n['id']], $nodes)) ?>;
    nodes.forEach(function(n){ testNode(n.id); });
})();
<?php endif; ?>
</script>

<?php /* ---------- 安全 ---------- */
elseif ($activeTab === 'security'): ?>
<div class="sub-tabs">
    <a href="?tab=security&sub=env" class="<?= $subTab=='env'?'active':'' ?>" data-spa>环境检测</a>
    <a href="?tab=security&sub=integrity" class="<?= $subTab=='integrity'?'active':'' ?>" data-spa>文件完整性</a>
    <a href="?tab=security&sub=phpconfig" class="<?= $subTab=='phpconfig'?'active':'' ?>" data-spa>PHP配置</a>
    <a href="?tab=security&sub=firewall" class="<?= $subTab=='firewall'?'active':'' ?>" data-spa>防火墙</a>
</div>
<?php if ($subTab === 'env' || $subTab === 'general'):
    $phpVer = phpversion();
    $phpOk = version_compare($phpVer, '7.4', '>=');
    $ssl = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $zipEnabled = class_exists('ZipArchive');
    $gitOk = false;
    if (function_exists('shell_exec')) { $g = @shell_exec('git --version 2>&1'); $gitOk = $g && stripos($g, 'git version') !== false; }
?>
<div class="card">
    <h3><?= icon('shield') ?> 环境检测</h3>
    <p><a href="?action=censor" class="btn" data-spa><?= icon('wrench') ?> 违禁词去除</a></p>
    <table style="margin-top:16px;">
        <tr><td>PHP 版本</td><td><?= $phpVer ?> <span class="badge <?= $phpOk?'ok':'bad' ?>"><?= $phpOk?'正常':'偏低' ?></span></td></tr>
        <tr><td>mbstring 扩展</td><td><?= extension_loaded('mbstring') ? '已加载' : '<span style="color:#e67e22">未加载（已使用纯PHP兼容实现）</span>' ?></td></tr>
        <tr><td>HTTPS</td><td><?= $ssl ? '已启用' : '未启用' ?></td></tr>
        <tr><td>Zip 扩展</td><td><?= $zipEnabled ? '已加载' : '未加载' ?></td></tr>
        <tr><td>Git</td><td><?= $gitOk ? '已安装' : '未安装' ?></td></tr>
        <tr><td>tmux</td><td><?= tmuxAvailable() ? '已安装' : '未安装' ?></td></tr>
        <tr><td>sshpass</td><td><?= termCommandAvailable('sshpass') ? '已安装' : '未安装' ?></td></tr>
    </table>
</div>
<?php endif; ?>
<?php if ($subTab === 'integrity'):
    $ig = getFileIntegrity();
?>
<div class="card">
    <h3><?= icon('shield') ?> 文件完整性校验</h3>
    <?php if ($ig['status'] === 'first_run'): ?>
        <p>首次运行，已建立文件哈希基线（共 <?= $ig['total'] ?> 个文件）。</p>
    <?php elseif ($ig['status'] === 'ok'): ?>
        <p style="color:#2e7d32;"><?= icon('check-circle') ?> 所有文件完整性良好（共 <?= $ig['total'] ?> 个文件）。</p>
    <?php else: ?>
        <p style="color:#c62828;"><?= icon('exclamation') ?> 发现 <?= count($ig['changed']) ?> 个文件发生变化：</p>
        <ul><?php foreach ($ig['changed'] as $f) echo '<li>' . htmlspecialchars($f) . '</li>'; ?></ul>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php if ($subTab === 'phpconfig'): ?>
<div class="card">
    <h3><?= icon('cog') ?> PHP 关键配置</h3>
    <table><tr><th>配置项</th><th>当前值</th></tr>
    <?php foreach (getPhpConfig() as $k => $v): ?>
        <tr><td><?= htmlspecialchars($k) ?></td><td><?= htmlspecialchars((string)$v) ?></td></tr>
    <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>
<?php if ($subTab === 'firewall'): ?>
<div class="card">
    <h3><?= icon('shield') ?> 防火墙简易检测</h3>
    <table><tr><th>端口</th><th>状态</th></tr>
    <?php foreach (['80','443','22','3306','5432'] as $port):
        $fp = @fsockopen($_SERVER['SERVER_ADDR'] ?? '127.0.0.1', $port, $en, $es, 1);
        if ($fp) fclose($fp);
    ?>
        <tr><td><?= $port ?></td><td><?= $fp ? '开放' : '关闭/超时' ?></td></tr>
    <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<?php /* ---------- 统计 ---------- */
elseif ($activeTab === 'stats'):
    $spaceData = readJson(STATS_SPACE_FILE, []);
    $visitData = readJson(STATS_VISIT_FILE, []);
    $usedSpace = getDirectorySize(__DIR__);
    $fileCount = 0; $dirCount = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $item) {
        if (strpos($item->getPathname(), ADMIN_DIR) !== false) continue;
        $item->isDir() ? $dirCount++ : $fileCount++;
    }
?>
<div class="sub-tabs">
    <a href="?tab=stats&sub=chart" class="<?= $subTab=='chart'?'active':'' ?>" data-spa>图表视图</a>
    <a href="?tab=stats&sub=table" class="<?= $subTab=='table'?'active':'' ?>" data-spa>表格视图</a>
</div>
<div class="card">
    <?php if ($subTab === 'chart' || $subTab === 'general'): ?>
    <div class="grid-2">
        <div><h4><?= icon('chart') ?> 空间使用趋势 (最近7天)</h4><canvas id="spaceChart" style="max-height:220px;"></canvas></div>
        <div><h4><?= icon('chart') ?> 访问次数 (最近7天)</h4><canvas id="visitChart" style="max-height:220px;"></canvas></div>
    </div>
    <div style="margin-top:20px;">
        <h4>其他统计</h4>
        <table>
            <tr><td>文件总数</td><td><?= $fileCount ?></td></tr>
            <tr><td>文件夹总数</td><td><?= $dirCount ?></td></tr>
            <tr><td>已用空间</td><td><?= formatSize($usedSpace) ?></td></tr>
        </table>
    </div>
    <script>
    (function(){
        var spaceData = <?= json_encode(array_slice($spaceData, -7, 7, true)) ?>;
        var visitData = <?= json_encode(array_slice($visitData, -7, 7, true)) ?>;
        var labels = Object.keys(spaceData);
        var sv = Object.values(spaceData).map(function(v){ return Math.round(v/1024/1024*100)/100; });
        var vv = Object.values(visitData);
        function draw(){
            var sc = document.getElementById('spaceChart'), vc = document.getElementById('visitChart');
            if (sc && window.Chart) new Chart(sc, {type:'line',data:{labels:labels,datasets:[{label:'空间 (MB)',data:sv,borderColor:'#f5c542',backgroundColor:'rgba(245,197,66,.15)',fill:true,tension:.35}]},options:{responsive:true,maintainAspectRatio:true}});
            if (vc && window.Chart) new Chart(vc, {type:'line',data:{labels:labels,datasets:[{label:'访问量',data:vv,borderColor:'#4caf50',backgroundColor:'rgba(76,175,80,.15)',fill:true,tension:.35}]},options:{responsive:true,maintainAspectRatio:true}});
        }
        if (window.Chart) { draw(); }
        else {
            var s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/chart.js';
            s.onload = draw;
            document.head.appendChild(s);
        }
    })();
    </script>
    <?php else: ?>
    <div class="grid-2">
        <div><h4>空间使用 (最近7天, MB)</h4>
        <table><tr><th>日期</th><th>大小</th></tr>
        <?php foreach (array_slice($spaceData, -7, 7, true) as $d => $v): ?>
            <tr><td><?= $d ?></td><td><?= round($v/1024/1024, 2) ?> MB</td></tr>
        <?php endforeach; ?>
        </table></div>
        <div><h4>访问次数 (最近7天)</h4>
        <table><tr><th>日期</th><th>访问量</th></tr>
        <?php foreach (array_slice($visitData, -7, 7, true) as $d => $v): ?>
            <tr><td><?= $d ?></td><td><?= $v ?> 次</td></tr>
        <?php endforeach; ?>
        </table></div>
    </div>
    <?php endif; ?>
</div>

<?php /* ---------- 数据库 ---------- */
elseif ($activeTab === 'database'):
    $dbConfig = getDbConfig();
    $connected = false; $pdo = null; $connErr = '';
    if ($dbConfig) {
        list($ok, $res) = testDbConnection($dbConfig);
        if ($ok) { $connected = true; $pdo = $res; } else $connErr = $res;
    }
    $result = $_SESSION['db_result'] ?? null;
    $lastSql = $_SESSION['db_sql'] ?? '';
    unset($_SESSION['db_result'], $_SESSION['db_sql']);
?>
<div class="card">
    <h3><?= icon('database') ?> 数据库连接状态</h3>
    <?php if (!$dbConfig): ?>
        <p>尚未配置数据库连接。<?= isAdmin() ? '请前往 <a href="?tab=settings&sub=database" data-spa>设置</a> 中配置。' : '' ?></p>
    <?php elseif ($connected): ?>
        <p style="color:#2e7d32;"><?= icon('check-circle') ?> 已成功连接到 <b><?= htmlspecialchars($dbConfig['type']) ?></b> 数据库
        （<?= htmlspecialchars($dbConfig['host']) ?>:<?= htmlspecialchars($dbConfig['port']) ?>/<?= htmlspecialchars($dbConfig['dbname']) ?>）</p>
    <?php else: ?>
        <p style="color:#c62828;"><?= icon('times-circle') ?> 连接失败：<?= htmlspecialchars($connErr) ?></p>
        <?php if (isAdmin()): ?><p><a href="?tab=settings&sub=database" class="btn" data-spa>前往设置</a></p><?php endif; ?>
    <?php endif; ?>
</div>
<?php if ($connected): ?>
<div class="card">
    <h3><?= icon('code') ?> SQL 查询执行器</h3>
    <?php if (!canExecDb()): ?>
        <p style="color:#888;">当前账号无 SQL 执行权限。</p>
    <?php else: ?>
    <form method="post">
        <textarea name="sql" rows="6" placeholder="输入SQL语句"><?= htmlspecialchars($lastSql) ?></textarea>
        <button type="submit" name="db_query" class="btn btn-accent" style="margin-top:12px;"><?= icon('play') ?> 执行</button>
    </form>
    <?php endif; ?>
    <?php if ($result !== null): ?>
        <hr style="margin:20px 0;border:none;border-top:1px solid var(--border);">
        <h4>查询结果</h4>
        <?php if (is_array($result) && !empty($result)): ?>
            <div class="db-result-table">
                <table><thead><tr>
                <?php foreach (array_keys($result[0]) as $col): ?><th><?= htmlspecialchars($col) ?></th><?php endforeach; ?>
                </tr></thead><tbody>
                <?php foreach ($result as $row): ?>
                    <tr><?php foreach ($row as $v): ?><td><?= htmlspecialchars((string)($v ?? 'NULL')) ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody></table>
                <p>共 <?= count($result) ?> 行</p>
            </div>
        <?php elseif (is_string($result)): ?>
            <p><?= htmlspecialchars($result) ?></p>
        <?php else: ?>
            <p>无结果返回</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php /* ---------- 部署 ---------- */
elseif ($activeTab === 'deploy'): ?>
<div class="card">
    <h3><?= icon('rocket') ?> 一键部署 (Git)</h3>
    <p>输入 Git 仓库 URL，选择目标目录（位于项目根目录下）。</p>
    <form method="post" id="deployForm">
        <label>仓库 URL</label>
        <input name="repo_url" placeholder="https://github.com/user/repo.git" required>
        <label>目标目录</label>
        <input name="target_dir" placeholder="myapp" required>
        <button type="submit" name="deploy" class="btn btn-accent" style="margin-top:12px;"><?= icon('cloud') ?> 开始部署</button>
    </form>
    <div id="deployProgress" style="display:none;">
        <div class="progress-bar"><div id="deployProgressFill" class="progress-fill" style="width:0%"></div></div>
        <div id="deployLog"></div>
    </div>
</div>
<script>
(function(){
    var f = document.getElementById('deployForm');
    if (!f) return;
    f.addEventListener('submit', function(e){
        e.preventDefault();
        var progressDiv = document.getElementById('deployProgress');
        var logDiv = document.getElementById('deployLog');
        var fill = document.getElementById('deployProgressFill');
        progressDiv.style.display = 'block';
        logDiv.textContent = ''; fill.style.width = '0%';
        fetch('?tab=deploy', {method:'POST', body:new FormData(f)});
        var lastLen = 0;
        var iv = setInterval(function(){
            fetch('?get_deploy_log=1').then(function(r){ return r.text(); }).then(function(t){
                if (t.length > lastLen) { logDiv.textContent += t.substring(lastLen); logDiv.scrollTop = logDiv.scrollHeight; lastLen = t.length; }
                fill.style.width = Math.min(100, Math.round(t.length/20)) + '%';
                if (t.indexOf('--- 完成') !== -1) { clearInterval(iv); fill.style.width = '100%'; }
            });
        }, 1200);
    });
})();
</script>

<?php /* ---------- 终端 ---------- */
elseif ($activeTab === 'terminal'):
    $termServers = getTerminalServers();
    $tmuxOk = tmuxAvailable();
?>
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <h3 style="margin:0;"><?= icon('terminal') ?> 服务器终端</h3>
        <button class="btn btn-accent" onclick="openAddTermServer()"><?= icon('plus') ?> 添加终端</button>
    </div>
    <?php if (!$tmuxOk): ?>
    <div class="flash flash-error" style="margin-top:16px;">
        ⚠️ 当前服务器未安装 <b>tmux</b>，终端功能不可用。
    </div>
    <?php endif; ?>
    <div class="term-server-list">
        <?php if (empty($termServers)): ?>
            <p style="color:#888;">暂无终端服务器。</p>
        <?php else: foreach ($termServers as $srv): ?>
            <div class="term-server-item" data-id="<?= htmlspecialchars($srv['id']) ?>">
                <div class="term-server-info">
                    <span class="term-server-icon"><?= $srv['type'] === 'ssh' ? '🔒' : '💻' ?></span>
                    <div>
                        <div class="term-server-name"><?= htmlspecialchars($srv['name']) ?></div>
                        <div class="term-server-detail">
                            <?php if ($srv['type'] === 'ssh'): ?>
                                <?= htmlspecialchars($srv['user']) ?>@<?= htmlspecialchars($srv['host']) ?>:<?= (int)$srv['port'] ?>
                            <?php else: ?>
                                本地 · <?= htmlspecialchars($srv['cwd'] ?? '/') ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="term-server-actions">
                    <button class="btn mini btn-accent" onclick="openTerminal('<?= htmlspecialchars($srv['id']) ?>', '<?= htmlspecialchars(addslashes($srv['name'])) ?>')" <?= !$tmuxOk?'disabled':'' ?>><?= icon('play') ?> 打开</button>
                    <button class="btn mini" onclick="deleteTermServer('<?= htmlspecialchars($srv['id']) ?>', '<?= htmlspecialchars(addslashes($srv['name'])) ?>')"><?= icon('trash') ?> 删除</button>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<div class="modal" id="addTermServerModal">
    <div class="modal-header"><span class="title">添加终端服务器</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <form id="addTermServerForm">
        <div class="modal-body">
            <label>名称</label>
            <input name="name" required placeholder="例如：我的服务器">
            <label>类型</label>
            <select name="type" id="termTypeSelect" onchange="toggleTermType()">
                <option value="local">本地终端</option>
                <option value="ssh">SSH 远程终端</option>
            </select>
            <div id="termLocalFields">
                <label>工作目录</label>
                <input name="cwd" value="<?= htmlspecialchars(getcwd() ?: '/') ?>" placeholder="/var/www">
            </div>
            <div id="termSshFields" style="display:none;">
                <label>主机地址</label>
                <input name="host" placeholder="1.2.3.4">
                <label>端口</label>
                <input name="port" type="number" value="22" min="1" max="65535">
                <label>用户名</label>
                <input name="user" value="root">
                <label>认证方式</label>
                <select name="auth" id="termAuthSelect" onchange="toggleTermAuth()">
                    <option value="key">SSH 密钥</option>
                    <option value="password">密码<?= termCommandAvailable('sshpass') ? '' : '（需安装 sshpass）' ?></option>
                </select>
                <div id="termKeyField">
                    <label>密钥文件路径</label>
                    <input name="key_path" placeholder="/root/.ssh/id_rsa">
                </div>
                <div id="termPasswordField" style="display:none;">
                    <label>密码</label>
                    <input name="password" type="password">
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn modal-close-x">取消</button>
            <button type="submit" class="btn btn-accent"><?= icon('plus') ?> 添加</button>
        </div>
    </form>
</div>

<div class="modal" id="terminalModal" style="width:92vw;max-width:1100px;height:82vh;max-height:760px;">
    <div class="modal-header">
        <span class="title" id="terminalTitle">终端</span>
        <span class="window-controls">
            <span id="termReconnect" title="重连" style="cursor:pointer;"><?= icon('refresh') ?></span>
            <span id="termDisconnect" title="断开" style="cursor:pointer;"><?= icon('power') ?></span>
            <span class="modal-close-x"><?= icon('times') ?></span>
        </span>
    </div>
    <div class="terminal-container">
        <pre class="terminal-output" id="terminalOutput"></pre>
        <div class="terminal-input-row">
            <span class="terminal-prompt">$</span>
            <input type="text" id="terminalInput" class="terminal-input" placeholder="输入命令，回车执行" autocomplete="off">
        </div>
        <div class="terminal-toolbar">
            <button class="btn mini" onclick="termSendSpecial('__CLEAR__')">清屏</button>
            <button class="btn mini" onclick="termSendSpecial('__CTRL_C__')">Ctrl+C</button>
            <span style="color:#888;font-size:.8rem;margin-left:auto;" id="termStatus">未连接</span>
        </div>
    </div>
</div>

<script>
var TERM_CURRENT_ID = '';
var TERM_POLL_INTERVAL = null;

function openAddTermServer() {
    document.getElementById('addTermServerForm').reset();
    toggleTermType();
    openModal('addTermServerModal');
}
function toggleTermType() {
    var t = document.getElementById('termTypeSelect').value;
    document.getElementById('termLocalFields').style.display = t === 'local' ? 'block' : 'none';
    document.getElementById('termSshFields').style.display = t === 'ssh' ? 'block' : 'none';
}
function toggleTermAuth() {
    var a = document.getElementById('termAuthSelect').value;
    document.getElementById('termKeyField').style.display = a === 'key' ? 'block' : 'none';
    document.getElementById('termPasswordField').style.display = a === 'password' ? 'block' : 'none';
}
document.getElementById('addTermServerForm').addEventListener('submit', function(e){
    e.preventDefault();
    var fd = new FormData(this);
    fd.append('term_action', 'add_server');
    fetch('?tab=terminal', {method:'POST', body: fd})
        .then(function(r){ return r.json(); })
        .then(function(d){
            if (d.ok) { alert(d.msg); closeModal('addTermServerModal'); loadTab('?tab=terminal'); }
            else alert(d.msg);
        });
});
function deleteTermServer(id, name) {
    if (!confirm('确认删除终端服务器 ' + name + '？')) return;
    var fd = new FormData();
    fd.append('term_action', 'delete_server');
    fd.append('id', id);
    fetch('?tab=terminal', {method:'POST', body: fd})
        .then(function(r){ return r.json(); })
        .then(function(d){ alert(d.msg); if (d.ok) loadTab('?tab=terminal'); });
}

function openTerminal(id, name) {
    TERM_CURRENT_ID = id;
    document.getElementById('terminalTitle').textContent = '终端: ' + name;
    document.getElementById('terminalOutput').textContent = '';
    document.getElementById('termStatus').textContent = '连接中...';
    openModal('terminalModal');
    var fd = new FormData();
    fd.append('term_action', 'connect');
    fd.append('id', id);
    fetch('?tab=terminal', {method:'POST', body: fd})
        .then(function(r){ return r.json(); })
        .then(function(d){
            if (!d.ok) {
                document.getElementById('terminalOutput').textContent = '连接失败: ' + d.msg;
                document.getElementById('termStatus').textContent = '连接失败';
                return;
            }
            document.getElementById('terminalOutput').textContent = d.output || '';
            document.getElementById('termStatus').textContent = '已连接';
            startTermPoll();
            document.getElementById('terminalInput').focus();
        });
}
function startTermPoll() {
    if (TERM_POLL_INTERVAL) clearInterval(TERM_POLL_INTERVAL);
    TERM_POLL_INTERVAL = setInterval(function(){
        if (!TERM_CURRENT_ID) return;
        var fd = new FormData();
        fd.append('term_action', 'capture');
        fd.append('id', TERM_CURRENT_ID);
        fetch('?tab=terminal', {method:'POST', body: fd})
            .then(function(r){ return r.json(); })
            .then(function(d){
                if (d.ok) {
                    var out = document.getElementById('terminalOutput');
                    out.textContent = d.output || '';
                    out.scrollTop = out.scrollHeight;
                }
            }).catch(function(){});
    }, 1200);
}
function stopTermPoll() {
    if (TERM_POLL_INTERVAL) { clearInterval(TERM_POLL_INTERVAL); TERM_POLL_INTERVAL = null; }
}
document.getElementById('termDisconnect').addEventListener('click', function(){
    if (!TERM_CURRENT_ID) return;
    var fd = new FormData();
    fd.append('term_action', 'disconnect');
    fd.append('id', TERM_CURRENT_ID);
    fetch('?tab=terminal', {method:'POST', body: fd});
    stopTermPoll();
    document.getElementById('termStatus').textContent = '已断开';
    closeModal('terminalModal');
    TERM_CURRENT_ID = '';
});
document.getElementById('termReconnect').addEventListener('click', function(){
    if (!TERM_CURRENT_ID) return;
    var id = TERM_CURRENT_ID;
    var name = document.getElementById('terminalTitle').textContent.replace('终端: ', '');
    stopTermPoll();
    openTerminal(id, name);
});
document.getElementById('terminalInput').addEventListener('keydown', function(e){
    if (e.key === 'Enter') {
        e.preventDefault();
        var cmd = this.value;
        this.value = '';
        termSendCommand(cmd);
    }
});
function termSendCommand(cmd) {
    if (!TERM_CURRENT_ID || !cmd) return;
    var fd = new FormData();
    fd.append('term_action', 'send');
    fd.append('id', TERM_CURRENT_ID);
    fd.append('command', cmd);
    fetch('?tab=terminal', {method:'POST', body: fd}).then(function(r){ return r.json(); });
}
function termSendSpecial(cmd) {
    if (!TERM_CURRENT_ID) return;
    termSendCommand(cmd);
}
</script>

<?php /* ---------- 文件管理 ---------- */
elseif ($activeTab === 'files'):
    $showTrash = isset($_GET['trash']) && $_GET['trash'] == 1;
    $showStar = isset($_GET['starred']) && $_GET['starred'] == 1;
?>
<?php if ($showTrash):
    $trashMeta = readJson(TRASH_META_FILE, []);
?>
<div class="card">
    <div class="path-nav">
        <a href="?tab=files" data-spa><?= icon('folder-open') ?> 返回文件管理</a>
        <span class="sep">|</span>
        <span><?= icon('trash') ?> 回收站</span>
        <a href="?tab=files&starred=1" class="btn" style="margin-left:12px;" data-spa><?= icon('star') ?> 星标文件</a>
        <?php if (canWriteFiles()): ?>
        <a href="#" class="btn" style="margin-left:12px;color:#e74c3c;" id="emptyTrashBtn"><?= icon('fire') ?> 清空回收站</a>
        <?php endif; ?>
    </div>
    <div class="file-list">
        <?php if (empty($trashMeta)) echo '<p style="color:#888;">回收站为空</p>'; ?>
        <?php foreach ($trashMeta as $item): ?>
        <div class="file-item">
            <span><?= icon('trash') ?> <?= htmlspecialchars(basename($item['original_path'])) ?>
                <small style="color:#888;">（删除于 <?= $item['deleted_at'] ?>）</small></span>
            <span class="file-actions">
                <?php if (canWriteFiles()): ?>
                <a href="#" class="btn mini act-restore" data-item="<?= htmlspecialchars($item['trash_name']) ?>"><?= icon('undo') ?> 恢复</a>
                <a href="#" class="btn mini act-del-trash" data-item="<?= htmlspecialchars($item['trash_name']) ?>" style="color:#e74c3c;"><?= icon('times') ?> 永久删除</a>
                <?php endif; ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
(function(){
    var empty = document.getElementById('emptyTrashBtn');
    if (empty) empty.addEventListener('click', function(e){
        e.preventDefault();
        if (!confirm('清空回收站？不可恢复')) return;
        fetch('?tab=files&fm_action=empty_trash&json=1').then(function(r){return r.json();}).then(function(d){ alert(d.msg); loadTab('?tab=files&trash=1'); });
    });
    document.querySelectorAll('.act-restore').forEach(function(el){
        el.addEventListener('click', function(e){
            e.preventDefault();
            fetch('?tab=files&trash=1&fm_action=restore_trash&item=' + encodeURIComponent(el.dataset.item) + '&json=1')
            .then(function(r){return r.json();}).then(function(d){ alert(d.msg); loadTab('?tab=files&trash=1'); });
        });
    });
    document.querySelectorAll('.act-del-trash').forEach(function(el){
        el.addEventListener('click', function(e){
            e.preventDefault();
            if (!confirm('永久删除？不可恢复')) return;
            fetch('?tab=files&trash=1&fm_action=delete_trash&item=' + encodeURIComponent(el.dataset.item) + '&json=1')
            .then(function(r){return r.json();}).then(function(d){ alert(d.msg); loadTab('?tab=files&trash=1'); });
        });
    });
})();
</script>

<?php elseif ($showStar):
    $starred = getAllStarred();
?>
<div class="card">
    <div class="path-nav">
        <a href="?tab=files" data-spa><?= icon('folder-open') ?> 返回文件管理</a>
        <span class="sep">|</span>
        <span><?= icon('star') ?> 星标文件</span>
        <a href="?tab=files&trash=1" class="btn" style="margin-left:12px;" data-spa><?= icon('trash') ?> 回收站</a>
    </div>
    <div class="file-list">
        <?php if (empty($starred)) echo '<p style="color:#888;">暂无星标文件</p>'; ?>
        <?php foreach ($starred as $relPath => $m):
            $full = __DIR__ . '/' . ltrim($relPath, '/');
            if (!file_exists($full)) continue;
            $isDir = is_dir($full);
        ?>
        <div class="file-item">
            <span><?= icon($isDir ? 'folder' : 'file') ?>
                <?php if ($isDir): ?>
                    <a href="?tab=files&path=<?= urlencode($relPath) ?>" data-spa><?= htmlspecialchars(basename($relPath)) ?></a>
                <?php else: ?>
                    <?= htmlspecialchars(basename($relPath)) ?>
                <?php endif; ?>
                <small style="color:#888;">（<?= htmlspecialchars($relPath) ?>）</small>
            </span>
            <span class="file-actions">
                <?php if (!$isDir): ?>
                <a href="#" class="btn mini act-preview" data-path="<?= htmlspecialchars($relPath) ?>"><?= icon('eye') ?></a>
                <a href="#" class="btn mini act-edit" data-path="<?= htmlspecialchars($relPath) ?>"><?= icon('edit') ?></a>
                <?php endif; ?>
                <a href="#" class="btn mini act-unstar" data-path="<?= htmlspecialchars($relPath) ?>" style="color:#f39c12;"><?= icon('star') ?> 取消星标</a>
            </span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
(function(){
    document.querySelectorAll('.act-unstar').forEach(function(el){
        el.addEventListener('click', function(e){
            e.preventDefault();
            fetch('?tab=files&fm_action=unstar&json=1', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'path=' + encodeURIComponent(el.dataset.path)})
            .then(function(r){return r.json();}).then(function(){ loadTab('?tab=files&starred=1'); });
        });
    });
    bindFileActions();
})();
</script>

<?php else:
    $currentPath = $_GET['path'] ?? '';
    $fullPath = getSafePath($currentPath);
    if (!$fullPath || !is_dir($fullPath)) { $fullPath = __DIR__; $currentPath = ''; }
    $files = array_diff(scandir($fullPath), ['.', '..']);
    $files = array_values(array_filter($files, function($f) use ($fullPath) {
        $full = $fullPath . '/' . $f;
        if (strpos($full, ADMIN_DIR) !== false) return false;
        if ($full === __FILE__) return false;
        return true;
    }));
    sort($files, SORT_NATURAL | SORT_FLAG_CASE);
    $breadcrumbs = [];
    if ($currentPath) {
        $cum = '';
        foreach (explode('/', trim($currentPath, '/')) as $part) {
            $cum .= '/' . $part;
            $breadcrumbs[] = ['name' => $part, 'path' => $cum];
        }
    }
    $clip = $_SESSION['clipboard'] ?? ['action' => null, 'path' => null];
    $clipInfo = $clip['action'] ? $clip['action'] . ': ' . basename($clip['path']) : '';
    $metaAll = getFileMeta();
?>
<div class="file-tabs" id="fileTabs"></div>
<div class="card">
    <div class="path-nav">
        <a href="?tab=files" data-spa><?= icon('home') ?> 根目录</a>
        <?php foreach ($breadcrumbs as $bc): ?> / <a href="?tab=files&path=<?= urlencode($bc['path']) ?>" data-spa><?= htmlspecialchars($bc['name']) ?></a><?php endforeach; ?>
        <span style="margin-left:16px;">
            <a href="?tab=files&trash=1" class="btn" data-spa><?= icon('trash') ?> 回收站</a>
            <a href="?tab=files&starred=1" class="btn" data-spa><?= icon('star') ?> 星标文件</a>
        </span>
    </div>

    <div class="toolbar">
        <?php if (canWriteFiles()): ?>
        <div class="dropdown" id="newDropdown">
            <button class="btn btn-accent" id="newBtn"><?= icon('plus') ?> 新建/上传 <?= icon('chevron-down') ?></button>
            <div class="dropdown-menu">
                <a href="#" data-action="newfile"><?= icon('file-plus') ?> 新建文件</a>
                <a href="#" data-action="newfolder"><?= icon('folder-plus') ?> 新建文件夹</a>
                <a href="#" data-action="upload"><?= icon('upload') ?> 上传文件</a>
                <a href="#" data-action="urldownload"><?= icon('cloud') ?> URL 下载文件</a>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($clipInfo && canWriteFiles()): ?>
            <span class="btn" style="background:var(--accent);color:#000;"><?= icon('paste') ?> <?= htmlspecialchars($clipInfo) ?></span>
            <button class="btn" id="pasteBtn"><?= icon('paste') ?> 粘贴</button>
        <?php endif; ?>
        <?php if (canWriteFiles()): ?>
        <span class="sel-tools">
            <label class="checkbox-line" style="margin:0;"><input type="checkbox" id="selectAllFiles"> 全选</label>
            <span id="selCount" style="color:#888;font-size:.85rem;"></span>
            <button type="button" class="btn batch-btn" id="batchStarBtn"><?= icon('star') ?> 星标</button>
            <button type="button" class="btn batch-btn" id="batchCompressBtn"><?= icon('archive') ?> 压缩</button>
            <button type="button" class="btn batch-btn" id="batchDeleteBtn" style="color:#e74c3c;"><?= icon('trash') ?> 删除</button>
        </span>
        <?php endif; ?>
        <div class="file-actions-dropdown" id="fileActionsDropdown">
            <button class="btn btn-accent" id="fileActionsBtn"><?= icon('list') ?> 操作 <?= icon('chevron-down') ?></button>
            <div class="dropdown-menu" id="fileActionsMenu">
                <a href="#" data-fa="edit"><?= icon('edit') ?> 编辑选中</a>
                <a href="#" data-fa="download"><?= icon('download') ?> 下载选中</a>
                <a href="#" data-fa="rename"><?= icon('pen') ?> 重命名</a>
                <a href="#" data-fa="copy"><?= icon('copy') ?> 复制</a>
                <a href="#" data-fa="cut"><?= icon('cut') ?> 剪切</a>
                <a href="#" data-fa="compress"><?= icon('archive') ?> 压缩选中</a>
                <a href="#" data-fa="delete" style="color:#e74c3c;"><?= icon('trash') ?> 删除选中</a>
            </div>
        </div>
    </div>

    <div class="file-list" id="fileListContainer">
        <?php if (empty($files)): ?>
            <p style="color:#888;padding:20px 0;">空目录</p>
        <?php else:
            foreach ($files as $f) renderFileItem($f, $fullPath, $currentPath, $metaAll);
        endif; ?>
    </div>
</div>

<div class="context-menu" id="contextMenu">
    <a href="#" id="ctxPreview"><?= icon('eye') ?> 预览</a>
    <a href="#" id="ctxEdit"><?= icon('edit') ?> 编辑</a>
    <a href="#" id="ctxRename"><?= icon('pen') ?> 重命名</a>
    <a href="#" id="ctxDownload"><?= icon('download') ?> 下载</a>
    <a href="#" id="ctxDelete"><?= icon('trash') ?> 删除</a>
    <hr>
    <a href="#" id="ctxCopy"><?= icon('copy') ?> 复制</a>
    <a href="#" id="ctxCut"><?= icon('cut') ?> 剪切</a>
    <a href="#" id="ctxPaste"><?= icon('paste') ?> 粘贴</a>
    <hr>
    <a href="#" id="ctxCompress"><?= icon('archive') ?> 压缩</a>
    <a href="#" id="ctxExtract"><?= icon('unzip') ?> 解压</a>
    <hr>
    <a href="#" id="ctxStar"><?= icon('star') ?> 星标/取消</a>
    <a href="#" id="ctxColor"><?= icon('tag') ?> 颜色标记</a>
    <a href="#" id="ctxNote"><?= icon('note') ?> 备注</a>
    <hr>
    <a href="#" id="ctxSelectAll"><?= icon('check-square') ?> 全选</a>
    <a href="#" id="ctxClearSel"><?= icon('square') ?> 取消选择</a>
</div>

<script>
var CURRENT_PATH = <?= json_encode($currentPath) ?>;
var FILE_META = <?= json_encode($metaAll) ?>;
var CAN_WRITE = <?= canWriteFiles() ? 'true' : 'false' ?>;

function getSelectedPaths() {
    return Array.prototype.slice.call(document.querySelectorAll('#fileListContainer .file-check:checked')).map(function(c){ return c.dataset.path; });
}
function updateSelUI() {
    var boxes = document.querySelectorAll('#fileListContainer .file-check');
    var n = document.querySelectorAll('#fileListContainer .file-check:checked').length;
    var c = document.getElementById('selCount');
    if (c) c.textContent = n ? ('已选 ' + n + ' 项') : '';
    var all = document.getElementById('selectAllFiles');
    if (all) { all.checked = boxes.length > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    document.querySelectorAll('.batch-btn').forEach(function(b){
        b.disabled = n === 0;
        b.style.opacity = n === 0 ? '.5' : '1';
        b.style.cursor = n === 0 ? 'not-allowed' : 'pointer';
    });
}
function clearSelection() {
    document.querySelectorAll('#fileListContainer .file-check').forEach(function(c){ c.checked = false; });
    updateSelUI();
}
function fmPostMulti(action, paths, data, cb) {
    var body = paths.map(function(p){ return 'paths[]=' + encodeURIComponent(p); }).join('&');
    for (var k in data) body += '&' + k + '=' + encodeURIComponent(data[k]);
    fetch('?tab=files&fm_action=' + action + '&json=1', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body})
        .then(function(r){ return r.json(); }).then(function(d){ if (cb) cb(d); })
        .catch(function(e){ alert('请求失败: ' + e.message); });
}
function bindFileActions() {
    document.querySelectorAll('.act-preview').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); openMediaPreview(el.dataset.path); });
    });
    document.querySelectorAll('.act-md-preview').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){
            e.preventDefault();
            fetch('?tab=files&fm_action=fetch_content&path=' + encodeURIComponent(el.dataset.path))
                .then(function(r){ return r.text(); })
                .then(function(content){
                    document.getElementById('mediaTitle').textContent = 'Markdown 预览: ' + el.dataset.path.split('/').pop();
                    document.getElementById('mediaBody').innerHTML = '<div class="md-preview-content" style="text-align:left;max-height:70vh;overflow:auto;">' + renderMarkdown(content) + '</div>';
                    openModal('mediaModal');
                });
        });
    });
    document.querySelectorAll('.act-edit').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); openEditorModal(el.dataset.path); });
    });
    document.querySelectorAll('.act-rename').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){
            e.preventDefault();
            var n = prompt('新名称:', el.dataset.path.split('/').pop());
            if (!n) return;
            fmPost('rename', el.dataset.path, {newname: n}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
        });
    });
    document.querySelectorAll('.act-copy').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); fmPost('copy', el.dataset.path, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); });
    });
    document.querySelectorAll('.act-cut').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); fmPost('cut', el.dataset.path, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); });
    });
    document.querySelectorAll('.act-delete').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){
            e.preventDefault();
            if (!confirm('确定删除（移至回收站）？')) return;
            fmPost('delete', el.dataset.path, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
        });
    });
    document.querySelectorAll('.act-compress').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); openCompressModal(el.dataset.path); });
    });
    document.querySelectorAll('.act-extract').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); openExtractModal(el.dataset.path); });
    });
    document.querySelectorAll('.act-tag').forEach(function(el){
        if (el.dataset.bound) return; el.dataset.bound = 1;
        el.addEventListener('click', function(e){ e.preventDefault(); openTagModal(el.dataset.path); });
    });
    var selAll = document.getElementById('selectAllFiles');
    if (selAll && !selAll.dataset.bound) {
        selAll.dataset.bound = 1;
        selAll.addEventListener('change', function(){
            document.querySelectorAll('#fileListContainer .file-check').forEach(function(c){ c.checked = selAll.checked; });
            updateSelUI();
        });
    }
    if (typeof updateFileTabs === 'function') updateFileTabs(CURRENT_PATH);
    updateSelUI();
}
function fmPost(action, path, data, cb) {
    var body = 'path=' + encodeURIComponent(path);
    for (var k in data) body += '&' + k + '=' + encodeURIComponent(data[k]);
    fetch('?tab=files&fm_action=' + action + '&json=1', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body})
        .then(function(r){ return r.json(); }).then(function(d){ if (cb) cb(d); })
        .catch(function(e){ alert('请求失败: ' + e.message); });
}
function updateFileTabs(cur) {
    var cont = document.getElementById('fileTabs');
    if (!cont) return;
    var tabs = [];
    try { tabs = JSON.parse(sessionStorage.getItem('mgoFT') || '[]'); } catch(e){ tabs = []; }
    var key = cur || '';
    if (!tabs.some(function(t){ return t.path === key; })) tabs.push({path: key, name: key ? key.split('/').pop() : '根目录'});
    if (tabs.length > 10) tabs = tabs.slice(-10);
    sessionStorage.setItem('mgoFT', JSON.stringify(tabs));
    cont.innerHTML = '';
    tabs.forEach(function(t){
        var d = document.createElement('div');
        d.className = 'file-tab' + (t.path === key ? ' active' : '');
        d.innerHTML = '<span class="ft-name">' + (t.path ? '📁 ' : '🏠 ') + escapeHtml(t.name) + '</span><span class="ft-close">×</span>';
        d.addEventListener('click', function(e){
            if (e.target.classList.contains('ft-close')) {
                e.stopPropagation();
                var arr = tabs.filter(function(x){ return x.path !== t.path; });
                sessionStorage.setItem('mgoFT', JSON.stringify(arr));
                if (t.path === key) loadTab('?tab=files' + (arr.length ? '&path=' + encodeURIComponent(arr[arr.length-1].path) : ''));
                else updateFileTabs(cur);
                return;
            }
            if (t.path !== key) loadTab('?tab=files' + (t.path ? '&path=' + encodeURIComponent(t.path) : ''));
        });
        cont.appendChild(d);
    });
}

(function(){
    var btn = document.getElementById('newBtn');
    var dd = document.getElementById('newDropdown');
    if (!btn || !dd) return;
    var open = false;
    btn.addEventListener('click', function(e){ e.stopPropagation(); open = !open; dd.classList.toggle('open', open); });
    document.addEventListener('click', function(){ open = false; dd.classList.remove('open'); });
    dd.querySelectorAll('.dropdown-menu a').forEach(function(a){
        a.addEventListener('click', function(e){
            e.preventDefault();
            var act = a.dataset.action;
            if (act === 'newfile') inlineNew('file');
            else if (act === 'newfolder') inlineNew('dir');
            else if (act === 'upload') openUploadModal();
            else if (act === 'urldownload') openUrlModal();
        });
    });
})();

(function(){
    var dd = document.getElementById('fileActionsDropdown');
    if (!dd) return;
    var btn = document.getElementById('fileActionsBtn');
    var menu = dd.querySelector('.dropdown-menu');
    btn.addEventListener('click', function(e){
        e.stopPropagation();
        dd.classList.toggle('open');
        menu.style.display = dd.classList.contains('open') ? 'block' : 'none';
    });
    document.addEventListener('click', function(){ dd.classList.remove('open'); if (menu) menu.style.display = 'none'; });
    menu.addEventListener('click', function(e){
        var a = e.target.closest('a[data-fa]'); if (!a) return;
        e.preventDefault();
        var action = a.dataset.fa;
        var sel = getSelectedPaths();
        if (!sel.length) { alert('请先勾选文件'); return; }
        if (!CAN_WRITE && ['edit','rename','copy','cut','compress','delete'].indexOf(action) !== -1) { alert('权限不足'); return; }
        if (sel.length === 1) {
            var p = sel[0];
            if (action === 'edit') return openEditorModal(p);
            if (action === 'download') return location.href = '?tab=files&fm_action=download&path=' + encodeURIComponent(p);
            if (action === 'rename') { var n = prompt('新名称:', p.split('/').pop()); if (n) fmPost('rename', p, {newname:n}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); return; }
            if (action === 'copy') return fmPost('copy', p, {}, function(){ loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
            if (action === 'cut') return fmPost('cut', p, {}, function(){ loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
            if (action === 'compress') return openCompressModal(p);
            if (action === 'delete') { if (!confirm('删除？')) return; fmPost('delete', p, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); return; }
        } else {
            if (action === 'delete') { if (!confirm('删除 ' + sel.length + ' 项？')) return; fmPostMulti('multi_delete', sel, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); }
            else if (action === 'compress') { var pw = prompt('压缩密码（可留空）:', ''); if (pw === null) return; fmPostMulti('multi_compress', sel, {password:pw, target_path:CURRENT_PATH || ''}, function(d){ alert(d.msg); if (d.ok) loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); }
            else alert('该操作仅支持单个文件');
        }
        dd.classList.remove('open'); menu.style.display = 'none';
    });
})();

function inlineNew(kind) {
    var list = document.getElementById('fileListContainer');
    if (!list || document.getElementById('inlineNewRow')) return;
    var row = document.createElement('div');
    row.className = 'file-item inline-new';
    row.id = 'inlineNewRow';
    var iconHtml = kind === 'dir' ? '📁' : '📄';
    row.innerHTML = iconHtml + ' <input type="text" class="inline-input" placeholder="' + (kind === 'dir' ? '新文件夹名' : '新文件名') + '">';
    list.insertBefore(row, list.firstChild);
    var input = row.querySelector('input');
    input.focus();
    function commit() {
        var name = input.value.trim();
        if (!name) { row.remove(); return; }
        fmPost(kind === 'dir' ? 'mkdir' : 'newfile', CURRENT_PATH, {name: name}, function(d){
            if (d.ok) loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH));
            else { alert(d.msg); row.remove(); }
        });
    }
    input.addEventListener('keydown', function(e){
        if (e.key === 'Enter') commit();
        if (e.key === 'Escape') row.remove();
    });
    input.addEventListener('blur', function(){ setTimeout(commit, 120); });
}

var pasteBtn = document.getElementById('pasteBtn');
if (pasteBtn) pasteBtn.addEventListener('click', function(){
    fmPost('paste', CURRENT_PATH, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
});

document.addEventListener('change', function(e){
    if (e.target && e.target.classList && e.target.classList.contains('file-check')) updateSelUI();
});

document.addEventListener('click', function(e){
    var bDel = e.target.closest('#batchDeleteBtn');
    if (bDel) {
        var sel = getSelectedPaths();
        if (!sel.length) return;
        if (!confirm('将选中的 ' + sel.length + ' 项移至回收站？')) return;
        fmPostMulti('multi_delete', sel, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH || '')); });
        return;
    }
    var bZip = e.target.closest('#batchCompressBtn');
    if (bZip) {
        var sel2 = getSelectedPaths();
        if (!sel2.length) return;
        var pw = prompt('压缩包密码（留空不加密）：', '');
        if (pw === null) return;
        fmPostMulti('multi_compress', sel2, {password: pw, target_path: CURRENT_PATH || ''}, function(d){ alert(d.msg); if (d.ok) loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH || '')); });
        return;
    }
    var bStar = e.target.closest('#batchStarBtn');
    if (bStar) {
        var sel3 = getSelectedPaths();
        if (!sel3.length) return;
        var allStar = sel3.every(function(p){ var m = FILE_META[p]; return m && m.star; });
        fmPostMulti('multi_star', sel3, {star: allStar ? '0' : '1'}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH || '')); });
        return;
    }
});

(function(){
    var menu = document.getElementById('contextMenu');
    var container = document.getElementById('fileListContainer');
    if (!menu || !container) return;
    var curPath = '', curIsDir = false, curExt = '';

    document.addEventListener('contextmenu', function(e){
        if (!e.target.closest('#fileListContainer')) { menu.style.display = 'none'; return; }
        var item = e.target.closest('.file-item');
        if (!item || item.classList.contains('inline-new')) return;
        e.preventDefault();
        curPath = item.dataset.path;
        curIsDir = item.dataset.isdir === '1';
        curExt = (item.dataset.ext || '').toLowerCase();
        var cb = item.querySelector('.file-check');
        if (cb && !cb.checked) {
            document.querySelectorAll('#fileListContainer .file-check').forEach(function(c){ c.checked = false; });
            cb.checked = true;
            updateSelUI();
        }
        var selCount = getSelectedPaths().length;
        menu.querySelector('#ctxPreview').style.display = (!curIsDir && item.dataset.media) ? '' : 'none';
        menu.querySelector('#ctxEdit').style.display = curIsDir ? 'none' : '';
        menu.querySelector('#ctxDownload').style.display = curIsDir ? 'none' : '';
        menu.querySelector('#ctxExtract').style.display = (!curIsDir && curExt === 'zip') ? '' : 'none';
        menu.querySelector('#ctxDelete').innerHTML = '<?= icon('trash') ?> ' + (selCount > 1 ? '删除选中（' + selCount + ' 项）' : '删除');
        menu.querySelector('#ctxCompress').innerHTML = '<?= icon('archive') ?> ' + (selCount > 1 ? '压缩选中（' + selCount + ' 项）' : '压缩');
        menu.querySelector('#ctxStar').innerHTML = '<?= icon('star') ?> ' + (selCount > 1 ? '星标选中（' + selCount + ' 项）' : '星标/取消');
        menu.style.display = 'block';
        var w = menu.offsetWidth, h = menu.offsetHeight;
        menu.style.left = Math.min(e.pageX, window.innerWidth + window.scrollX - w - 8) + 'px';
        menu.style.top = Math.min(e.pageY, window.innerHeight + window.scrollY - h - 8) + 'px';
    });
    document.addEventListener('click', function(){ menu.style.display = 'none'; });
    function bind(id, fn) { var el = menu.querySelector('#' + id); if (el) el.addEventListener('click', function(e){ e.preventDefault(); menu.style.display = 'none'; fn(); }); }
    bind('ctxPreview', function(){ openMediaPreview(curPath); });
    bind('ctxEdit', function(){ openEditorModal(curPath); });
    bind('ctxRename', function(){ var n = prompt('新名称:', curPath.split('/').pop()); if (n) fmPost('rename', curPath, {newname:n}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); });
    bind('ctxDownload', function(){ location.href = '?tab=files&fm_action=download&path=' + encodeURIComponent(curPath); });
    bind('ctxDelete', function(){
        var sel = getSelectedPaths();
        if (sel.length > 1) {
            if (!confirm('将选中的 ' + sel.length + ' 项移至回收站？')) return;
            fmPostMulti('multi_delete', sel, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
        } else {
            if (!confirm('移至回收站？')) return;
            fmPost('delete', curPath, {}, function(){ loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
        }
    });
    bind('ctxCopy', function(){ fmPost('copy', curPath, {}, function(){ loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); });
    bind('ctxCut', function(){ fmPost('cut', curPath, {}, function(){ loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); });
    bind('ctxPaste', function(){ fmPost('paste', CURRENT_PATH, {}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); }); });
    bind('ctxCompress', function(){
        var sel = getSelectedPaths();
        if (sel.length > 1) {
            var pw = prompt('压缩包密码（留空不加密）：', '');
            if (pw === null) return;
            fmPostMulti('multi_compress', sel, {password: pw, target_path: CURRENT_PATH || ''}, function(d){ alert(d.msg); if (d.ok) loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
        } else openCompressModal(curPath);
    });
    bind('ctxExtract', function(){ openExtractModal(curPath); });
    bind('ctxStar', function(){
        var sel = getSelectedPaths();
        if (sel.length > 1) {
            var allStar = sel.every(function(p){ var m = FILE_META[p]; return m && m.star; });
            fmPostMulti('multi_star', sel, {star: allStar ? '0' : '1'}, function(d){ alert(d.msg); loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
        } else fmPost('set_star', curPath, {}, function(){ loadTab('?tab=files&path=' + encodeURIComponent(CURRENT_PATH)); });
    });
    bind('ctxColor', function(){ openTagModal(curPath); });
    bind('ctxNote', function(){ openTagModal(curPath, true); });
    bind('ctxSelectAll', function(){ document.querySelectorAll('#fileListContainer .file-check').forEach(function(c){ c.checked = true; }); updateSelUI(); });
    bind('ctxClearSel', function(){ clearSelection(); });
})();

bindFileActions();
</script>
<?php endif; ?>

<?php /* ---------- 日志 ---------- */
elseif ($activeTab === 'logs'):
    $logs = readJson(LOG_FILE, []);
?>
<div class="card">
    <h3><?= icon('history') ?> 操作日志（保留 <?= (int)$settings['log_retention'] ?> 条）</h3>
    <div style="overflow-x:auto;">
    <table>
        <tr><th>时间</th><th>IP</th><th>User-Agent</th><th>请求URI</th><th>动作</th><th>详情</th></tr>
        <?php foreach ($logs as $l): ?>
        <tr>
            <td><?= htmlspecialchars($l['time'] ?? '') ?></td>
            <td><?= htmlspecialchars($l['ip'] ?? '') ?></td>
            <td class="ua-cell"><?= htmlspecialchars($l['user_agent'] ?? '') ?></td>
            <td><?= htmlspecialchars($l['request_uri'] ?? '') ?></td>
            <td><?= htmlspecialchars($l['action'] ?? '') ?></td>
            <td><?= htmlspecialchars($l['details'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<?php /* ---------- 设置 ---------- */
elseif ($activeTab === 'settings'): ?>
<div class="sub-tabs">
    <a href="?tab=settings&sub=general" class="<?= $subTab=='general'?'active':'' ?>" data-spa>常用设置</a>
    <a href="?tab=settings&sub=theme" class="<?= $subTab=='theme'?'active':'' ?>" data-spa>主题</a>
    <a href="?tab=settings&sub=nav" class="<?= $subTab=='nav'?'active':'' ?>" data-spa>侧边栏</a>
    <a href="?tab=settings&sub=security" class="<?= $subTab=='security'?'active':'' ?>" data-spa>面板安全</a>
    <?php if (isAdmin()): ?>
    <a href="?tab=settings&sub=collab" class="<?= $subTab=='collab'?'active':'' ?>" data-spa>协作账号</a>
    <a href="?tab=settings&sub=api" class="<?= $subTab=='api'?'active':'' ?>" data-spa>API</a>
    <a href="?tab=settings&sub=database" class="<?= $subTab=='database'?'active':'' ?>" data-spa>数据库配置</a>
    <a href="?tab=settings&sub=developer" class="<?= $subTab=='developer'?'active':'' ?>" data-spa>开发者工具</a>
    <?php endif; ?>
    <a href="?tab=settings&sub=about" class="<?= $subTab=='about'?'active':'' ?>" data-spa>关于</a>
</div>

<?php if ($subTab === 'general' && isAdmin()): ?>
<div class="card">
    <h3><?= icon('cog') ?> 常用设置</h3>
    <form method="post">
        <input type="hidden" name="settings_section" value="general">
        <input type="hidden" name="sub_tab" value="general">
        <label>时区</label>
        <select name="timezone">
            <?php foreach (DateTimeZone::listIdentifiers() as $tz): ?>
                <option <?= $settings['timezone']==$tz?'selected':'' ?>><?= $tz ?></option>
            <?php endforeach; ?>
        </select>
        <label>日志保留条数</label>
        <input type="number" name="log_retention" min="1" value="<?= (int)$settings['log_retention'] ?>">
        <label style="margin-top:16px;">首页存储可视化样式</label>
        <div class="radio-row">
            <label class="radio-item"><input type="radio" name="storage_display" value="ring" <?= ($settings['storage_display'] ?? 'ring')==='ring'?'checked':'' ?>> 圈状（默认）</label>
            <label class="radio-item"><input type="radio" name="storage_display" value="bar" <?= ($settings['storage_display'] ?? 'ring')==='bar'?'checked':'' ?>> 条状</label>
        </div>
        <label class="checkbox-line" style="margin-top:16px;">
            <input type="checkbox" name="stats_enabled" <?= ($settings['stats_enabled'] ?? true)?'checked':'' ?>> 开启访问统计
        </label>
        <label class="checkbox-line">
            <input type="checkbox" name="code_highlight" <?= ($settings['code_highlight'] ?? true)?'checked':'' ?>> 开启代码高亮
        </label>
        <button type="submit" name="save_settings" class="btn btn-accent" style="margin-top:16px;">保存设置</button>
    </form>
</div>
<?php endif; ?>

<?php if ($subTab === 'theme' && isAdmin()):
    $presets = themeList();
    $sysPresets = systemThemePresets();
?>
<div class="card">
    <h3><?= icon('palette') ?> 系统套装（一键切换）</h3>
    <div class="sys-preset-grid">
        <?php foreach ($sysPresets as $sp): ?>
        <form method="post" class="sys-preset-card">
            <input type="hidden" name="settings_section" value="theme">
            <input type="hidden" name="sub_tab" value="theme">
            <input type="hidden" name="theme_preset" value="<?= htmlspecialchars($sp['theme']) ?>">
            <input type="hidden" name="border_radius" value="<?= (int)$sp['radius'] ?>">
            <input type="hidden" name="icon_library" value="<?= htmlspecialchars($settings['icon_library'] ?? 'fa') ?>">
            <button type="submit" name="save_settings" class="sys-preset-btn">
                <div class="sys-preset-icon"><?= $sp['icon'] ?></div>
                <div class="sys-preset-name"><?= htmlspecialchars($sp['name']) ?></div>
                <div class="sys-preset-meta">圆角 <?= (int)$sp['radius'] ?>px</div>
            </button>
        </form>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h3><?= icon('palette') ?> 主题设置</h3>
    <form method="post" id="themeForm">
        <input type="hidden" name="settings_section" value="theme">
        <input type="hidden" name="sub_tab" value="theme">
        <p>选择预设主题：</p>
        <div class="theme-grid">
            <?php foreach ($presets as $key => $p): ?>
            <div class="theme-card <?= $currentTheme==$key?'selected':'' ?>" data-theme="<?= $key ?>" onclick="selectTheme('<?= $key ?>')">
                <div class="color-swatch">
                    <span style="background:<?= $p['colors'][0] ?>"></span>
                    <span style="background:<?= $p['colors'][1] ?>"></span>
                    <span style="background:<?= $p['colors'][2] ?>"></span>
                </div>
                <div class="theme-name"><?= $p['name'] ?></div>
                <?php if ($currentTheme==$key): ?><div class="theme-badge">✓ 当前</div><?php endif; ?>
            </div>
            <?php endforeach; ?>
            <div class="theme-card <?= $currentTheme=='custom'?'selected':'' ?>" data-theme="custom" onclick="selectTheme('custom')">
                <div class="color-swatch custom-swatch"><span>自定义</span></div>
                <div class="theme-name">自定义</div>
                <?php if ($currentTheme=='custom'): ?><div class="theme-badge">✓ 当前</div><?php endif; ?>
            </div>
        </div>
        <input type="hidden" name="theme_preset" id="themePreset" value="<?= htmlspecialchars($currentTheme) ?>">
        <div id="customThemeFields" style="<?= $currentTheme=='custom'?'':'display:none;' ?> margin-top:16px;">
            <div class="color-picker-group">
                <label>背景色 <input type="color" name="custom_bg" value="<?= htmlspecialchars($customTheme['bg'] ?? '#ffffff') ?>"></label>
                <label>主题色 <input type="color" name="custom_accent" value="<?= htmlspecialchars($customTheme['accent'] ?? '#f5c542') ?>"></label>
                <label>文字色 <input type="color" name="custom_text" value="<?= htmlspecialchars($customTheme['text'] ?? '#1e1e1e') ?>"></label>
            </div>
        </div>
        <h4 style="margin-top:24px;">圆角大小</h4>
        <div class="radius-control">
            <input type="range" name="border_radius" id="radiusRange" min="0" max="50" step="1" value="<?= $borderRadius ?>">
            <div class="radius-value"><span id="radiusVal"><?= $borderRadius ?></span> px</div>
        </div>
        <div class="radius-preview" id="radiusPreview">
            <div class="rp-card">卡片</div>
            <div class="rp-btn">按钮</div>
            <div class="rp-input">输入框</div>
        </div>
        <h4 style="margin-top:24px;">图标库</h4>
        <div class="icon-lib-grid">
            <?php foreach (['fa'=>'Font Awesome','bi'=>'Bootstrap Icons','ti'=>'Tabler Icons','emoji'=>'表情符号','symbol'=>'几何符号'] as $k=>$n): ?>
            <label class="icon-lib-card <?= $iconLib==$k?'selected':'' ?>">
                <input type="radio" name="icon_library" value="<?= $k ?>" <?= $iconLib==$k?'checked':'' ?>>
                <div class="il-preview">
                    <?php if ($k === 'emoji'): ?><span class="ico-emoji">🏠</span><span class="ico-emoji">📁</span><span class="ico-emoji">⭐</span>
                    <?php elseif ($k === 'symbol'): ?><span class="ico-symbol">⌂</span><span class="ico-symbol">▣</span><span class="ico-symbol">★</span>
                    <?php elseif ($k === 'fa'): ?><i class="fas fa-home"></i><i class="fas fa-folder"></i><i class="fas fa-star"></i>
                    <?php elseif ($k === 'bi'): ?><i class="bi bi-house-door"></i><i class="bi bi-folder"></i><i class="bi bi-star-fill"></i>
                    <?php else: ?><i class="ti ti-home"></i><i class="ti ti-folder"></i><i class="ti ti-star-filled"></i><?php endif; ?>
                </div>
                <div class="il-name"><?= $n ?></div>
            </label>
            <?php endforeach; ?>
        </div>
        <button type="submit" name="save_settings" class="btn btn-accent" style="margin-top:20px;">应用主题</button>
    </form>
    <script>
    function selectTheme(theme) {
        document.getElementById('themePreset').value = theme;
        document.querySelectorAll('.theme-card').forEach(function(c){ c.classList.remove('selected'); });
        var t = document.querySelector('.theme-card[data-theme="' + theme + '"]');
        if (t) t.classList.add('selected');
        document.getElementById('customThemeFields').style.display = (theme === 'custom') ? 'block' : 'none';
    }
    document.querySelectorAll('input[name="icon_library"]').forEach(function(r){
        r.addEventListener('change', function(){
            document.querySelectorAll('.icon-lib-card').forEach(function(c){ c.classList.remove('selected'); });
            r.closest('.icon-lib-card').classList.add('selected');
        });
    });
    (function(){
        var range = document.getElementById('radiusRange');
        var val = document.getElementById('radiusVal');
        if (!range) return;
        range.addEventListener('input', function(){
            var v = parseInt(range.value, 10) || 0;
            val.textContent = v;
            var root = document.documentElement;
            root.style.setProperty('--radius', v + 'px');
            root.style.setProperty('--radius-sm', Math.round(v * 0.6) + 'px');
            root.style.setProperty('--radius-lg', Math.round(v * 1.2) + 'px');
        });
    })();
    </script>
</div>
<?php endif; ?>

<?php if ($subTab === 'nav' && isAdmin()):
    $allNav = getNavItems();
    $navOrder = $settings['nav_order'] ?? array_keys($allNav);
    $navHidden = $settings['nav_hidden'] ?? [];
    $orderedNav = [];
    foreach ($navOrder as $k) if (isset($allNav[$k])) $orderedNav[$k] = $allNav[$k];
    foreach ($allNav as $k => $v) if (!isset($orderedNav[$k])) $orderedNav[$k] = $v;
?>
<div class="card">
    <h3><?= icon('bars') ?> 侧边栏自定义</h3>
    <p style="color:#888;font-size:.88rem;">首页、文件、设置为固定项，无法隐藏。</p>
    <form method="post" id="navForm">
        <input type="hidden" name="settings_section" value="nav">
        <input type="hidden" name="sub_tab" value="nav">
        <input type="hidden" name="nav_order" id="navOrderInput" value="<?= htmlspecialchars(json_encode(array_keys($orderedNav))) ?>">
        <input type="hidden" name="nav_hidden" id="navHiddenInput" value="<?= htmlspecialchars(json_encode(array_values($navHidden))) ?>">
        <div id="navEditor" style="margin-top:16px;">
            <?php foreach ($orderedNav as $key => $item):
                $isFixed = !empty($item['fixed']);
                $isHidden = in_array($key, $navHidden);
            ?>
            <div class="nav-editor-item" data-key="<?= htmlspecialchars($key) ?>">
                <div class="nav-editor-handle"><?= icon('bars') ?></div>
                <div class="nav-editor-icon"><?= icon($item['icon']) ?></div>
                <div class="nav-editor-label">
                    <?= htmlspecialchars($item['label']) ?>
                    <?php if ($isFixed): ?><span class="badge ok" style="font-size:.7rem;padding:0 8px;">固定</span><?php endif; ?>
                </div>
                <div class="nav-editor-actions">
                    <button type="button" class="btn mini" onclick="moveNavItem(this, -1)"><?= icon('arrow-up') ?></button>
                    <button type="button" class="btn mini" onclick="moveNavItem(this, 1)"><?= icon('arrow-down') ?></button>
                    <?php if (!$isFixed): ?>
                    <label class="checkbox-line" style="margin:0;">
                        <input type="checkbox" class="nav-hide-check" data-key="<?= htmlspecialchars($key) ?>" <?= $isHidden ? 'checked' : '' ?>> 隐藏
                    </label>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" name="save_settings" class="btn btn-accent" style="margin-top:16px;"><?= icon('save') ?> 保存侧边栏设置</button>
    </form>
    <script>
    function moveNavItem(btn, dir) {
        var item = btn.closest('.nav-editor-item');
        var parent = item.parentNode;
        if (dir === -1) { var prev = item.previousElementSibling; if (prev) parent.insertBefore(item, prev); }
        else { var next = item.nextElementSibling; if (next) parent.insertBefore(next, item); }
        updateNavInputs();
    }
    function updateNavInputs() {
        var order = [];
        document.querySelectorAll('#navEditor .nav-editor-item').forEach(function(el){ order.push(el.dataset.key); });
        document.getElementById('navOrderInput').value = JSON.stringify(order);
        var hidden = [];
        document.querySelectorAll('#navEditor .nav-hide-check:checked').forEach(function(c){ hidden.push(c.dataset.key); });
        document.getElementById('navHiddenInput').value = JSON.stringify(hidden);
    }
    document.querySelectorAll('#navEditor .nav-hide-check').forEach(function(c){
        c.addEventListener('change', updateNavInputs);
    });
    </script>
</div>
<?php endif; ?>

<?php if ($subTab === 'security' && isAdmin()): ?>
<div class="card">
    <h3><?= icon('lock') ?> 面板安全</h3>
    <form method="post">
        <label>新用户名</label><input name="new_username" placeholder="留空不变">
        <label>新密码</label><input type="password" name="new_password" placeholder="留空不变">
        <button type="submit" name="change_credentials" class="btn" style="margin-top:12px;">修改凭证</button>
    </form>
    <p style="color:#888;font-size:.85rem;margin-top:16px;">
        🔒 密码使用 bcrypt/argon2 强哈希存储（替代旧 MD5），旧凭证在下次登录时自动升级。
    </p>
</div>
<?php endif; ?>

<?php if ($subTab === 'collab' && isAdmin()): $collabs = getCollaborators(); ?>
<div class="card">
    <h3><?= icon('user') ?> 协作账号管理</h3>
    <p style="color:#888;font-size:.85rem;">
        · <b>浏览</b>：仅可查看文件/日志/数据库/统计<br>
        · <b>成员</b>：可管理文件、备忘录，但终端/节点/部署/安全等受限
    </p>
    <table style="margin-top:12px;">
        <tr><th>显示名</th><th>等级</th><th>创建时间</th><th>操作</th></tr>
        <?php foreach ($collabs as $c): ?>
        <tr>
            <td><?= htmlspecialchars($c['display_name']) ?></td>
            <td>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="collab_action" value="update_role">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <select name="role" onchange="this.form.submit()" style="padding:4px 8px;">
                        <option value="viewer" <?= ($c['role']??'')==='viewer'?'selected':'' ?>>浏览</option>
                        <option value="member" <?= ($c['role']??'')==='member'?'selected':'' ?>>成员</option>
                    </select>
                </form>
            </td>
            <td><?= htmlspecialchars($c['created_at'] ?? '') ?></td>
            <td>
                <form method="post" style="display:inline;" onsubmit="return confirm('确定删除该协作账号？')">
                    <input type="hidden" name="collab_action" value="delete">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <button type="submit" class="btn mini" style="color:#e74c3c;">删除</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($collabs)): ?><tr><td colspan="4" style="text-align:center;color:#888;">暂无协作账号</td></tr><?php endif; ?>
    </table>

    <h4 style="margin-top:28px;">新增协作账号</h4>
    <form method="post">
        <input type="hidden" name="collab_action" value="add">
        <label>显示名</label>
        <input name="display_name" required placeholder="例如：小明">
        <label>登录用户名</label>
        <input name="username" required placeholder="用于登录">
        <label>密码</label>
        <input type="password" name="password" required placeholder="至少6位">
        <label>等级</label>
        <select name="role">
            <option value="viewer">浏览（只读）</option>
            <option value="member">成员（可管理文件）</option>
        </select>
        <button type="submit" class="btn btn-accent" style="margin-top:12px;"><?= icon('plus') ?> 添加协作账号</button>
    </form>
</div>
<?php endif; ?>

<?php if ($subTab === 'api' && isAdmin()):
    $apiSettings = readJson(API_SETTINGS_FILE, []);
    $apiEnabled = !empty($apiSettings['enabled']);
    $tokenPreview = $apiSettings['token_preview'] ?? '';
    $hasToken = !empty($apiSettings['token_hash']);
    $newToken = $_SESSION['api_new_token'] ?? '';
    unset($_SESSION['api_new_token']);
?>
<div class="card">
    <h3><?= icon('api') ?> API 访问设置</h3>
    <p style="color:#888;font-size:.88rem;margin-bottom:16px;">
        请求 URL 格式：<br>
        <code style="background:var(--hover);padding:2px 8px;border-radius:6px;">https://your-domain/<?= htmlspecialchars(basename(__FILE__)) ?>?api=1&action=info&token=YOUR_TOKEN</code><br>
        API 版本: <b><?= PANEL_API_VERSION ?></b>。
    </p>

    <?php if ($newToken): ?>
    <div style="background:var(--hover);padding:16px;border-radius:var(--radius-sm);margin:16px 0;border-left:4px solid var(--accent);">
        <p style="margin-bottom:8px;"><b>🔑 新 Token（仅显示一次）：</b></p>
        <code style="display:block;background:var(--bg);padding:12px;border-radius:var(--radius-sm);font-size:1.15rem;letter-spacing:2px;word-break:break-all;user-select:all;"><?= htmlspecialchars($newToken) ?></code>
        <p style="color:#e67e22;margin-top:8px;font-size:.85rem;">⚠️ 关闭页面后将无法再次查看明文。</p>
    </div>
    <?php endif; ?>

    <table>
        <tr><td>API 状态</td><td><?= $apiEnabled ? '<span class="badge ok">已启用</span>' : '<span class="badge bad">未启用</span>' ?></td></tr>
        <tr><td>Token</td><td><?= $hasToken ? htmlspecialchars($tokenPreview) : '<span style="color:#888;">未生成</span>' ?></td></tr>
        <?php if (!empty($apiSettings['created_at'])): ?>
        <tr><td>生成时间</td><td><?= htmlspecialchars($apiSettings['created_at']) ?></td></tr>
        <?php endif; ?>
    </table>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;">
        <form method="post" style="display:inline;">
            <button type="submit" name="api_generate" class="btn btn-accent"><?= icon('refresh') ?> <?= $hasToken ? '重新生成 Token' : '生成 Token' ?></button>
        </form>
        <?php if ($hasToken): ?>
        <form method="post" style="display:inline;">
            <input type="hidden" name="enabled" value="<?= $apiEnabled ? '0' : '1' ?>">
            <button type="submit" name="api_toggle" class="btn"><?= icon('power') ?> <?= $apiEnabled ? '禁用 API' : '启用 API' ?></button>
        </form>
        <form method="post" style="display:inline;" onsubmit="return confirm('撤销后将删除 Token，确认？')">
            <button type="submit" name="api_revoke" class="btn" style="color:#e74c3c;"><?= icon('times') ?> 撤销 API</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($subTab === 'database' && isAdmin()): ?>
<div class="card">
    <h3><?= icon('database') ?> 数据库连接配置</h3>
    <form method="post">
        <input type="hidden" name="settings_section" value="database">
        <input type="hidden" name="sub_tab" value="database">
        <label>数据库类型</label>
        <select name="db_type">
            <option value="mysql" <?= ($settings['db']['type']??'')=='mysql'?'selected':'' ?>>MySQL / MariaDB</option>
            <option value="pgsql" <?= ($settings['db']['type']??'')=='pgsql'?'selected':'' ?>>PostgreSQL</option>
            <option value="sqlite" <?= ($settings['db']['type']??'')=='sqlite'?'selected':'' ?>>SQLite</option>
        </select>
        <label>主机 (SQLite 请留空或填数据库文件路径)</label>
        <input name="db_host" value="<?= htmlspecialchars($settings['db']['host'] ?? 'localhost') ?>">
        <label>端口</label>
        <input name="db_port" value="<?= htmlspecialchars($settings['db']['port'] ?? '3306') ?>">
        <label>数据库名</label>
        <input name="db_name" value="<?= htmlspecialchars($settings['db']['dbname'] ?? '') ?>">
        <label>用户名</label>
        <input name="db_user" value="<?= htmlspecialchars($settings['db']['user'] ?? '') ?>">
        <label>密码</label>
        <input type="password" name="db_pass" value="<?= htmlspecialchars($settings['db']['pass'] ?? '') ?>">
        <button type="submit" name="save_settings" class="btn btn-accent" style="margin-top:12px;">保存数据库配置</button>
    </form>
    <?php
    $cfg = getDbConfig();
    if ($cfg):
        list($ok, $r) = testDbConnection($cfg);
    ?>
        <hr style="margin:20px 0;border:none;border-top:1px solid var(--border);">
        <h4>连接测试</h4>
        <?php if ($ok): ?>
            <p style="color:#2e7d32;"><?= icon('check-circle') ?> 连接成功！</p>
        <?php else: ?>
            <p style="color:#c62828;"><?= icon('times-circle') ?> <?= htmlspecialchars($r) ?></p>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($subTab === 'developer' && isAdmin()): ?>
<div class="card">
    <h3><?= icon('wrench') ?> 开发者工具</h3>
    <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <a href="?tab=settings&sub=developer&action=phpinfo" target="_blank" class="btn"><?= icon('info') ?> phpinfo</a>
        <a href="?action=clear_opcache" class="btn" data-spa><?= icon('refresh') ?> 清除 OpCache</a>
        <a href="?restart=1" class="btn" data-spa><?= icon('power') ?> 重启面板</a>
    </div>
    <?php if (isset($_GET['action']) && $_GET['action'] === 'phpinfo'): phpinfo(); exit; endif; ?>
    <h4 style="margin-top:24px;">系统信息</h4>
    <table>
        <tr><td>操作系统</td><td><?= htmlspecialchars(php_uname()) ?></td></tr>
        <tr><td>服务器软件</td><td><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? '未知') ?></td></tr>
        <tr><td>PHP SAPI</td><td><?= php_sapi_name() ?></td></tr>
        <tr><td>面板版本</td><td><?= PANEL_VERSION ?></td></tr>
        <tr><td>API 版本</td><td><?= PANEL_API_VERSION ?></td></tr>
        <tr><td>密码哈希</td><td>bcrypt/argon2 (PASSWORD_DEFAULT)</td></tr>
    </table>
</div>
<?php endif; ?>

<?php if ($subTab === 'about'): ?>
<div class="card">
    <h3><?= icon('info') ?> 关于</h3>
    <p>
        <b><?= PANEL_NAME_EN ?></b> (<?= PANEL_NAME_ABBR ?>)<br>
        <b><?= PANEL_NAME_CN ?></b> / <?= PANEL_NAME_CN_ALT ?><br>
        版本：<?= PANEL_VERSION ?> (API <?= PANEL_API_VERSION ?>)<br>
        为新手设计的 UI 面板<br>
        支持通过 API 与多节点管理、SSH 终端、侧边栏自定义、协作账号<br>
        开源协议：BSD 3-Clause License<br>
        源码：<a href="<?= PANEL_REPO ?>" target="_blank"><?= PANEL_REPO ?></a><br>
        © <?= PANEL_TEAM ?> 2022-2026
    </p>
    <div style="margin-top:16px;padding:16px;background:var(--hover);border-radius:var(--radius-sm);">
        <h4 style="margin-bottom:12px;">🤝 赞助商</h4>
        <div class="ad-links">
            <a href="https://sadidc.com/aff/POLBAYNH" target="_blank" rel="noopener" class="ad-link">
                <span class="ad-text"><b>伤心的云服务器</b><small>稳定可靠，性价比高</small></span>
            </a>
            <a href="https://ycvps.com/" target="_blank" rel="noopener" class="ad-link">
                <span class="ad-text"><b>银钗互联</b><small>国内服务器，低延迟</small></span>
            </a>
        </div>
    </div>
    <p style="margin-top:16px;padding:12px;background:var(--hover);border-radius:var(--radius-sm);color:#888;">
        <?= PANEL_AI_NOTE ?>
    </p>
</div>
<?php endif; ?>
<?php endif;?>
<?php
$tabContent = ob_get_clean();

if ($ajax) {
    header('Content-Type: text/html; charset=utf-8');
    echo $tabContent;
    exit;
}
$visibleNav = getVisibleNav($settings);
?>
<!DOCTYPE html>
<html lang="zh">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
<meta name="robots" content="noindex, nofollow">
<title><?= PANEL_NAME_ABBR ?> <?= PANEL_VERSION ?></title>
<?php if ($iconLib === 'bi'): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<?php elseif ($iconLib === 'ti'): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css">
<?php elseif ($iconLib === 'emoji' || $iconLib === 'symbol'): ?>
<!-- 表情/符号使用系统字体，无外部依赖 -->
<?php else: ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<?php endif; ?>
<style>
<?= getThemeCss($currentTheme, $customTheme, $borderRadius) ?>
:root { --tag-red: #e74c3c; --tag-orange: #e67e22; --tag-yellow: #f1c40f; --tag-green: #2ecc71; --tag-blue: #3498db; --tag-purple: #9b59b6; }
* { margin:0; padding:0; box-sizing:border-box; font-family: system-ui,-apple-system,'Segoe UI',Roboto,sans-serif; }
body { background: var(--bg); color: var(--text); display:flex; min-height:100vh; }
a { color: var(--accent); text-decoration:none; }
i { font-style: normal; }
img { max-width: 100%; }
.ico-emoji { font-family:'Apple Color Emoji','Segoe UI Emoji','Noto Color Emoji','Twemoji Mozilla',sans-serif; font-style:normal; }
.ico-symbol { font-family:'Segoe UI Symbol','Apple Symbols',monospace; font-style:normal; font-weight:600; }
.sidebar { width: 260px; background: var(--sidebar); border-right:1px solid var(--border); padding:24px 16px; display:flex; flex-direction:column; position:sticky; top:0; height:100vh; z-index:1000; transition: transform .3s ease; }
.sidebar .logo { font-size:1.4rem; font-weight:700; margin-bottom:20px; color: var(--accent); }
.sidebar .ip-badge { background: var(--card-bg); padding:8px 12px; border-radius: var(--radius); font-size:.8rem; margin-bottom:20px; border:1px solid var(--border); word-break:break-all; }
.sidebar .nav { list-style:none; flex:1; overflow-y:auto; }
.sidebar .nav li { margin-bottom:6px; }
.sidebar .nav li a { display:flex; align-items:center; gap:10px; padding:10px 16px; border-radius: var(--radius-sm); color: var(--text); transition: all .2s; font-weight:500; }
.sidebar .nav li a:hover, .sidebar .nav li a.active { background: var(--accent); color:#000; }
.sidebar .sidebar-footer { margin-top:auto; padding-top:16px; border-top:1px solid var(--border); font-size:.75rem; }
.sidebar .sidebar-footer .sf-link { display:block; padding:8px 10px; margin-bottom:6px; border-radius:var(--radius-sm); background:var(--card-bg); border:1px solid var(--border); color:var(--text); transition:.2s; }
.sidebar .sidebar-footer .sf-link:hover { background:var(--accent); color:#000; border-color:var(--accent); }
.sidebar .sidebar-footer .sf-link b { display:block; font-size:.85rem; }
.sidebar .sidebar-footer .sf-link small { opacity:.7; font-size:.7rem; }
.main { flex:1; padding:24px 32px; overflow-y:auto; min-width:0; }
.top-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.top-bar h2 { font-size:1.3rem; }
.header-actions { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
.hamburger { display:none; font-size:1.5rem; cursor:pointer; padding:4px 10px; border-radius: var(--radius-sm); background: var(--card-bg); border:1px solid var(--border); }
@media (max-width: 768px) {
    .sidebar { position:fixed; left:0; top:0; height:100vh; transform: translateX(-100%); width:280px; z-index:2000; box-shadow: 2px 0 12px rgba(0,0,0,.2); }
    .sidebar.open { transform: translateX(0); }
    .hamburger { display:inline-block; }
    .main { padding:16px; }
    .grid-2 { grid-template-columns: 1fr !important; }
    .overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.3); z-index:1500; }
    .overlay.active { display:block; }
}
/* 横屏：文件行内操作收纳 */
.file-actions-dropdown { display: none; position: relative; margin-left: 8px; }
.file-actions-dropdown .dropdown-menu { position:absolute; top:110%; right:0; left:auto; min-width:190px; }
@media (orientation: landscape) and (max-height: 700px),
       (orientation: landscape) and (max-width: 1100px) {
    .file-item .file-actions { display: none !important; }
    .file-actions-dropdown { display: inline-block; }
}
.btn { background: var(--card-bg); border:1px solid var(--border); color: var(--text); padding:8px 16px; border-radius: var(--radius); cursor:pointer; font-size:.9rem; transition: all .2s; display:inline-flex; align-items:center; gap:6px; text-decoration:none; white-space:nowrap; }
.btn:hover { background: var(--accent); color:#000; border-color: var(--accent); }
.btn.mini { padding:4px 10px; font-size:.85rem; border-radius: var(--radius-sm); }
.btn-accent { background: var(--accent); color:#000; border:none; }
.btn:disabled { opacity:.5; cursor:not-allowed; }
.card { background: var(--card-bg); border:1px solid var(--border); border-radius: var(--radius-lg); padding:24px; margin-bottom:24px; box-shadow:0 4px 12px rgba(0,0,0,.05); }
.grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
.progress-bar { background: var(--border); height:12px; border-radius:999px; margin:16px 0; overflow:hidden; }
.progress-fill { background: var(--accent); height:100%; width:0; border-radius:999px; transition: width .4s ease; }
.footer { margin-top:40px; text-align:center; color:#888; font-size:.8rem; border-top:1px solid var(--border); padding-top:24px; }
table { width:100%; border-collapse:collapse; }
th, td { padding:10px 8px; text-align:left; border-bottom:1px solid var(--border); }
input, textarea, select { background: var(--bg); border:1px solid var(--border); color: var(--text); padding:10px 14px; border-radius: var(--radius-sm); width:100%; }
label { display:block; margin-top:12px; font-weight:500; }
.flash { padding:12px 20px; border-radius: var(--radius-sm); margin-bottom:16px; }
.flash-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
.flash-error { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
body.dark .flash-success { background:#1e3a2f; color:#81c784; border-color:#2e4a3a; }
body.dark .flash-error { background:#3a1e1e; color:#e57373; border-color:#4a2e2e; }
.file-list { max-height: 560px; overflow-y:auto; }
.file-item { display:flex; justify-content:space-between; align-items:center; padding:8px 6px; border-bottom:1px solid var(--border); flex-wrap:wrap; gap:8px; border-radius: var(--radius-sm); position: relative; }
.file-item:hover { background: var(--hover); }
.file-item .fname { display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap; min-width:0; }
.file-check { width:16px; height:16px; flex:0 0 auto; accent-color: var(--accent); cursor:pointer; margin:0; }
.file-actions { display:flex; gap:4px; flex-wrap:wrap; }
.path-nav { margin-bottom:16px; word-break:break-all; display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
.path-nav .sep { color:#888; }
.toolbar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px; align-items:center; }
.sel-tools { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-left:auto; padding-left:12px; border-left:1px dashed var(--border); }
.context-menu { display:none; position:fixed; z-index:2000; background: var(--card-bg); border:1px solid var(--border); border-radius: var(--radius); padding:8px 0; min-width:190px; box-shadow:0 8px 24px rgba(0,0,0,.15); }
.context-menu a { display:block; padding:8px 16px; color: var(--text); font-size:.9rem; }
.context-menu a:hover { background: var(--hover); }
.context-menu hr { margin:4px 0; border:none; border-top:1px solid var(--border); }
.db-result-table { overflow-x:auto; }
.db-result-table th { background: var(--accent); color:#000; }
.sub-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; border-bottom:1px solid var(--border); padding-bottom:8px; }
.sub-tabs a { padding:6px 18px; border-radius: var(--radius); background: var(--card-bg); color: var(--text); border:1px solid var(--border); font-size:.9rem; }
.sub-tabs a.active { background: var(--accent); color:#000; border-color: var(--accent); }
#deployProgress { margin-top:16px; }
#deployLog { background: var(--bg); border:1px solid var(--border); padding:12px; border-radius: var(--radius-sm); max-height:300px; overflow-y:auto; font-family:monospace; font-size:.8rem; white-space:pre-wrap; margin-top:12px; }
.badge { padding:2px 10px; border-radius: var(--radius-sm); font-size:.75rem; }
.badge.ok { background:#4caf50; color:#fff; }
.badge.bad { background:#f44336; color:#fff; }
.color-dot { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:6px; vertical-align:middle; }
.star-on { color:#f39c12; margin-right:6px; }
.fnote { color: var(--accent); margin-left:6px; }
.ua-cell { max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.storage-ring-wrap { display:flex; align-items:center; gap:32px; flex-wrap:wrap; padding:8px 0; }
.storage-ring { position:relative; width:160px; height:160px; flex-shrink:0; }
.storage-ring svg { width:100%; height:100%; transform: rotate(-90deg); }
.ring-bg { fill:none; stroke: var(--border); stroke-width:10; }
.ring-fill { fill:none; stroke: var(--accent); stroke-width:10; stroke-linecap:round; transition: stroke-dashoffset .6s ease; }
.ring-text { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.ring-text strong { font-size:2rem; color: var(--accent); }
.ring-text small { color:#888; font-size:.8rem; }
.ring-info { flex:1; min-width:200px; }
.ring-line { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px dashed var(--border); }
.ring-line:last-child { border-bottom:none; }
.ad-card { background: linear-gradient(135deg, var(--card-bg), var(--hover)); }
.ad-links { display:flex; gap:12px; flex-wrap:wrap; }
.ad-link { flex:1; min-width:220px; display:flex; align-items:center; gap:14px; padding:14px 18px; background:var(--card-bg); border:1px solid var(--border); border-radius:var(--radius); color:var(--text); transition:.2s; }
.ad-link:hover { transform:translateY(-2px); border-color:var(--accent); box-shadow:0 6px 16px rgba(0,0,0,.08); }
.ad-text b { display:block; font-size:.95rem; }
.ad-text small { color:#888; font-size:.78rem; }
.theme-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(140px,1fr)); gap:16px; margin:16px 0; }
.theme-card { border:2px solid var(--border); border-radius: var(--radius); padding:16px; text-align:center; cursor:pointer; transition:.2s; background: var(--card-bg); }
.theme-card:hover { transform: scale(1.02); }
.theme-card.selected { border-color: var(--accent); box-shadow:0 0 0 2px var(--accent); }
.color-swatch { display:flex; height:40px; border-radius: var(--radius-sm); margin-bottom:8px; overflow:hidden; }
.color-swatch span { flex:1; }
.custom-swatch { background: var(--bg); border:1px dashed var(--border); align-items:center; justify-content:center; }
.custom-swatch span { color:#888; font-size:.85rem; }
.theme-name { font-size:.9rem; font-weight:500; }
.theme-badge { font-size:.7rem; color: var(--accent); margin-top:4px; }
.color-picker-group { display:flex; gap:16px; flex-wrap:wrap; }
.color-picker-group label { display:flex; align-items:center; gap:8px; margin:0; }
.color-picker-group input[type="color"] { width:44px; height:44px; padding:2px; border-radius: var(--radius-sm); border:1px solid var(--border); background:transparent; cursor:pointer; }
.radius-control { display:flex; align-items:center; gap:16px; margin-top:8px; }
.radius-control input[type="range"] { flex:1; -webkit-appearance:none; appearance:none; height:8px; border-radius:999px; background: var(--border); padding:0; border:none; outline:none; cursor:pointer; }
.radius-control input[type="range"]::-webkit-slider-thumb { -webkit-appearance:none; appearance:none; width:22px; height:22px; border-radius:50%; background: var(--accent); border:2px solid var(--card-bg); box-shadow:0 2px 6px rgba(0,0,0,.2); cursor:pointer; }
.radius-control input[type="range"]::-moz-range-thumb { width:22px; height:22px; border-radius:50%; background: var(--accent); border:2px solid var(--card-bg); cursor:pointer; }
.radius-value { min-width:70px; text-align:center; font-weight:600; color: var(--accent); background: var(--hover); padding:6px 12px; border-radius: var(--radius-sm); }
.radius-preview { display:flex; gap:12px; margin-top:14px; flex-wrap:wrap; align-items:center; }
.radius-preview > div { padding:10px 18px; background: var(--hover); border:1px solid var(--border); font-size:.85rem; color: var(--text); }
.rp-card { border-radius: var(--radius-lg); }
.rp-btn { border-radius: var(--radius); background: var(--accent) !important; color:#000 !important; border-color: var(--accent) !important; }
.rp-input { border-radius: var(--radius-sm); }
.icon-lib-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(160px,1fr)); gap:16px; margin-top:12px; }
.icon-lib-card { border:2px solid var(--border); border-radius: var(--radius); padding:16px; text-align:center; cursor:pointer; transition:.2s; background: var(--card-bg); margin:0; }
.icon-lib-card:hover { transform: translateY(-2px); }
.icon-lib-card.selected { border-color: var(--accent); box-shadow:0 0 0 2px var(--accent); }
.icon-lib-card input { display:none; }
.il-preview { display:flex; justify-content:center; gap:16px; font-size:1.6rem; color: var(--accent); margin-bottom:8px; }
.il-name { font-size:.85rem; font-weight:500; }
.radio-row { display:flex; gap:20px; flex-wrap:wrap; }
.radio-item { display:flex; align-items:center; gap:6px; margin:0; font-weight:400; cursor:pointer; }
.radio-item input { width:auto; }
.checkbox-line { display:flex; align-items:center; gap:8px; font-weight:400; cursor:pointer; }
.checkbox-line input { width:auto; }
.dropdown { position:relative; }
.dropdown-menu { display:none; position:absolute; top:110%; left:0; min-width:200px; background: var(--card-bg); border:1px solid var(--border); border-radius: var(--radius); box-shadow:0 8px 24px rgba(0,0,0,.12); z-index:100; overflow:hidden; }
.dropdown.open .dropdown-menu { display:block; }
.dropdown-menu a { display:flex; align-items:center; gap:10px; padding:10px 16px; color: var(--text); font-size:.9rem; }
.dropdown-menu a:hover { background: var(--hover); }
.file-tabs { display:flex; gap:6px; margin-bottom:12px; flex-wrap:wrap; }
.file-tab { display:flex; align-items:center; gap:8px; padding:6px 12px; background: var(--card-bg); border:1px solid var(--border); border-radius: var(--radius-sm) var(--radius-sm) 0 0; cursor:pointer; font-size:.85rem; max-width:220px; }
.file-tab.active { background: var(--accent); color:#000; border-color: var(--accent); }
.file-tab .ft-name { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.file-tab .ft-close { opacity:.6; font-size:1.1rem; }
.file-tab .ft-close:hover { opacity:1; }
.inline-new { background: var(--hover); }
.inline-input { width:auto; flex:1; padding:6px 10px; border-radius: var(--radius-sm); font-size:.9rem; }
.nav-editor-item { display:flex; align-items:center; gap:12px; padding:10px 14px; border:1px solid var(--border); border-radius:var(--radius-sm); margin-bottom:8px; background:var(--card-bg); }
.nav-editor-handle { cursor:grab; color:#888; font-size:1.1rem; }
.nav-editor-icon { font-size:1.1rem; color:var(--accent); width:24px; text-align:center; }
.nav-editor-label { flex:1; font-weight:500; display:flex; align-items:center; gap:8px; }
.nav-editor-actions { display:flex; gap:6px; align-items:center; }
.term-server-list { display:flex; flex-direction:column; gap:10px; margin-top:16px; }
.term-server-item { display:flex; align-items:center; justify-content:space-between; padding:14px 18px; border:1px solid var(--border); border-radius:var(--radius); background:var(--card-bg); flex-wrap:wrap; gap:12px; }
.term-server-info { display:flex; align-items:center; gap:14px; }
.term-server-icon { font-size:1.6rem; }
.term-server-name { font-weight:600; }
.term-server-detail { color:#888; font-size:.82rem; margin-top:2px; }
.term-server-actions { display:flex; gap:8px; flex-wrap:wrap; }
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:9000; }
.modal-overlay.show { display:block; }
.modal { display:none; position:fixed; left:50%; top:50%; transform:translate(-50%,-50%); background: var(--card-bg); border:1px solid var(--border); border-radius: var(--radius-lg); box-shadow:0 20px 60px rgba(0,0,0,.4); z-index:9500; min-width:320px; max-width:92vw; max-height:88vh; overflow:auto; }
.modal.show { display:block; }
.modal-header { display:flex; justify-content:space-between; align-items:center; padding:14px 18px; background: var(--sidebar); border-bottom:1px solid var(--border); border-radius: var(--radius-lg) var(--radius-lg) 0 0; }
.modal-header .title { font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.modal-header .window-controls { display:flex; gap:8px; align-items:center; }
.modal-header .window-controls span { cursor:pointer; font-size:1.05rem; padding:2px 8px; border-radius: var(--radius-sm); transition: background .2s; }
.modal-header .window-controls span:hover { background: var(--hover); }
.modal-body { padding:18px; }
.modal-footer { padding:14px 18px; border-top:1px solid var(--border); display:flex; justify-content:flex-end; gap:10px; background: var(--sidebar); border-radius:0 0 var(--radius-lg) var(--radius-lg); }
#editorModal .modal-body { padding:0; }
#editorModal .CodeMirror { height:60vh; border-radius:0; }
#editorModal .modal-body textarea { height:60vh; border-radius:0; padding:16px; font-family:monospace; font-size:.9rem; }
.drop-zone { border:2px dashed var(--border); border-radius: var(--radius); padding:40px 20px; text-align:center; cursor:pointer; transition:.2s; }
.drop-zone:hover, .drop-zone.dragover { border-color: var(--accent); background: var(--hover); }
.drop-zone i { font-size:3rem; color: var(--accent); display:block; margin-bottom:12px; }
.up-progress { margin-top:16px; }
.up-file { padding:6px 0; font-size:.85rem; border-bottom:1px solid var(--border); }
.color-picker-row { display:flex; gap:12px; flex-wrap:wrap; margin-top:12px; }
.color-btn { width:36px; height:36px; border-radius:50%; border:3px solid transparent; cursor:pointer; transition:.2s; }
.color-btn:hover, .color-btn.selected { border-color: var(--text); transform: scale(1.1); }
.color-btn.none { background: var(--border); position:relative; }
.color-btn.none::after { content:'×'; position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#888; font-size:1.2rem; }
.media-preview { text-align:center; max-width: 88vw; }
.media-preview img { max-height: 70vh; border-radius: var(--radius-sm); }
.media-preview video { max-height: 70vh; max-width: 100%; border-radius: var(--radius-sm); }
.media-preview audio { width: 100%; margin-top: 20px; }
.spinner { display:inline-block; width:16px; height:16px; border:2px solid var(--border); border-top-color: var(--accent); border-radius:50%; animation: spin .8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.node-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:16px; margin-top:16px; }
.node-card { border:1px solid var(--border); border-radius:var(--radius); padding:16px; background:var(--card-bg); transition:.2s; }
.node-card:hover { box-shadow:0 4px 16px rgba(0,0,0,.08); }
.node-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
.node-name { font-weight:600; font-size:1rem; }
.node-status { font-size:.75rem; padding:2px 10px; border-radius:999px; }
.node-status.online { background:#4caf50; color:#fff; }
.node-status.offline { background:#f44336; color:#fff; }
.node-status.checking { background:#ff9800; color:#fff; }
.node-url { font-size:.8rem; color:#888; word-break:break-all; margin-bottom:12px; }
.node-actions { display:flex; gap:8px; flex-wrap:wrap; }
.node-tabs { width:140px; border-right:1px solid var(--border); padding:12px 8px; background:var(--sidebar); display:flex; flex-direction:column; gap:4px; flex-shrink:0; }
.node-tab { padding:10px 14px; background:transparent; border:none; border-radius:var(--radius-sm); color:var(--text); cursor:pointer; text-align:left; font-size:.9rem; transition:.15s; }
.node-tab:hover { background: var(--hover); }
.node-tab.active { background: var(--accent); color:#000; }
.terminal-container { display:flex; flex-direction:column; height:calc(100% - 52px); background:#0d0d0d; color:#e0e0e0; }
.terminal-output { flex:1; overflow-y:auto; padding:14px; margin:0; font-family:'Courier New',Consolas,monospace; font-size:.85rem; white-space:pre-wrap; word-break:break-all; line-height:1.45; }
.terminal-input-row { display:flex; align-items:center; padding:8px 14px; border-top:1px solid #2a2a2a; background:#151515; }
.terminal-prompt { color:#4caf50; font-family:monospace; font-weight:bold; margin-right:8px; }
.terminal-input { flex:1; background:transparent; border:none; color:#e0e0e0; padding:0; outline:none; font-family:monospace; font-size:.9rem; }
.terminal-toolbar { padding:6px 14px; background:#151515; border-top:1px solid #2a2a2a; display:flex; gap:8px; align-items:center; }
/* Markdown 预览 */
.md-preview-wrap { height: 60vh; overflow: auto; padding: 16px; background: var(--bg); border-top: 1px solid var(--border); }
.md-preview-content { max-width: 900px; margin: 0 auto; line-height: 1.7; color: var(--text); }
.md-preview-content h1, .md-preview-content h2, .md-preview-content h3,
.md-preview-content h4, .md-preview-content h5, .md-preview-content h6 { margin: 1.2em 0 .5em; color: var(--accent); }
.md-preview-content h1 { border-bottom: 1px solid var(--border); padding-bottom: .3em; }
.md-preview-content code { background: var(--hover); padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: .9em; }
.md-preview-content pre { background: #1e1e1e; color: #e6e6e6; padding: 12px; border-radius: 8px; overflow-x: auto; }
.md-preview-content pre code { background: transparent; color: inherit; padding: 0; }
.md-preview-content blockquote { border-left: 4px solid var(--accent); padding: 4px 12px; color: #888; margin: 1em 0; background: var(--hover); }
.md-preview-content img { max-width: 100%; border-radius: 6px; }
.md-preview-content table { border-collapse: collapse; margin: 1em 0; }
.md-preview-content table th, .md-preview-content table td { border: 1px solid var(--border); padding: 6px 10px; }
.md-preview-content a { color: var(--accent); text-decoration: underline; }
.md-preview-content hr { border: none; border-top: 1px solid var(--border); margin: 2em 0; }
.md-preview-content ul { padding-left: 1.5em; margin: .5em 0; }
/* 系统预设卡片 */
.sys-preset-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; margin-top: 16px; }
.sys-preset-card { margin: 0; }
.sys-preset-btn { width: 100%; border: 2px solid var(--border); background: var(--card-bg); color: var(--text);
    border-radius: var(--radius); padding: 20px; cursor: pointer; transition: .2s; text-align: center; }
.sys-preset-btn:hover { border-color: var(--accent); transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.1); }
.sys-preset-icon { font-size: 2rem; margin-bottom: 8px; }
.sys-preset-name { font-weight: 600; font-size: 1rem; }
.sys-preset-meta { color: #888; font-size: .8rem; margin-top: 4px; }
</style>
</head>
<body class="<?= isDarkTheme($currentTheme) ? 'dark' : '' ?>">
<div class="overlay" id="mobileOverlay"></div>

<div class="sidebar" id="sidebar">
    <div class="logo"><?= icon('crown') ?> <?= PANEL_NAME_SHORT ?></div>
    <div class="ip-badge"><?= icon('link') ?> <?= htmlspecialchars(@file_get_contents(IP_FILE) ?: '未设置') ?></div>
    <?php if (!isAdmin()): ?>
    <div style="margin-bottom:12px;padding:10px;background:var(--hover);border-radius:var(--radius-sm);font-size:.8rem;">
        <?= icon('user') ?> <?= htmlspecialchars($_SESSION['mgo_user'] ?? '') ?>
        <span class="badge" style="background:var(--accent);color:#000;margin-left:4px;"><?= isViewer() ? '浏览' : '成员' ?></span>
    </div>
    <?php endif; ?>
    <ul class="nav">
        <?php foreach ($visibleNav as $key => $item): ?>
        <li><a href="<?= htmlspecialchars($item['url']) ?>" class="<?= $activeTab==$key?'active':'' ?>" data-spa><?= icon($item['icon']) ?> <?= htmlspecialchars($item['label']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="?logout=1" style="color:#e74c3c;"><?= icon('logout') ?> 退出</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="https://sadidc.com/aff/POLBAYNH" target="_blank" class="sf-link">
            <b>伤心的云服务器</b>
            <small>稳定可靠 · 性价比高</small>
        </a>
        <a href="https://ycvps.com/" target="_blank" class="sf-link">
            <b>银钗互联</b>
            <small>国内服务器 · 低延迟</small>
        </a>
    </div>
</div>

<div class="main">
    <div id="flashContainer">
    <?php if ($flash): ?>
        <div class="flash flash-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>
    </div>

    <div class="top-bar">
        <div style="display:flex;align-items:center;gap:12px;">
            <span class="hamburger" id="hamburgerBtn"><?= icon('bars') ?></span>
            <h2><?= PANEL_NAME_CN ?> <?= PANEL_VERSION ?>
            <?php if (!isAdmin()): ?>
                <small style="color:#888;font-size:.7rem;margin-left:8px;">（<?= isViewer()?'浏览账号':'成员账号' ?>）</small>
            <?php endif; ?>
            </h2>
        </div>
        <div class="header-actions">
            <a href="?restart=1&tab=<?= htmlspecialchars($activeTab) ?>" class="btn" data-spa><?= icon('power') ?> 重启面板</a>
            <a href="<?= PANEL_REPO ?>" target="_blank" class="btn"><?= icon('code') ?> 源码</a>
        </div>
    </div>

    <div id="tabContent"><?= $tabContent ?></div>

    <div class="footer">
        <?= PANEL_NAME_EN ?> (<?= PANEL_NAME_ABBR ?>) <?= PANEL_VERSION ?> © 2022-2026 <?= PANEL_TEAM ?> | BSD 3-Clause 开源协议 | <?= PANEL_AI_NOTE ?>
    </div>
</div>

<div class="modal-overlay" id="globalOverlay"></div>

<div class="modal" id="editorModal">
    <div class="modal-header" id="modalHeader">
        <span class="title" id="modalTitle">编辑文件</span>
        <span class="window-controls">
            <span id="mdPreviewToggle" style="display:none;" title="Markdown 预览"><?= icon('eye') ?></span>
            <span id="modalMinimize" title="最小化"><?= icon('window-min') ?></span>
            <span id="modalFullscreen" title="全屏"><?= icon('window-max') ?></span>
            <span id="modalClose" title="关闭"><?= icon('times') ?></span>
        </span>
    </div>
    <div class="modal-body">
        <textarea id="modalEditorTextarea"></textarea>
        <div id="mdPreviewWrap" class="md-preview-wrap" style="display:none;">
            <div id="mdPreviewContent" class="md-preview-content"></div>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn" id="modalCancelBtn">取消</button>
        <button class="btn btn-accent" id="modalSaveBtn"><?= icon('save') ?> 保存</button>
    </div>
</div>

<div class="modal" id="uploadModal">
    <div class="modal-header"><span class="title">上传文件</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body">
        <div class="drop-zone" id="dropZone">
            <?= icon('upload') ?>
            <p>点击选择文件，或将文件拖拽到这里</p>
            <input type="file" id="uploadInput" multiple style="display:none;">
        </div>
        <div class="up-progress" id="upProgress"></div>
    </div>
    <div class="modal-footer">
        <button class="btn" id="uploadCloseBtn">关闭</button>
        <button class="btn btn-accent" id="uploadStartBtn"><?= icon('upload') ?> 开始上传</button>
    </div>
</div>

<div class="modal" id="urlModal">
    <div class="modal-header"><span class="title">URL 下载文件</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body">
        <label>文件 URL</label>
        <input id="urlInput" placeholder="https://example.com/file.zip" autocomplete="off">
        <div class="up-progress" id="urlProgress"></div>
    </div>
    <div class="modal-footer">
        <button class="btn" id="urlCancelBtn">取消</button>
        <button class="btn btn-accent" id="urlConfirmBtn"><?= icon('cloud') ?> 确定</button>
    </div>
</div>

<div class="modal" id="compressModal">
    <div class="modal-header"><span class="title">压缩文件</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body">
        <label>压缩格式</label>
        <select id="compressFormat"><option value="zip">ZIP (.zip)</option></select>
        <label>密码（选填）</label>
        <input type="text" id="compressPassword" placeholder="留空不加密" autocomplete="off">
    </div>
    <div class="modal-footer">
        <button class="btn" id="compressCancelBtn">取消</button>
        <button class="btn btn-accent" id="compressConfirmBtn"><?= icon('archive') ?> 开始压缩</button>
    </div>
</div>

<div class="modal" id="extractModal">
    <div class="modal-header"><span class="title">解压文件</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body">
        <label>解压后文件夹名</label>
        <input id="extractName" placeholder="留空解压到当前目录" autocomplete="off">
        <label>密码（选填）</label>
        <input type="text" id="extractPassword" placeholder="如有密码请填写" autocomplete="off">
    </div>
    <div class="modal-footer">
        <button class="btn" id="extractCancelBtn">取消</button>
        <button class="btn btn-accent" id="extractConfirmBtn"><?= icon('unzip') ?> 开始解压</button>
    </div>
</div>

<div class="modal" id="tagModal">
    <div class="modal-header"><span class="title">标记与备注</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body">
        <label>颜色标记</label>
        <div class="color-picker-row" id="colorPickerRow">
            <div class="color-btn none" data-color="" title="无"></div>
            <div class="color-btn" data-color="red" style="background:var(--tag-red)" title="红"></div>
            <div class="color-btn" data-color="orange" style="background:var(--tag-orange)" title="橙"></div>
            <div class="color-btn" data-color="yellow" style="background:var(--tag-yellow)" title="黄"></div>
            <div class="color-btn" data-color="green" style="background:var(--tag-green)" title="绿"></div>
            <div class="color-btn" data-color="blue" style="background:var(--tag-blue)" title="蓝"></div>
            <div class="color-btn" data-color="purple" style="background:var(--tag-purple)" title="紫"></div>
        </div>
        <label style="margin-top:20px;">备注（最多100字）</label>
        <textarea id="tagNote" rows="3" placeholder="为文件添加备注..."></textarea>
        <label class="checkbox-line" style="margin-top:16px;">
            <input type="checkbox" id="tagStar"> 设为星标文件
        </label>
    </div>
    <div class="modal-footer">
        <button class="btn" id="tagCancelBtn">取消</button>
        <button class="btn btn-accent" id="tagSaveBtn"><?= icon('save') ?> 保存</button>
    </div>
</div>

<div class="modal" id="mediaModal">
    <div class="modal-header"><span class="title" id="mediaTitle">预览</span>
        <span class="window-controls"><span class="modal-close-x"><?= icon('times') ?></span></span></div>
    <div class="modal-body media-preview" id="mediaBody"></div>
</div>

<script>
/* ========== 工具函数 ========== */
function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function(c){
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
}
function jsEsc(s) { return String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'"); }
function formatSizeJs(b) {
    b = Number(b) || 0;
    if (b < 1024) return b + ' B';
    if (b < 1048576) return (b/1024).toFixed(1) + ' KB';
    if (b < 1073741824) return (b/1048576).toFixed(2) + ' MB';
    return (b/1073741824).toFixed(2) + ' GB';
}

/* ========== Markdown 渲染器 ========== */
function renderMarkdown(md) {
    var html = String(md)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    html = html.replace(/```([\s\S]*?)```/g, function(_, code){
        return '<pre><code>' + code.replace(/^[\r\n]+|[\r\n]+$/g,'') + '</code></pre>';
    });
    html = html.replace(/`([^`\n]+)`/g, '<code>$1</code>');
    html = html.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, '<img alt="$1" src="$2">');
    html = html.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
    html = html.replace(/^###### (.*)$/gm, '<h6>$1</h6>')
               .replace(/^##### (.*)$/gm, '<h5>$1</h5>')
               .replace(/^#### (.*)$/gm, '<h4>$1</h4>')
               .replace(/^### (.*)$/gm, '<h3>$1</h3>')
               .replace(/^## (.*)$/gm, '<h2>$1</h2>')
               .replace(/^# (.*)$/gm, '<h1>$1</h1>');
    html = html.replace(/^---$/gm, '<hr>');
    html = html.replace(/^&gt; (.*)$/gm, '<blockquote>$1</blockquote>');
    html = html.replace(/^[\-\*] (.*)$/gm, '<li>$1</li>');
    html = html.replace(/(<li>[\s\S]*?<\/li>)/g, function(m){ return '<ul>' + m + '</ul>'; });
    html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    html = html.replace(/(^|[^*])\*([^*]+)\*/g, '$1<em>$2</em>');
    html = html.replace(/~~([^~]+)~~/g, '<del>$1</del>');
    html = html.replace(/\n{2,}/g, '</p><p>');
    html = '<p>' + html + '</p>';
    html = html.replace(/<p>\s*<(h[1-6]|pre|blockquote|ul|hr)/g, '<$1');
    html = html.replace(/<\/(h[1-6]|pre|blockquote|ul|hr)>\s*<\/p>/g, '</$1>');
    return html;
}

/* ========== SPA 导航 ========== */
var AJAX_LOADING = false;
function loadTab(url, push) {
    if (push === undefined) push = true;
    var cont = document.getElementById('tabContent');
    if (!cont) { location.href = url; return; }
    cont.style.opacity = '0.5';
    fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'ajax=1')
        .then(function(r){ return r.text(); })
        .then(function(html){
            cont.innerHTML = html;
            cont.style.opacity = '1';
            if (push) history.pushState({url: url}, '', url);
            reinitScripts(cont);
            updateNavActive(url);
            window.scrollTo(0, 0);
        })
        .catch(function(){ cont.style.opacity = '1'; location.href = url; });
}
function reinitScripts(container) {
    container.querySelectorAll('script').forEach(function(oldScript){
        var s = document.createElement('script');
        for (var i = 0; i < oldScript.attributes.length; i++) s.setAttribute(oldScript.attributes[i].name, oldScript.attributes[i].value);
        s.textContent = oldScript.textContent;
        oldScript.parentNode.replaceChild(s, oldScript);
    });
}
function updateNavActive(url) {
    var tab = '';
    try { tab = new URL(url, location.href).searchParams.get('tab') || 'home'; } catch(e){}
    document.querySelectorAll('.sidebar .nav a').forEach(function(a){
        var href = a.getAttribute('href') || '';
        if (href.indexOf('tab=' + tab) !== -1 || (tab === 'home' && href === '?tab=home')) a.classList.add('active');
        else a.classList.remove('active');
    });
}
document.addEventListener('click', function(e){
    var a = e.target.closest('a[data-spa]');
    if (!a) return;
    if (a.target === '_blank') return;
    e.preventDefault();
    var href = a.getAttribute('href');
    if (href) loadTab(href);
});
window.addEventListener('popstate', function(e){
    if (e.state && e.state.url) loadTab(e.state.url, false);
    else loadTab(location.pathname + location.search, false);
});
var hb = document.getElementById('hamburgerBtn');
if (hb) hb.addEventListener('click', function(){
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('mobileOverlay').classList.toggle('active');
});
var mo = document.getElementById('mobileOverlay');
if (mo) mo.addEventListener('click', function(){
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('mobileOverlay').classList.remove('active');
});

/* ========== 弹窗 ========== */
var globalOverlay = document.getElementById('globalOverlay');
function openModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.add('show');
    globalOverlay.classList.add('show');
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (!m) return;
    m.classList.remove('show');
    if (!document.querySelector('.modal.show')) globalOverlay.classList.remove('show');
}
globalOverlay.addEventListener('click', function(){
    document.querySelectorAll('.modal.show').forEach(function(m){ m.classList.remove('show'); });
    globalOverlay.classList.remove('show');
});
document.querySelectorAll('.modal-close-x').forEach(function(el){
    el.addEventListener('click', function(){
        var m = el.closest('.modal');
        if (m) {
            if (m.id === 'mediaModal') { var v = m.querySelector('video, audio'); if (v) v.pause(); }
            if (m.id === 'terminalModal' && typeof stopTermPoll === 'function') stopTermPoll();
            closeModal(m.id);
        }
    });
});

/* ========== 代码编辑器 ========== */
var editorInstance = null;
var currentEditPath = '';
var isMinimized = false, isFullscreen = false;
var CODE_HIGHLIGHT = <?= $codeHighlight ? 'true' : 'false' ?>;

var _cmLoaded = false, _cmLoading = null;
function ensureCodeMirror() {
    if (_cmLoaded) return Promise.resolve(true);
    if (_cmLoading) return _cmLoading;
    var css = [
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css'
    ];
    css.forEach(function(h){ var l=document.createElement('link'); l.rel='stylesheet'; l.href=h; document.head.appendChild(l); });
    function load(src){ return new Promise(function(res, rej){ var s=document.createElement('script'); s.src=src; s.onload=res; s.onerror=rej; document.head.appendChild(s); }); }
    _cmLoading = load('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js')
        .then(function(){ return load('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/xml/xml.min.js'); })
        .then(function(){ return load('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/htmlmixed/htmlmixed.min.js'); })
        .then(function(){ return load('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js'); })
        .then(function(){ return load('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/css/css.min.js'); })
        .then(function(){ return load('https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/php/php.min.js'); })
        .then(function(){ _cmLoaded = true; return true; })
        .catch(function(){ _cmLoaded = false; _cmLoading = null; return false; });
    return _cmLoading;
}

function openEditorModal(path) {
    currentEditPath = path;
    document.getElementById('modalTitle').textContent = '编辑: ' + path;
    var isMd = /\.(md|markdown)$/i.test(path);
    var toggle = document.getElementById('mdPreviewToggle');
    if (toggle) toggle.style.display = isMd ? '' : 'none';
    var previewWrap = document.getElementById('mdPreviewWrap');
    if (previewWrap) previewWrap.style.display = 'none';
    var ta = document.getElementById('modalEditorTextarea');
    if (ta) ta.style.display = '';
    var cmWrap = document.querySelector('#editorModal .CodeMirror');
    if (cmWrap) cmWrap.style.display = '';
    openModal('editorModal');

    fetch('?tab=files&fm_action=fetch_content&path=' + encodeURIComponent(path))
        .then(function(r){ if (!r.ok) throw new Error('无法读取文件'); return r.text(); })
        .then(function(content){
            ta.value = content;
            var mp = document.getElementById('mdPreviewContent');
            if (mp && isMd) mp.innerHTML = renderMarkdown(content);
            if (!CODE_HIGHLIGHT) {
                if (editorInstance) { editorInstance.toTextArea(); editorInstance = null; }
                return;
            }
            ensureCodeMirror().then(function(ok){
                if (!ok) return;
                if (editorInstance) { editorInstance.setValue(content); editorInstance.refresh(); return; }
                var ext = path.split('.').pop().toLowerCase();
                var mode = 'text';
                if (ext === 'php') mode = 'php';
                else if (ext === 'js') mode = 'javascript';
                else if (ext === 'css') mode = 'css';
                else if (ext === 'html' || ext === 'htm') mode = 'htmlmixed';
                else if (ext === 'xml' || ext === 'svg') mode = 'xml';
                else if (ext === 'md' || ext === 'markdown') mode = 'markdown';
                else if (ext === 'json') mode = {name:'javascript', json:true};
                editorInstance = CodeMirror.fromTextArea(ta, {
                    lineNumbers: true, mode: mode, theme: 'dracula',
                    indentUnit: 4, tabSize: 4, lineWrapping: true,
                    extraKeys: {"Ctrl-S": function(){ saveModalContent(); }}
                });
                setTimeout(function(){ if (editorInstance) editorInstance.refresh(); }, 80);
            });
        })
        .catch(function(err){ alert('加载失败: ' + err.message); closeModal('editorModal'); });
}

function saveModalContent() {
    if (!currentEditPath) return;
    var wrap = document.getElementById('mdPreviewWrap');
    var content;
    if (wrap && wrap.style.display !== 'none' && !editorInstance) {
        var ta = document.getElementById('modalEditorTextarea');
        content = ta ? ta.value : '';
    } else {
        content = editorInstance ? editorInstance.getValue() : (document.getElementById('modalEditorTextarea') ? document.getElementById('modalEditorTextarea').value : '');
    }
    fetch('?tab=files&fm_action=save_content&json=1', {
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'path=' + encodeURIComponent(currentEditPath) + '&content=' + encodeURIComponent(content)
    }).then(function(r){ return r.json(); }).then(function(d){
        if (d.ok) {
            alert('文件已保存');
            closeModal('editorModal');
            loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : '')));
        } else alert('保存失败: ' + d.msg);
    });
}
document.getElementById('modalSaveBtn').addEventListener('click', saveModalContent);
document.getElementById('modalCancelBtn').addEventListener('click', function(){ closeModal('editorModal'); });
document.getElementById('modalClose').addEventListener('click', function(){ closeModal('editorModal'); });
document.getElementById('modalMinimize').addEventListener('click', function(){
    var m = document.getElementById('editorModal');
    m.classList.toggle('minimized');
    isMinimized = m.classList.contains('minimized');
    if (isMinimized) { m.style.width = 'auto'; m.style.left = 'auto'; m.style.top = 'auto'; m.style.transform = 'none'; m.style.bottom = '20px'; m.style.right = '20px'; }
    else { m.style.bottom = ''; m.style.right = ''; m.style.left = '50%'; m.style.top = '50%'; m.style.transform = 'translate(-50%,-50%)'; m.style.width = '80vw'; setTimeout(function(){ if (editorInstance) editorInstance.refresh(); }, 100); }
});
document.getElementById('modalFullscreen').addEventListener('click', function(){
    var m = document.getElementById('editorModal');
    m.classList.toggle('fullscreen');
    isFullscreen = m.classList.contains('fullscreen');
    if (isFullscreen) { m.style.left = '0'; m.style.top = '0'; m.style.transform = 'none'; m.style.width = '100vw'; }
    else { m.style.left = '50%'; m.style.top = '50%'; m.style.transform = 'translate(-50%,-50%)'; m.style.width = '80vw'; }
    setTimeout(function(){ if (editorInstance) editorInstance.refresh(); }, 100);
});

/* Markdown 预览切换 */
(function(){
    var btn = document.getElementById('mdPreviewToggle');
    if (!btn) return;
    btn.addEventListener('click', function(){
        var wrap = document.getElementById('mdPreviewWrap');
        var cm = document.querySelector('#editorModal .CodeMirror');
        var ta = document.getElementById('modalEditorTextarea');
        var content = editorInstance ? editorInstance.getValue() : (ta ? ta.value : '');
        var isPreview = wrap.style.display !== 'none';
        if (isPreview) {
            wrap.style.display = 'none';
            if (cm) cm.style.display = '';
            if (ta) ta.style.display = '';
            if (editorInstance) setTimeout(function(){ editorInstance.refresh(); }, 50);
        } else {
            document.getElementById('mdPreviewContent').innerHTML = renderMarkdown(content);
            wrap.style.display = 'block';
            if (cm) cm.style.display = 'none';
            if (ta) ta.style.display = 'none';
        }
    });
    var ta = document.getElementById('modalEditorTextarea');
    if (ta) ta.addEventListener('input', function(){
        var wrap = document.getElementById('mdPreviewWrap');
        if (wrap && wrap.style.display !== 'none') {
            document.getElementById('mdPreviewContent').innerHTML = renderMarkdown(ta.value);
        }
    });
})();

/* ========== 上传 / URL / 压缩 / 解压 / 标记 ========== */
var pendingFiles = [];
function openUploadModal() {
    pendingFiles = [];
    document.getElementById('upProgress').innerHTML = '';
    document.getElementById('uploadInput').value = '';
    openModal('uploadModal');
}
document.getElementById('uploadCloseBtn').addEventListener('click', function(){ closeModal('uploadModal'); });
document.getElementById('dropZone').addEventListener('click', function(){ document.getElementById('uploadInput').click(); });
document.getElementById('uploadInput').addEventListener('change', function(e){
    pendingFiles = Array.prototype.slice.call(e.target.files);
    renderPending();
});
function renderPending() {
    var p = document.getElementById('upProgress');
    if (!pendingFiles.length) { p.innerHTML = ''; return; }
    p.innerHTML = '<div style="margin-bottom:8px;font-weight:500;">待上传 ' + pendingFiles.length + ' 个文件：</div>' +
        pendingFiles.map(function(f){ return '<div class="up-file">📄 ' + escapeHtml(f.name) + ' <span style="color:#888">(' + formatSizeJs(f.size) + ')</span></div>'; }).join('');
}
(function(){
    var dz = document.getElementById('dropZone');
    if (!dz) return;
    ['dragenter','dragover'].forEach(function(ev){ dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.add('dragover'); }); });
    ['dragleave','drop'].forEach(function(ev){ dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.remove('dragover'); }); });
    dz.addEventListener('drop', function(e){ pendingFiles = Array.prototype.slice.call(e.dataTransfer.files); renderPending(); });
})();
document.getElementById('uploadStartBtn').addEventListener('click', function(){
    if (!pendingFiles.length) { alert('请先选择文件'); return; }
    var fd = new FormData();
    fd.append('path', (typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : ''));
    pendingFiles.forEach(function(f){ fd.append('upload_file[]', f); });
    var xhr = new XMLHttpRequest();
    var p = document.getElementById('upProgress');
    xhr.upload.onprogress = function(e){
        if (e.lengthComputable) {
            var pct = Math.round(e.loaded / e.total * 100);
            p.innerHTML = '<div class="progress-bar"><div class="progress-fill" style="width:' + pct + '%"></div></div><div style="text-align:center;margin-top:6px;">' + pct + '%</div>';
        }
    };
    xhr.onload = function(){
        try {
            var d = JSON.parse(xhr.responseText);
            alert(d.msg || '完成');
            if (d.ok) { closeModal('uploadModal'); loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : ''))); }
        } catch(e) { alert('上传完成'); closeModal('uploadModal'); loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : ''))); }
    };
    xhr.onerror = function(){ alert('上传失败'); };
    xhr.open('POST', '?tab=files&fm_action=upload&json=1');
    xhr.send(fd);
});

function openUrlModal() {
    document.getElementById('urlInput').value = '';
    document.getElementById('urlProgress').innerHTML = '';
    openModal('urlModal');
    setTimeout(function(){ document.getElementById('urlInput').focus(); }, 100);
}
document.getElementById('urlCancelBtn').addEventListener('click', function(){ closeModal('urlModal'); });
document.getElementById('urlConfirmBtn').addEventListener('click', function(){
    var url = document.getElementById('urlInput').value.trim();
    if (!url) { alert('请输入URL'); return; }
    var p = document.getElementById('urlProgress');
    p.innerHTML = '<div class="spinner"></div> 正在下载，请稍候...';
    fetch('?tab=files&fm_action=url_download&json=1', {
        method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : '')) + '&url=' + encodeURIComponent(url)
    }).then(function(r){ return r.json(); }).then(function(d){
        if (d.ok) {
            p.innerHTML = '<div style="color:#2e7d32;">✅ ' + escapeHtml(d.msg) + '</div>';
            setTimeout(function(){ closeModal('urlModal'); loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : ''))); }, 700);
        } else p.innerHTML = '<div style="color:#c62828;">❌ ' + escapeHtml(d.msg) + '</div>';
    }).catch(function(e){ p.innerHTML = '<div style="color:#c62828;">❌ ' + escapeHtml(e.message) + '</div>'; });
});

var compressTarget = '';
function openCompressModal(path) {
    compressTarget = path;
    document.getElementById('compressPassword').value = '';
    openModal('compressModal');
}
document.getElementById('compressCancelBtn').addEventListener('click', function(){ closeModal('compressModal'); });
document.getElementById('compressConfirmBtn').addEventListener('click', function(){
    var pw = document.getElementById('compressPassword').value;
    var fmt = document.getElementById('compressFormat').value;
    fmPost('compress', compressTarget, {password: pw, format: fmt}, function(d){
        alert(d.msg);
        if (d.ok) { closeModal('compressModal'); loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : ''))); }
    });
});

var extractTarget = '';
function openExtractModal(path) {
    extractTarget = path;
    document.getElementById('extractName').value = path.split('/').pop().replace(/\.zip$/i, '');
    document.getElementById('extractPassword').value = '';
    openModal('extractModal');
}
document.getElementById('extractCancelBtn').addEventListener('click', function(){ closeModal('extractModal'); });
document.getElementById('extractConfirmBtn').addEventListener('click', function(){
    var name = document.getElementById('extractName').value.trim();
    var pw = document.getElementById('extractPassword').value;
    fmPost('extract', extractTarget, {target_name: name, password: pw}, function(d){
        alert(d.msg);
        if (d.ok) { closeModal('extractModal'); loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : ''))); }
    });
});

var tagTarget = '';
var selectedColor = '';
function openTagModal(path, focusNote) {
    tagTarget = path;
    var meta = {};
    try { meta = (typeof FILE_META !== 'undefined' ? FILE_META : {})[path] || {}; } catch(e){ meta = {}; }
    selectedColor = meta.color || '';
    document.getElementById('tagNote').value = meta.note || '';
    document.getElementById('tagStar').checked = !!meta.star;
    document.querySelectorAll('#colorPickerRow .color-btn').forEach(function(b){ b.classList.toggle('selected', b.dataset.color === selectedColor); });
    openModal('tagModal');
    if (focusNote) setTimeout(function(){ document.getElementById('tagNote').focus(); }, 100);
}
document.querySelectorAll('#colorPickerRow .color-btn').forEach(function(b){
    b.addEventListener('click', function(){
        selectedColor = b.dataset.color;
        document.querySelectorAll('#colorPickerRow .color-btn').forEach(function(x){ x.classList.remove('selected'); });
        b.classList.add('selected');
    });
});
document.getElementById('tagCancelBtn').addEventListener('click', function(){ closeModal('tagModal'); });
document.getElementById('tagSaveBtn').addEventListener('click', function(){
    var note = document.getElementById('tagNote').value;
    var star = document.getElementById('tagStar').checked;
    var body = 'path=' + encodeURIComponent(tagTarget) + '&note=' + encodeURIComponent(note) + '&color=' + encodeURIComponent(selectedColor);
    fetch('?tab=files&fm_action=set_note&json=1', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body})
        .then(function(r){ return r.json(); })
        .then(function(){
            var meta = (typeof FILE_META !== 'undefined' ? FILE_META : {})[tagTarget] || {};
            if (!!meta.star !== star) {
                return fetch('?tab=files&fm_action=set_star&json=1', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: 'path=' + encodeURIComponent(tagTarget)});
            }
            return null;
        })
        .then(function(){
            closeModal('tagModal');
            loadTab('?tab=files&path=' + encodeURIComponent((typeof CURRENT_PATH !== 'undefined' ? CURRENT_PATH : '')));
        });
});

function openMediaPreview(path) {
    var ext = path.split('.').pop().toLowerCase();
    var src = '?tab=files&fm_action=raw&path=' + encodeURIComponent(path);
    var body = '';
    if (['jpg','jpeg','png','gif','webp','bmp','svg','ico'].indexOf(ext) !== -1) body = '<img src="' + src + '" alt="">';
    else if (['mp4','webm','ogv','mov'].indexOf(ext) !== -1) body = '<video src="' + src + '" controls autoplay></video>';
    else if (['mp3','wav','ogg','m4a','flac'].indexOf(ext) !== -1) body = '<div style="font-size:3rem;color:var(--accent);margin-bottom:16px;">🎵</div><audio src="' + src + '" controls autoplay></audio>';
    else { alert('不支持预览此类型文件'); return; }
    document.getElementById('mediaTitle').textContent = path.split('/').pop();
    document.getElementById('mediaBody').innerHTML = body;
    openModal('mediaModal');
}

/* ========== 节点管理 ========== */
var nodeCfg = null;
var nodeFilesPath = '';
var nodeEditPath = '';

function nodeBuildUrl(action, params) {
    if (!nodeCfg) return '';
    var base = nodeCfg.api_url;
    var sep = base.indexOf('?') === -1 ? '?' : '&';
    var url = base + sep + 'api=1&action=' + encodeURIComponent(action) + '&token=' + encodeURIComponent(nodeCfg.token);
    if (params) for (var k in params) url += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
    return url;
}
function nodeGet(action, params) {
    return fetch(nodeBuildUrl(action, params), {cache:'no-store'}).then(function(r){ return r.json(); });
}
function nodePost(action, params) {
    var body = '';
    for (var k in (params || {})) body += (body ? '&' : '') + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
    return fetch(nodeBuildUrl(action), {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body
    }).then(function(r){ return r.json(); });
}
function openAddNodeModal() { openModal('addNodeModal'); }
function openNodeManage(nodeId, nodeName) {
    document.getElementById('nodeManageTitle').textContent = '管理节点: ' + nodeName;
    document.querySelectorAll('.node-tab').forEach(function(t){ t.classList.remove('active'); });
    var ov = document.querySelector('.node-tab[data-tab="overview"]');
    if (ov) ov.classList.add('active');
    openModal('nodeManageModal');
    document.getElementById('nodePanel').innerHTML = '<div class="spinner"></div> 连接节点...';
    nodeCfg = null;
    fetch('?node_ajax=' + nodeId + '&sub_action=config')
        .then(function(r){ return r.json(); })
        .then(function(d){
            if (!d.ok) {
                document.getElementById('nodePanel').innerHTML = '<p style="color:#e74c3c;">' + escapeHtml(d.msg || '获取节点配置失败') + '</p>';
                return;
            }
            nodeCfg = d.data;
            loadNodeOverview();
        })
        .catch(function(e){
            document.getElementById('nodePanel').innerHTML = '<p style="color:#e74c3c;">请求失败: ' + escapeHtml(e.message) + '</p>';
        });
}
document.querySelectorAll('.node-tab').forEach(function(btn){
    btn.addEventListener('click', function(){
        if (!nodeCfg) return;
        document.querySelectorAll('.node-tab').forEach(function(t){ t.classList.remove('active'); });
        this.classList.add('active');
        var tab = this.dataset.tab;
        if (tab === 'overview') loadNodeOverview();
        else if (tab === 'files') loadNodeFiles('');
        else if (tab === 'logs') loadNodeLogs();
        else if (tab === 'settings') loadNodeSettings();
    });
});
function loadNodeOverview() {
    var panel = document.getElementById('nodePanel');
    panel.innerHTML = '<div class="spinner"></div> 加载中...';
    Promise.all([nodeGet('info'), nodeGet('stats', {days: 3})])
        .then(function(rs){
            var info = rs[0], stats = rs[1];
            if (!info.ok) { panel.innerHTML = '<p style="color:#e74c3c;">连接失败: ' + escapeHtml(info.msg || '') + '</p>'; return; }
            var i = info.data || {};
            var st = i.storage || {};
            var ss = (stats && stats.data) || {};
            var html = '<h4 style="margin-bottom:12px;">📊 节点信息</h4><table>';
            html += '<tr><td>名称</td><td><b>' + escapeHtml(nodeCfg.name) + '</b></td></tr>';
            html += '<tr><td>版本</td><td>' + escapeHtml(i.version || '-') + '</td></tr>';
            html += '<tr><td>时区</td><td>' + escapeHtml(i.timezone || '-') + '</td></tr>';
            html += '<tr><td>服务器时间</td><td>' + escapeHtml(i.server_time || '-') + '</td></tr>';
            html += '<tr><td>PHP 版本</td><td>' + escapeHtml(i.php_version || '-') + '</td></tr>';
            html += '<tr><td>操作系统</td><td>' + escapeHtml(i.os || '-') + '</td></tr></table>';
            if (st.total) {
                var pct = Math.min(100, st.percent || 0);
                html += '<h4 style="margin-top:20px;">💾 存储空间</h4>';
                html += '<div class="progress-bar"><div class="progress-fill" style="width:' + pct + '%"></div></div>';
                html += '<div style="display:flex;justify-content:space-between;margin-top:6px;font-size:.85rem;flex-wrap:wrap;gap:8px;">';
                html += '<span>' + formatSizeJs(st.used) + ' / ' + formatSizeJs(st.total) + ' (' + pct + '%)</span>';
                html += '<span>剩余 ' + formatSizeJs(st.free) + '</span></div>';
            }
            html += '<h4 style="margin-top:20px;">📝 备忘</h4>';
            html += '<textarea id="nodeNoteInput" rows="2" style="width:100%;">' + escapeHtml(i.note || '') + '</textarea>';
            html += '<button class="btn btn-accent" style="margin-top:8px;" onclick="nodeSaveNote()">保存备忘</button>';
            panel.innerHTML = html;
        })
        .catch(function(e){
            panel.innerHTML = '<p style="color:#e74c3c;">请求失败: ' + escapeHtml(e.message) + '</p>';
        });
}
function nodeSaveNote() {
    var note = document.getElementById('nodeNoteInput').value;
    nodePost('note', {note: note}).then(function(d){ alert(d.ok ? '已保存' : (d.msg || '保存失败')); });
}
function loadNodeFiles(path) {
    nodeFilesPath = path || '';
    var panel = document.getElementById('nodePanel');
    panel.innerHTML = '<div class="spinner"></div> 加载中...';
    nodeGet('files', {path: nodeFilesPath})
        .then(function(d){
            if (!d.ok) { panel.innerHTML = '<p style="color:#e74c3c;">' + escapeHtml(d.msg || '加载失败') + '</p>'; return; }
            var items = (d.data && d.data.items) || [];
            var html = '<div class="path-nav"><a href="#" onclick="loadNodeFiles(\'\'); return false;">🏠 根目录</a>';
            if (nodeFilesPath) {
                var parts = nodeFilesPath.split('/').filter(function(p){ return p; });
                var cum = '';
                parts.forEach(function(p, i){
                    cum += (i === 0 ? '' : '/') + p;
                    html += ' / <a href="#" onclick="loadNodeFiles(\'' + jsEsc(cum) + '\'); return false;">' + escapeHtml(p) + '</a>';
                });
            }
            html += '</div>';
            html += '<div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;">';
            html += '<button class="btn btn-accent" onclick="nodeNewItem(\'file\')">+ 新建文件</button>';
            html += '<button class="btn" onclick="nodeNewItem(\'dir\')">+ 新建文件夹</button>';
            html += '<button class="btn" onclick="loadNodeFiles(\'' + jsEsc(nodeFilesPath) + '\')">刷新</button></div>';
            html += '<div class="file-list">';
            if (!items.length) html += '<p style="color:#888;">空目录</p>';
            items.forEach(function(item){
                var ip = jsEsc(item.path || '');
                html += '<div class="file-item"><span class="fname">';
                if (item.is_dir) {
                    html += '📁 <a href="#" onclick="loadNodeFiles(\'' + ip + '\'); return false;">' + escapeHtml(item.name) + '</a>';
                } else {
                    html += '📄 ' + escapeHtml(item.name) + ' <small style="color:#888;">(' + formatSizeJs(item.size) + ')</small>';
                }
                html += '</span><span class="file-actions">';
                if (!item.is_dir) {
                    html += '<a href="#" class="btn mini" onclick="nodeEditFile(\'' + ip + '\'); return false;">编辑</a>';
                    html += '<a href="#" class="btn mini" onclick="nodeDownloadFile(\'' + ip + '\'); return false;">下载</a>';
                }
                html += '<a href="#" class="btn mini" style="color:#e74c3c;" onclick="nodeDeleteFile(\'' + ip + '\'); return false;">删除</a>';
                html += '</span></div>';
            });
            html += '</div>';
            panel.innerHTML = html;
        })
        .catch(function(e){
            panel.innerHTML = '<p style="color:#e74c3c;">请求失败: ' + escapeHtml(e.message) + '</p>';
        });
}
function nodeNewItem(type) {
    var name = prompt(type === 'dir' ? '新文件夹名:' : '新文件名:');
    if (!name) return;
    nodePost('file_create', {path: nodeFilesPath, name: name, type: type}).then(function(d){
        if (d.ok) loadNodeFiles(nodeFilesPath);
        else alert(d.msg || '创建失败');
    });
}
function nodeEditFile(path) {
    nodeGet('file_get', {path: path}).then(function(d){
        if (!d.ok) { alert(d.msg || '读取失败'); return; }
        nodeEditPath = path;
        document.getElementById('nodeEditTitle').textContent = '编辑: ' + path;
        document.getElementById('nodeEditContent').value = (d.data && d.data.content) || '';
        openModal('nodeEditModal');
    });
}
var nodeEditSaveBtn = document.getElementById('nodeEditSaveBtn');
if (nodeEditSaveBtn) nodeEditSaveBtn.addEventListener('click', function(){
    if (!nodeEditPath) return;
    var content = document.getElementById('nodeEditContent').value;
    nodePost('file_put', {path: nodeEditPath, content: content}).then(function(d){
        if (d.ok) { alert('已保存'); closeModal('nodeEditModal'); }
        else alert(d.msg || '保存失败');
    });
});
function nodeDeleteFile(path) {
    if (!confirm('确认删除 ' + path + '？')) return;
    nodePost('file_delete', {path: path}).then(function(d){
        if (d.ok) loadNodeFiles(nodeFilesPath);
        else alert(d.msg || '删除失败');
    });
}
function nodeDownloadFile(path) {
    var url = nodeBuildUrl('file_raw', {path: path});
    fetch(url, {cache:'no-store'}).then(function(r){
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.blob();
    }).then(function(blob){
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = path.split('/').pop();
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function(){ URL.revokeObjectURL(a.href); }, 1000);
    }).catch(function(e){ alert('下载失败: ' + e.message); });
}
function loadNodeLogs() {
    var panel = document.getElementById('nodePanel');
    panel.innerHTML = '<div class="spinner"></div> 加载中...';
    nodeGet('logs', {limit: 50}).then(function(d){
        if (!d.ok) { panel.innerHTML = '<p style="color:#e74c3c;">' + escapeHtml(d.msg || '加载失败') + '</p>'; return; }
        var logs = d.data || [];
        var html = '<div style="margin-bottom:12px;"><button class="btn" onclick="loadNodeLogs()">刷新</button></div>';
        if (!logs.length) { panel.innerHTML = html + '<p style="color:#888;">暂无日志</p>'; return; }
        html += '<div style="overflow-x:auto;"><table><tr><th>时间</th><th>动作</th><th>详情</th><th>IP</th></tr>';
        logs.forEach(function(l){
            html += '<tr><td>' + escapeHtml(l.time || '') + '</td><td>' + escapeHtml(l.action || '') + '</td><td>' + escapeHtml(l.details || '') + '</td><td>' + escapeHtml(l.ip || '') + '</td></tr>';
        });
        html += '</table></div>';
        panel.innerHTML = html;
    }).catch(function(e){
        panel.innerHTML = '<p style="color:#e74c3c;">请求失败: ' + escapeHtml(e.message) + '</p>';
    });
}
function loadNodeSettings() {
    var panel = document.getElementById('nodePanel');
    panel.innerHTML = '<div class="spinner"></div> 加载中...';
    nodeGet('setting').then(function(d){
        if (!d.ok) { panel.innerHTML = '<p style="color:#e74c3c;">' + escapeHtml(d.msg || '获取失败') + '</p>'; return; }
        var data = d.data || {};
        var html = '<h4>节点设置</h4>';
        html += '<label>时区</label>';
        html += '<input type="text" id="nodeTimezone" value="' + escapeHtml(data.timezone || '') + '" placeholder="Asia/Shanghai">';
        html += '<button class="btn btn-accent" style="margin-top:12px;" onclick="nodeSaveTimezone()">保存时区</button>';
        html += '<h4 style="margin-top:24px;">版本信息</h4><table>';
        html += '<tr><td>被控端版本</td><td><b>' + escapeHtml(data.version || '-') + '</b></td></tr>';
        html += '<tr><td>API 版本</td><td>' + escapeHtml(data.api_version || '-') + '</td></tr>';
        html += '</table>';
        panel.innerHTML = html;
    }).catch(function(e){
        panel.innerHTML = '<p style="color:#e74c3c;">请求失败: ' + escapeHtml(e.message) + '</p>';
    });
}
function nodeSaveTimezone() {
    var tz = document.getElementById('nodeTimezone').value.trim();
    if (!tz) return;
    nodePost('setting', {key: 'timezone', value: tz}).then(function(d){
        if (d.ok) alert('已保存');
        else alert(d.msg || '保存失败');
    });
}

/* ========== 初始化 ========== */
updateNavActive(location.href);
if (typeof bindFileActions === 'function') bindFileActions();
</script>
</body>
</html>