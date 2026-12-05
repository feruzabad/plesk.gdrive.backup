<?php

declare(strict_types=1);

/*
 * Loads the extension's entry points the way Plesk does, in a process of its own:
 * Plesk classes come from the API stubs, extension classes from src/plib/library,
 * and the bundled vendor tree sits in src/plib/vendor as in the built package.
 * Prints which vendor code was loaded at each step, as JSON.
 */

$root = dirname(__DIR__, 2);
$plib = $root . '/src/plib';
$stubs = $root . '/vendor/plesk/pm-api-stubs';
$zend = $root . '/vendor/plesk/zf1/library';

set_include_path($zend . PATH_SEPARATOR . get_include_path());

spl_autoload_register(static function (string $class) use ($plib, $stubs, $zend): void {
    $path = str_replace('_', '/', $class) . '.php';
    $file = match (true) {
        str_starts_with($class, 'Modules_GdriveBackup_') => $plib . '/library/' . substr($path, strlen('Modules/GdriveBackup/')),
        str_starts_with($class, 'pm_') => $stubs . '/pm/' . substr($path, strlen('pm/')),
        str_starts_with($class, 'Zend_') => $zend . '/' . $path,
        default => null,
    };
    if ($file !== null && is_file($file)) {
        require_once $file;
    }
});

// The build copies the vendor tree into src/plib/vendor; link the dev install there.
if (!file_exists($plib . '/vendor')) {
    symlink($root . '/vendor', $plib . '/vendor');
    register_shutdown_function(static fn() => unlink($plib . '/vendor'));
}

$loaded = static fn(): array => [
    'composer' => class_exists('Composer\Autoload\ClassLoader', false),
    'psrCache' => interface_exists('Psr\Cache\CacheItemInterface'),
];

// What Plesk does when it lists remote storages or checks permissions.
require_once $plib . '/hooks/Backup/Transport.php';
$transport = new Modules_GdriveBackup_Backup_Transport();
$transport->init('server', null);
$configured = $transport->isConfigured();
class_exists(Modules_GdriveBackup_SettingsSubForm::class);
$result = ['afterInit' => $loaded(), 'configured' => $configured];

// What a backup or the settings form does before talking to Google Drive.
new Modules_GdriveBackup_Drive_Gateway(new Modules_GdriveBackup_Settings('server', null), false);
$result['afterGateway'] = $loaded() + ['googleClient' => class_exists('Google\Client')];

echo json_encode($result);
