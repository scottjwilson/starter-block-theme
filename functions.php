<?php
/**
 * Starter Block Theme functions
 *
 * @package starter-block-theme
 */

/**
 * Register custom blocks from the build directory
 */
function starter_theme_register_blocks() {
	$build_dir = __DIR__ . '/build';
	if ( ! file_exists( $build_dir ) ) {
		return;
	}

	$manifest = $build_dir . '/blocks-manifest.php';
	if ( function_exists( 'wp_register_block_types_from_metadata_collection' ) && file_exists( $manifest ) ) {
		wp_register_block_types_from_metadata_collection( $build_dir, $manifest );
		return;
	}

	if ( function_exists( 'wp_register_block_metadata_collection' ) && file_exists( $manifest ) ) {
		wp_register_block_metadata_collection( $build_dir, $manifest );
		$manifest_data = require $manifest;
		foreach ( array_keys( $manifest_data ) as $block_type ) {
			register_block_type( $build_dir . "/{$block_type}" );
		}
		return;
	}

	// Fallback: register each block individually
	foreach ( glob( $build_dir . '/*/block.json' ) as $block_json ) {
		register_block_type( dirname( $block_json ) );
	}
}
add_action( 'init', 'starter_theme_register_blocks' );

/**
 * Preload the primary font file for fast LCP
 */
function starter_theme_preload_assets() {
	echo '<link rel="preload" as="font" type="font/woff2" href="'
		. esc_url( get_template_directory_uri() . '/assets/fonts/inter-latin.woff2' )
		. '" crossorigin>' . "\n";
}
add_action( 'wp_head', 'starter_theme_preload_assets', 0 );

/**
 * Load self-hosted fonts: inline @font-face CSS on frontend, Google Fonts in editor
 */
function starter_theme_enqueue_fonts() {
	if ( is_admin() ) {
		wp_enqueue_style(
			'starter-theme-google-fonts',
			'https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap',
			array(),
			null
		);
		return;
	}

	$fonts_css = get_template_directory() . '/assets/css/fonts.css';
	if ( file_exists( $fonts_css ) ) {
		$css = file_get_contents( $fonts_css );
		$css = str_replace( '../fonts/', get_template_directory_uri() . '/assets/fonts/', $css );
		echo '<style>' . $css . '</style>' . "\n";
	}
}
add_action( 'wp_head', 'starter_theme_enqueue_fonts', 1 );
add_action( 'enqueue_block_editor_assets', 'starter_theme_enqueue_fonts' );

/**
 * Inline global theme styles to eliminate render-blocking CSS
 */
function starter_theme_inline_styles() {
	if ( is_admin() ) {
		wp_enqueue_style(
			'starter-theme-global-styles',
			get_template_directory_uri() . '/assets/css/global.css',
			array(),
			filemtime( get_template_directory() . '/assets/css/global.css' )
		);
		return;
	}

	$css_file = get_template_directory() . '/assets/css/global.css';
	if ( file_exists( $css_file ) ) {
		echo '<style>' . file_get_contents( $css_file ) . '</style>' . "\n";
	}
}
add_action( 'wp_head', 'starter_theme_inline_styles', 3 );

/**
 * Disable wp-emoji scripts and styles
 */
function starter_theme_disable_emojis() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'starter_theme_disable_emojis' );
