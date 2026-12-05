<?php

declare(strict_types=1);

/**
 * Registers the bundled Composer autoloader, but only when the extension is about
 * to talk to Google Drive.
 *
 * Plesk loads extension hooks into its own processes, next to other extensions.
 * Composer puts its autoloader in front of the ones already registered, so our
 * copies of shared packages (psr/cache 3, for one) would replace theirs and break
 * them; Plesk's REST API, for example, then fails with a fatal error.
 */
final class Modules_GdriveBackup_Vendor
{
    public static function load(): void
    {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }
    }
}
