<?php
/**
 * Ausgabe des Blocks auf der Website.
 *
 * @package FallDirekt
 *
 * @var array $attributes Blockattribute.
 */

defined( 'ABSPATH' ) || exit;

// Snippet escapt jedes Attribut mit esc_attr, get_block_wrapper_attributes liefert escapte Attribute.
echo FallDirekt\Block::render( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
