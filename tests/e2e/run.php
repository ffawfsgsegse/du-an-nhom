<?php
declare(strict_types=1);

define('E2E_ROOT', __DIR__);
define('PROJECT_ROOT', dirname(__DIR__, 2));

require_once E2E_ROOT . '/lib/Assertions.php';
require_once E2E_ROOT . '/lib/TestRegistry.php';
require_once E2E_ROOT . '/lib/CgiClient.php';
require_once E2E_ROOT . '/lib/DbFixture.php';

/**
 * @return array{tier:?int, feature:?string, filter:?string, list:bool, dry_run:bool, php_cgi:string, tmp_base:string}
 */
function parseCliOptions(array $argv): array
{
    $defaultCgi = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
    $envTmp = getenv('E2E_TMP_DIR');
    $defaultTmp = ($envTmp !== false && $envTmp !== '') ? $envTmp : sys_get_temp_dir();

    $opts = [
        'tier' => null,
        'feature' => null,
        'filter' => null,
        'list' => false,
        'dry_run' => false,
        'php_cgi' => $defaultCgi,
        'tmp_base' => $defaultTmp,
    ];

    $args = array_slice($argv, 1);
    $count = count($args);
    for ($i = 0; $i < $count; $i++) {
        $arg = $args[$i];
        if ($arg === '--list') {
            $opts['list'] = true;
            continue;
        }
        if ($arg === '--dry-run') {
            $opts['dry_run'] = true;
            continue;
        }
        if ($arg === '--help' || $arg === '-h') {
            echo "Usage: php tests/e2e/run.php [--tier=1|2|3|4|all] [--feature=<name>] [--filter=<substr>] [--list] [--dry-run] [--php-cgi=<path>]\n";
            exit(0);
        }

        $key = null;
        $val = null;
        if (str_starts_with($arg, '--') && str_contains($arg, '=')) {
            [$key, $val] = explode('=', substr($arg, 2), 2);
        } elseif (str_starts_with($arg, '--') && $i + 1 < $count) {
            $key = substr($arg, 2);
            $val = $args[++$i];
        } else {
            fwrite(STDERR, "[ERROR] Unknown or incomplete argument: {$arg}\n");
            exit(1);
        }

        switch ($key) {
            case 'tier':
                if ($val === 'all') {
                    $opts['tier'] = null;
                } elseif (in_array($val, ['1', '2', '3', '4'], true)) {
                    $opts['tier'] = (int)$val;
                } else {
                    fwrite(STDERR, "[ERROR] Invalid --tier value '{$val}'. Expected 1, 2, 3, 4, or all.\n");
                    exit(1);
                }
                break;
            case 'feature':
                $allowed = array_merge(TestRegistry::FEATURES, ['cross', 'scenario']);
                if (!in_array($val, $allowed, true)) {
                    fwrite(STDERR, "[ERROR] Unknown --feature '{$val}'. Allowed: " . implode(', ', $allowed) . "\n");
                    exit(1);
                }
                $opts['feature'] = $val;
                break;
            case 'filter':
                $opts['filter'] = $val;
                break;
            case 'php-cgi':
                $opts['php_cgi'] = $val;
                break;
            case 'tmp-dir':
                $opts['tmp_base'] = $val;
                break;
            default:
                fwrite(STDERR, "[ERROR] Unknown option: --{$key}\n");
                exit(1);
        }
    }

    return $opts;
}

/**
 * @return array{registry:TestRegistry, suite_files:string[]}
 */
function discoverAndLoadSuites(): array
{
    $registry = new TestRegistry();
    $suiteFiles = [];
    foreach ([1, 2, 3, 4] as $tier) {
        $files = glob(E2E_ROOT . DIRECTORY_SEPARATOR . 'suites' . DIRECTORY_SEPARATOR . "tier{$tier}" . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files, SORT_STRING);
        foreach ($files as $file) {
            $suiteFiles[] = $file;
            $loader = require $file;
            if (!is_callable($loader)) {
                throw new \RuntimeException("Suite file must return a callable(TestRegistry): {$file}");
            }
            $loader($registry);
        }
    }
    return ['registry' => $registry, 'suite_files' => $suiteFiles];
}

function lintPhpFile(string $file): ?string
{
    $proc = proc_open(
        [PHP_BINARY, '-l', $file],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        PROJECT_ROOT
    );
    if (!is_resource($proc)) {
        return "Unable to invoke php -l for {$file}";
    }
    fclose($pipes[0]);
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($proc);
    if ($rc !== 0) {
        return trim($err !== '' ? $err : $out);
    }
    return null;
}

function removeDirRecursive(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            removeDirRecursive($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function createWritableTempDir(string $baseDir): string
{
    if (!is_dir($baseDir) && !@mkdir($baseDir, 0777, true) && !is_dir($baseDir)) {
        throw new \RuntimeException("Cannot create base temp directory: {$baseDir}");
    }
    $tmpDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . '3dph_e2e_' . bin2hex(random_bytes(6));
    if (!@mkdir($tmpDir, 0777, true) && !is_dir($tmpDir)) {
        throw new \RuntimeException("Cannot create temp session directory: {$tmpDir}");
    }
    $probe = $tmpDir . DIRECTORY_SEPARATOR . 'probe.tmp';
    if (@file_put_contents($probe, 'ok') === false || @file_get_contents($probe) !== 'ok') {
        removeDirRecursive($tmpDir);
        throw new \RuntimeException("Temp session directory is not writable: {$tmpDir}");
    }
    @unlink($probe);
    return $tmpDir;
}

$opts = parseCliOptions($argv);
['registry' => $registry, 'suite_files' => $suiteFiles] = discoverAndLoadSuites();

if ($opts['list']) {
    $tests = $registry->filter($opts['tier'], $opts['feature'], $opts['filter']);
    foreach ($tests as $t) {
        echo sprintf("[T%d][%-10s] %-12s %s\n", $t['tier'], $t['feature'], $t['id'], $t['title']);
    }
    echo "\n--- Coverage Summary ---\n";
    $counts = $registry->counts();
    foreach ([1, 2, 3, 4] as $tierNum) {
        $tierTotal = $counts['by_tier'][$tierNum] ?? 0;
        if ($tierTotal === 0 && $tierNum > 2) {
            continue;
        }
        $parts = [];
        $featureKeys = $tierNum <= 2
            ? TestRegistry::FEATURES
            : array_merge(TestRegistry::FEATURES, ['cross', 'scenario']);
        foreach ($featureKeys as $f) {
            $c = $counts['by_tier_feature'][$tierNum][$f] ?? 0;
            if ($c > 0 || $tierNum <= 2) {
                $parts[] = "{$f}={$c}";
            }
        }
        echo "Tier {$tierNum} (total={$tierTotal}): " . implode(', ', $parts) . "\n";
    }
    echo "Filtered tests: " . count($tests) . " / Total registered: {$counts['total']}\n";
    exit(0);
}

if ($opts['dry_run']) {
    echo "=== E2E Dry-Run Verification ===\n";
    $allPhpFiles = array_merge(
        [
            E2E_ROOT . DIRECTORY_SEPARATOR . 'run.php',
            E2E_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'Assertions.php',
            E2E_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'TestRegistry.php',
            E2E_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'CgiClient.php',
            E2E_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'DbFixture.php',
        ],
        $suiteFiles
    );

    $lintErrors = [];
    foreach ($allPhpFiles as $phpFile) {
        $err = lintPhpFile($phpFile);
        if ($err !== null) {
            $lintErrors[] = "{$phpFile}: {$err}";
        }
    }
    if ($lintErrors !== []) {
        fwrite(STDERR, "[FAIL] PHP syntax lint failed:\n - " . implode("\n - ", $lintErrors) . "\n");
        exit(1);
    }
    echo '[OK] PHP syntax lint passed for ' . count($allPhpFiles) . " files.\n";

    if (!is_file($opts['php_cgi'])) {
        fwrite(STDERR, "[FAIL] php-cgi executable not found: {$opts['php_cgi']}\n");
        exit(1);
    }
    echo "[OK] php-cgi found: {$opts['php_cgi']}\n";

    $tmpDir = createWritableTempDir($opts['tmp_base']);
    try {
        echo "[OK] Temp session/upload directory writable: {$tmpDir}\n";
    } finally {
        removeDirRecursive($tmpDir);
    }

    $thresholdTiers = $opts['tier'] === null ? [1, 2, 3, 4] : [$opts['tier']];
    $violations = $registry->validateThresholds($thresholdTiers);
    if ($violations !== []) {
        fwrite(STDERR, "[FAIL] Coverage threshold violations:\n - " . implode("\n - ", $violations) . "\n");
        exit(1);
    }
    $counts = $registry->counts();
    echo "[OK] Coverage thresholds verified (Tier 1={$counts['by_tier'][1]}, Tier 2={$counts['by_tier'][2]}, Tier 3={$counts['by_tier'][3]}, Tier 4={$counts['by_tier'][4]}, Total={$counts['total']}).\n";

    $selected = $registry->filter($opts['tier'], $opts['feature'], $opts['filter']);
    echo "[OK] Selected tests matching filters: " . count($selected) . "\n";

    $db = DbFixture::fromConfig(PROJECT_ROOT);
    $probe = $db->probeConnection();
    if ($probe['ok']) {
        $schema = $db->verifySchema();
        if ($schema['ok']) {
            echo "[INFO] MySQL probe: REACHABLE ({$probe['host']}:{$probe['port']}/{$probe['db']}, 23/23 tables verified)\n";
        } else {
            echo "[WARN] MySQL probe: REACHABLE but schema incomplete (missing tables: "
                . implode(', ', $schema['missing_tables']) . "; missing cols: "
                . implode(', ', $schema['missing_columns']) . ")\n";
        }
    } else {
        echo "[INFO] MySQL probe: UNREACHABLE ({$probe['host']}:{$probe['port']}/{$probe['db']}: {$probe['error']})\n";
    }

    exit(0);
}

// Live execution mode.
if (!is_file($opts['php_cgi'])) {
    fwrite(STDERR, "[FAIL] php-cgi executable not found: {$opts['php_cgi']}\n");
    exit(1);
}

$startupDb = DbFixture::fromConfig(PROJECT_ROOT);
$probe = $startupDb->probeConnection();
if (!$probe['ok']) {
    fwrite(
        STDERR,
        "[FATAL] MySQL {$probe['db']} unreachable at {$probe['host']}:{$probe['port']}: {$probe['error']}\n"
    );
    exit(2);
}
$schema = $startupDb->verifySchema();
if (!$schema['ok']) {
    fwrite(
        STDERR,
        "[FATAL] MySQL schema incomplete. Missing tables: ["
        . implode(', ', $schema['missing_tables'])
        . "]; Missing columns: ["
        . implode(', ', $schema['missing_columns'])
        . "]\n"
    );
    exit(2);
}

$selectedTests = $registry->filter($opts['tier'], $opts['feature'], $opts['filter']);
if ($selectedTests === []) {
    fwrite(STDERR, "[FAIL] No tests matched the requested filters.\n");
    exit(1);
}

$tmpDir = createWritableTempDir($opts['tmp_base']);
$passed = 0;
$failed = 0;

try {
    foreach ($selectedTests as $test) {
        $db = DbFixture::fromConfig(PROJECT_ROOT);
        $ctx = [
            'db' => $db,
            'cgi' => static fn(): CgiClient => new CgiClient(PROJECT_ROOT, $opts['php_cgi'], $tmpDir),
            'project_root' => PROJECT_ROOT,
            'php_cgi' => $opts['php_cgi'],
            'tmp_dir' => $tmpDir,
        ];

        $started = microtime(true);
        try {
            ($test['fn'])($ctx);
            $ms = (int)round((microtime(true) - $started) * 1000);
            echo sprintf("[PASS] %-12s (%dms) %s\n", $test['id'], $ms, $test['title']);
            $passed++;
        } catch (\Throwable $e) {
            $ms = (int)round((microtime(true) - $started) * 1000);
            echo sprintf("[FAIL] %-12s (%dms) %s\n       %s\n", $test['id'], $ms, $test['title'], $e->getMessage());
            $failed++;
        } finally {
            try {
                $db->cleanup();
            } catch (\Throwable $cleanupErr) {
                fwrite(STDERR, "[WARN] Cleanup error after {$test['id']}: {$cleanupErr->getMessage()}\n");
            }
        }
    }
} finally {
    removeDirRecursive($tmpDir);
}

$total = $passed + $failed;
echo "\n=== E2E Run Summary ===\n";
echo "Passed: {$passed}, Failed: {$failed}, Total: {$total}\n";
exit($failed > 0 ? 1 : 0);
