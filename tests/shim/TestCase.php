<?php
declare(strict_types=1);

namespace PHPUnit\Framework\Attributes {
    #[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
    final class DataProvider
    {
        public function __construct(public string $method)
        {
        }
    }
}

namespace PHPUnit\Framework {
    final class AssertionFailedError extends \RuntimeException
    {
    }

    /** PHPUnit TestCase'in bu projede kullanılan alt kümesi (yalnızca yedek koşucu için). */
    abstract class TestCase
    {
        private ?string $expected = null;

        protected function setUp(): void
        {
        }

        public function runTest(string $method, array $args): void
        {
            $this->expected = null;
            $this->setUp();
            try {
                $this->$method(...array_values($args));
            } catch (\Throwable $e) {
                if ($this->expected && $e instanceof $this->expected) {
                    return;
                }
                throw $e;
            }
            if ($this->expected) {
                throw new AssertionFailedError("Beklenen istisna atılmadı: {$this->expected}");
            }
        }

        public function expectException(string $class): void
        {
            $this->expected = $class;
        }

        public function fail(string $m = ''): never
        {
            throw new AssertionFailedError($m ?: 'fail()');
        }

        private function check(bool $ok, string $msg): void
        {
            if (!$ok) {
                throw new AssertionFailedError($msg);
            }
        }

        public function assertSame(mixed $e, mixed $a, string $m = ''): void
        {
            $this->check($e === $a, ($m ? "$m: " : '') . 'Beklenen ' . var_export($e, true) . ', gelen ' . var_export($a, true));
        }
        public function assertTrue(mixed $a, string $m = ''): void { $this->check($a === true, $m ?: 'true bekleniyordu'); }
        public function assertFalse(mixed $a, string $m = ''): void { $this->check($a === false, $m ?: 'false bekleniyordu'); }
        public function assertNull(mixed $a, string $m = ''): void { $this->check($a === null, $m ?: 'null bekleniyordu, gelen ' . var_export($a, true)); }
        public function assertNotNull(mixed $a, string $m = ''): void { $this->check($a !== null, $m ?: 'null olmamalıydı'); }
        public function assertCount(int $n, $a, string $m = ''): void { $this->check(count($a) === $n, $m ?: "Eleman sayısı $n bekleniyordu, gelen " . count($a)); }
        public function assertNotEmpty(mixed $a, string $m = ''): void { $this->check(!empty($a), $m ?: 'boş olmamalıydı'); }
        public function assertArrayNotHasKey(mixed $k, array $a, string $m = ''): void { $this->check(!array_key_exists($k, $a), $m ?: "anahtar olmamalıydı: $k"); }
        public function assertGreaterThan(mixed $e, mixed $a, string $m = ''): void { $this->check($a > $e, $m ?: "$a > $e bekleniyordu"); }
        public function assertStringEndsWith(string $e, string $a, string $m = ''): void { $this->check(str_ends_with($a, $e), $m ?: "'$a' '$e' ile bitmeli"); }
        public function assertStringContainsString(string $e, string $a, string $m = ''): void { $this->check(str_contains($a, $e), $m ?: "'$a' içinde '$e' yok"); }
        public function assertStringContainsStringIgnoringCase(string $e, string $a, string $m = ''): void { $this->check(stripos($a, $e) !== false, $m ?: "'$a' içinde '$e' yok"); }
        public function assertMatchesRegularExpression(string $p, string $a, string $m = ''): void { $this->check((bool) preg_match($p, $a), $m ?: "'$a' $p ile eşleşmiyor"); }
    }
}
