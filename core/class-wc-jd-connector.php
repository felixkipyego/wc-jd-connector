<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * HELPER COMMENT START
 * 
 * This is the main class that is responsible for registering
 * the core functions, including the files and setting up all features. 
 * 
 * To add a new class, here's what you need to do: 
 * 1. Add your new class within the following folder: core/includes/classes
 * 2. Create a new variable you want to assign the class to (as e.g. public $helpers)
 * 3. Assign the class within the instance() function ( as e.g. self::$instance->helpers = new Wc_Jd_Connector_Helpers();)
 * 4. Register the class you added to core/includes/classes within the includes() function
 * 
 * HELPER COMMENT END
 */

if ( ! class_exists( 'Wc_Jd_Connector' ) ) :

	/**
	 * Main Wc_Jd_Connector Class.
	 *
	 * @package		WCJD
	 * @subpackage	Classes/Wc_Jd_Connector
	 * @since		1.0.0
	 * @author		Felix Kipyego
	 */
	final class Wc_Jd_Connector {

		/**
		 * The real instance
		 *
		 * @access	private
		 * @since	1.0.0
		 * @var		object|Wc_Jd_Connector
		 */
		private static $instance;

		/**
		 * WCJD helpers object.
		 *
		 * @access	public
		 * @since	1.0.0
		 * @var		object|Wc_Jd_Connector_Helpers
		 */
		public $helpers;

		/**
		 * WCJD settings object.
		 *
		 * @access	public
		 * @since	1.0.0
		 * @var		object|Wc_Jd_Connector_Settings
		 */
		public $settings;

		/**
		 * Throw error on object clone.
		 *
		 * Cloning instances of the class is forbidden.
		 *
		 * @access	public
		 * @since	1.0.0
		 * @return	void
		 */
		public function __clone() {
			_doing_it_wrong( __FUNCTION__, __( 'You are not allowed to clone this class.', 'wc-jd-connector' ), '1.0.0' );
		}

		/**
		 * Disable unserializing of the class.
		 *
		 * @access	public
		 * @since	1.0.0
		 * @return	void
		 */
		public function __wakeup() {
			_doing_it_wrong( __FUNCTION__, __( 'You are not allowed to unserialize this class.', 'wc-jd-connector' ), '1.0.0' );
		}

		/**
		 * Main Wc_Jd_Connector Instance.
		 *
		 * Insures that only one instance of Wc_Jd_Connector exists in memory at any one
		 * time. Also prevents needing to define globals all over the place.
		 *
		 * @access		public
		 * @since		1.0.0
		 * @static
		 * @return		object|Wc_Jd_Connector	The one true Wc_Jd_Connector
		 */
		public static function instance() {
			if ( ! isset( self::$instance ) && ! ( self::$instance instanceof Wc_Jd_Connector ) ) {
				self::$instance					= new Wc_Jd_Connector;
				self::$instance->base_hooks();
				self::$instance->includes();
				self::$instance->helpers		= new Wc_Jd_Connector_Helpers();
				self::$instance->settings		= new Wc_Jd_Connector_Settings();

				//Fire the plugin logic
				new Wc_Jd_Connector_Run();

				/**
				 * Fire a custom action to allow dependencies
				 * after the successful plugin setup
				 */
				do_action( 'WCJD/plugin_loaded' );
			}

			return self::$instance;
		}

		/**
		 * Include required files.
		 *
		 * @access  private
		 * @since   1.0.0
		 * @return  void
		 */
		private function includes() {
			require_once WCJD_PLUGIN_DIR . 'core/includes/jd-sdk/JdSdk.php';
			require_once WCJD_PLUGIN_DIR . 'core/includes/classes/class-wc-jd-connector-helpers.php';
			require_once WCJD_PLUGIN_DIR . 'core/includes/classes/class-wc-jd-connector-settings.php';
			if ( defined( 'WP_CLI' ) && WP_CLI ){
				require_once WCJD_PLUGIN_DIR . 'core/includes/classes/class-wc-jd-connector-cli.php';
			}

			require_once WCJD_PLUGIN_DIR . 'core/includes/classes/class-wc-jd-connector-run.php';
		}

		/**
		 * Add base hooks for the core functionality
		 *
		 * @access  private
		 * @since   1.0.0
		 * @return  void
		 */
		private function base_hooks() {
			add_action( 'plugins_loaded', array( self::$instance, 'load_textdomain' ) );
		}

		/**
		 * Loads the plugin language files.
		 *
		 * @access  public
		 * @since   1.0.0
		 * @return  void
		 */
		public function load_textdomain() {
			load_plugin_textdomain( 'wc-jd-connector', FALSE, dirname( plugin_basename( WCJD_PLUGIN_FILE ) ) . '/languages/' );
		}

	}

endif; // End if class_exists check.