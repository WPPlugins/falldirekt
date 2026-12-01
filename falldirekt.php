<?php
/**
 * Plugin Name:       FallDirekt
 * Plugin URI:        https://falldirekt.de/fuer-kanzleien
 * Description:       Zeigt den eigenen Einstieg Ihrer Kanzlei bei FallDirekt auf Ihrer Website: als Schaltfläche, direkt in der Seite, als Rechner oder als Schaltfläche am Bildschirmrand. Ohne Code kopieren, ohne Cookies vor dem Klick.
 * Version:           1.2.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            FallDirekt
 * Author URI:        https://falldirekt.de
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       falldirekt
 * Domain Path:       /languages
 *
 * @package FallDirekt
 */

defined( 'ABSPATH' ) || exit;

define( 'FALLDIREKT_VERSION', '1.2.0' );
define( 'FALLDIREKT_PLUGIN_FILE', __FILE__ );
define( 'FALLDIREKT_PLUGIN_DIR', __DIR__ );

/*
 * Adresse von FallDirekt. Nur für Tests per wp-config.php überschreibbar (z. B. define( 'FALLDIREKT_ORIGIN',
 * 'http://localhost:3000' );), nie über die Oberfläche.
 */
if ( ! defined( 'FALLDIREKT_ORIGIN' ) ) {
	define( 'FALLDIREKT_ORIGIN', 'https://falldirekt.de' );
}

require_once __DIR__ . '/includes/class-options.php';
require_once __DIR__ . '/includes/class-snippet.php';
require_once __DIR__ . '/includes/class-assets.php';
require_once __DIR__ . '/includes/class-connector.php';
require_once __DIR__ . '/includes/class-shortcode.php';
require_once __DIR__ . '/includes/class-block.php';
require_once __DIR__ . '/includes/class-frontend.php';
require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-settings-view.php';
require_once __DIR__ . '/includes/class-settings-remote.php';
require_once __DIR__ . '/includes/class-upgrade.php';
require_once __DIR__ . '/includes/class-plugin.php';

FallDirekt\Plugin::boot();
