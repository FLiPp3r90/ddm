<?php

final class TestRunner
{
    private int $passed = 0;

    private int $failed = 0;

    /** @var list<string> */
    private array $failures = [];

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected === $actual) {
            $this->passed++;

            return;
        }

        $this->failed++;
        $label = $message !== '' ? $message : 'assertSame failed';
        $this->failures[] = sprintf(
            "%s\n  expected: %s\n  actual:   %s",
            $label,
            $this->export($expected),
            $this->export($actual)
        );
    }

    public function assertNull(mixed $actual, string $message = ''): void
    {
        $this->assertSame(null, $actual, $message !== '' ? $message : 'assertNull failed');
    }

    public function assertTrue(bool $condition, string $message = ''): void
    {
        $this->assertSame(true, $condition, $message !== '' ? $message : 'assertTrue failed');
    }

    /**
     * @param callable(TestRunner): void $test
     */
    public function run(string $name, callable $test): void
    {
        $beforeFailed = $this->failed;
        $test($this);

        if ($this->failed === $beforeFailed) {
            echo "  ok  {$name}\n";
        } else {
            echo " FAIL {$name}\n";
        }
    }

    public function exitCode(): int
    {
        if ($this->failures !== []) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo "- {$failure}\n";
            }
        }

        echo sprintf(
            "\n%d passed, %d failed\n",
            $this->passed,
            $this->failed
        );

        return $this->failed > 0 ? 1 : 0;
    }

    private function export(mixed $value): string
    {
        return var_export($value, true);
    }
}
