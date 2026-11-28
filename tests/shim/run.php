<?php
declare(strict_types=1);

/**
 * PHPUnit kurulamayan ortamlar için minimal, PHPUnit API uyumlu test koşucusu.
 * Normalde: vendor/bin/phpunit   (CI'da bu kullanılır)
 * Yedek   : php tests/shim/run.php [filtre]
 */
require __DIR__ . '/../../src/bootstrap.php';
restore_error_handler();
set_error_handler(static function (int $s, string $m, string $f, int $l): bool {
    throw new ErrorException($m, 0, $s, $f, $l);
});
if (!class_exists(\PHPUnit\Framework\TestCase::class)) {
    require __DIR__ . '/TestCase.php';
}
spl_autoload_register(static function (string $c): void {
    if (str_starts_with($c, 'Tests\\')) {
        $f = __DIR__ . '/../' . str_replace('\\', '/', substr($c, 6)) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});

$filter = $argv[1] ?? '';
$files = array_merge(glob(__DIR__ . '/../Unit/*Test.php'), glob(__DIR__ . '/../Integration/*Test.php'));
$pass = $fail = 0;
$failures = [];
foreach ($files as $file) {
    $class = 'Tests\\' . basename(dirname($file)) . '\\' . basename($file, '.php');
    if ($filter && !str_contains($class, $filter)) {
        continue;
    }
    require_once $file;
    $ref = new ReflectionClass($class);
    foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
        if (!str_starts_with($m->name, 'test')) {
            continue;
        }
        $sets = [[]];
        foreach ($m->getAttributes() as $a) {
            if (str_ends_with($a->getName(), 'DataProvider')) {
                $sets = $class::{$a->getArguments()[0]}();
            }
        }
        foreach ($sets as $label => $args) {
            $t = new $class();
            $name = $class . '::' . $m->name . (is_string($label) ? " [$label]" : '');
            try {
                $t->runTest($m->name, $args);
                $pass++;
                echo '.';
            } catch (Throwable $e) {
                $fail++;
                echo 'F';
                $failures[] = "$name\n   " . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
            }
        }
    }
    if (method_exists($class, 'tearDownAfterClass')) {
        $class::tearDownAfterClass();
    }
}
echo "\n\n" . implode("\n\n", $failures) . "\n\nGeçti: $pass  Başarısız: $fail  (" . ($pass + $fail) . " test)\n";
exit($fail ? 1 : 0);
