<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * HELPER COMMENT START
 * 
 * This class contains all of the available CLI commands for your plugin. 
 * Down below, we added a command that allows you to display the current 
 * details about your plugin within the console. 
 * 
 * To test the command, please head over to your WordPress instance and type in the following
 * 
 * wp wc_jd_connector details
 * 
 * HELPER COMMENT END
 */

WP_CLI::add_command( 'wc_jd_connector', 'Wc_Jd_Connector_CLI' );

/**
 * Class Wc_Jd_Connector_CLI
 *
 * This class contains all WP CLI related features.
 *
 * @package		WCJD
 * @subpackage	Classes/Wc_Jd_Connector_CLI
 * @author		Felix Kipyego
 * @since		1.0.0
 */
class Wc_Jd_Connector_CLI extends WP_CLI_Command {

	/**
	 * Our Wc_Jd_Connector_CLI constructor 
	 * to run the plugin CLI logic.
	 *
	 * @since 1.0.0
	 */
	function __construct(){
		
	}


	/**
	 * Get plugin details
	 *
	 * ## OPTIONS
	 *
	 * None. Returns basic info regarding the plugin instance.
	 *
	 * ## EXAMPLES
	 *
	 * To access this feature, type the following into your console:
	 * wp wc_jd_connector details
	 *
	 * @param		array $args
	 * @param		array $assoc_args
	 * @return		void
	 */
	public function details( $args, $assoc_args ) {
		WP_CLI::line( sprintf( __( 'Plugin name: %s', 'Woocommerce JD connector' ), WCJD_NAME ) );
		WP_CLI::line( sprintf( __( 'Plugin version: %s', 'Woocommerce JD connector' ), WCJD_VERSION ) );
    }
    
}
