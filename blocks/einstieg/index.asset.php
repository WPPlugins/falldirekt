<?php
/**
 * Abhängigkeiten des Editor-Skripts (ohne Build-Schritt geschrieben).
 *
 * @package FallDirekt
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => '1.0.0',
);
