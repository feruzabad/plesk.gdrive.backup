<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Plesk loads extension hooks into its own processes, next to other extensions.
 * Registering the bundled Composer autoloader there puts our versions of shared
 * packages (psr/cache 3, for one) in front of theirs and breaks them, so it may
 * only happen when the extension is about to talk to Google Drive.
 */
class VendorAutoloadTest extends TestCase
{
    /** @var array{afterInit: array<string, bool>, afterGateway: array<string, bool>, configured: bool} */
    private static array $result;

    public static function setUpBeforeClass(): void
    {
        $script = dirname(__DIR__) . '/Support/entry-points.php';
        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1');
        $decoded = is_string($output) ? json_decode($output, true) : null;
        if (!is_array($decoded)) {
            self::fail('entry-points.php failed: ' . (is_string($output) ? $output : 'no output'));
        }
        /** @var array{afterInit: array<string, bool>, afterGateway: array<string, bool>, configured: bool} $decoded */
        self::$result = $decoded;
    }

    public function testLoadingTheHooksDoesNotRegisterTheVendorAutoloader(): void
    {
        $this->assertSame(['composer' => false, 'psrCache' => false], self::$result['afterInit']);
    }

    public function testTheGatewayLoadsTheVendorAutoloader(): void
    {
        $this->assertTrue(self::$result['afterGateway']['composer']);
        $this->assertTrue(self::$result['afterGateway']['googleClient']);
    }
}
