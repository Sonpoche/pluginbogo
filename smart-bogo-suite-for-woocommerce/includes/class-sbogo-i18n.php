<?php
/**
 * Define the internationalization functionality
 *
 * @package Smart_BOGO_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Internationalization class
 */
class SBOGO_I18n {

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'load_plugin_textdomain' ) );
		add_action( 'init', array( $this, 'load_translations' ) );
	}

	/**
	 * Load the plugin text domain for translation
	 */
	public function load_plugin_textdomain() {
		$locale = determine_locale();
		$locale = apply_filters( 'plugin_locale', $locale, 'smart-bogo-suite' );

		unload_textdomain( 'smart-bogo-suite' );

		load_textdomain(
			'smart-bogo-suite',
			WP_LANG_DIR . '/smart-bogo-suite/smart-bogo-suite-' . $locale . '.mo'
		);

		load_plugin_textdomain(
			'smart-bogo-suite',
			false,
			dirname( SBOGO_PLUGIN_BASENAME ) . '/languages/'
		);
	}

	/**
	 * Load additional translations
	 */
	public function load_translations() {
		// Load WooCommerce translations if available
		if ( function_exists( 'WC' ) ) {
			$this->load_woocommerce_translations();
		}
	}

	/**
	 * Load WooCommerce specific translations
	 */
	private function load_woocommerce_translations() {
		// This ensures WooCommerce strings are properly translated
		// when used in our plugin context
		$wc_locale = get_locale();
		
		if ( file_exists( WP_PLUGIN_DIR . '/woocommerce/i18n/languages/woocommerce-' . $wc_locale . '.mo' ) ) {
			load_textdomain(
				'woocommerce',
				WP_PLUGIN_DIR . '/woocommerce/i18n/languages/woocommerce-' . $wc_locale . '.mo'
			);
		}
	}

	/**
	 * Get available languages
	 */
	public static function get_available_languages() {
		$languages = array();
		$lang_dir = SBOGO_PLUGIN_DIR . 'languages/';
		
		if ( is_dir( $lang_dir ) ) {
			$files = glob( $lang_dir . '*.po' );
			
			foreach ( $files as $file ) {
				$filename = basename( $file, '.po' );
				$locale = str_replace( 'smart-bogo-suite-', '', $filename );
				
				if ( 'smart-bogo-suite' !== $filename ) {
					$languages[ $locale ] = $this->get_language_name( $locale );
				}
			}
		}
		
		return $languages;
	}

	/**
	 * Get language name from locale
	 */
	private function get_language_name( $locale ) {
		$language_names = array(
			'fr_FR' => 'Français',
			'es_ES' => 'Español',
			'de_DE' => 'Deutsch',
			'it_IT' => 'Italiano',
			'pt_BR' => 'Português (Brasil)',
			'nl_NL' => 'Nederlands',
			'ru_RU' => 'Русский',
			'ja'    => '日本語',
			'zh_CN' => '简体中文',
		);

		return isset( $language_names[ $locale ] ) ? $language_names[ $locale ] : $locale;
	}

	/**
	 * Register strings for translation
	 */
	public static function register_strings() {
		// Register commonly used strings that might not be caught by gettext
		$strings = array(
			__( 'BOGO', 'smart-bogo-suite' ),
			__( 'Buy One Get One', 'smart-bogo-suite' ),
			__( 'Free', 'smart-bogo-suite' ),
			__( 'Offer', 'smart-bogo-suite' ),
			__( 'Promotion', 'smart-bogo-suite' ),
			__( 'Discount', 'smart-bogo-suite' ),
		);

		return $strings;
	}

	/**
	 * Check if RTL language
	 */
	public static function is_rtl() {
		return is_rtl();
	}

	/**
	 * Get current language direction
	 */
	public static function get_language_direction() {
		return is_rtl() ? 'rtl' : 'ltr';
	}
}