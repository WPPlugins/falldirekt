<?php
/**
 * Block „FallDirekt“ für den Block-Editor: dieselben Arten wie der Shortcode. Im Editor zeigt er nur eine Vorschau-Karte und
 * lädt nichts von FallDirekt.
 *
 * @package FallDirekt
 */

namespace FallDirekt;

defined( 'ABSPATH' ) || exit;

/**
 * Registrierung aus blocks/einstieg/block.json.
 */
final class Block {

	public const NAME = 'falldirekt/einstieg';

	/**
	 * Block registrieren und dem Editor sagen, ob und womit die Website verbunden ist.
	 */
	public static function register(): void {
		$type = register_block_type( FALLDIREKT_PLUGIN_DIR . '/blocks/einstieg' );
		if ( ! $type ) {
			return;
		}
		$handle = generate_block_asset_handle( self::NAME, 'editorScript' );
		add_action(
			'enqueue_block_editor_assets',
			static function () use ( $handle ): void {
				// Wirksame Darstellung: Mit „Aus FallDirekt übernehmen“ zeigt der Editor Art und Text aus FallDirekt.
				$settings = Options::effective();
				$config   = array(
					'connected'   => Frontend::ready( $settings ),
					'firmName'    => (string) $settings['firm_name'],
					'mode'        => (string) $settings['mode'],
					'calculator'  => (string) $settings['calculator'],
					'buttonText'  => (string) $settings['button_text'],
					'settingsUrl' => admin_url( 'options-general.php?page=' . Settings::PAGE ),
				);
				wp_add_inline_script( $handle, 'window.falldirektBlock = ' . wp_json_encode( $config ) . ';', 'before' );
				wp_set_script_translations( $handle, 'falldirekt', FALLDIREKT_PLUGIN_DIR . '/languages' );
			}
		);
	}

	/**
	 * Ausgabe auf der Website (render.php).
	 *
	 * @param array<string, mixed> $attributes Blockattribute.
	 */
	public static function render( array $attributes ): string {
		$html = Shortcode::placeholder( (string) ( $attributes['art'] ?? '' ), (string) ( $attributes['rechner'] ?? '' ), (string) ( $attributes['text'] ?? '' ) );
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
