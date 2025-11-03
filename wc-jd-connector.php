<?php
/**
 * Woocommerce JD connector
 *
 * @package       WCJD
 * @author        Felix Kipyego
 * @license       gplv2
 * @version       1.0.3
 *
 * @wordpress-plugin
 * Plugin Name:   Woocommerce JD connector
 * Plugin URI:    https://www.codeable.io
 * Description:   API integration between a Woocommerce site and JD.com
 * Version:       1.0.2
 * Author:        Felix Kipyego
 * Author URI:    https://www.softwareske.com
 * Text Domain:   wc-jd-connector
 * Domain Path:   /languages
 * License:       GPLv2
 * License URI:   https://www.gnu.org/licenses/gpl-2.0.html
 *
 * You should have received a copy of the GNU General Public License
 * along with Woocommerce JD connector. If not, see <https://www.gnu.org/licenses/gpl-2.0.html/>.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * HELPER COMMENT START
 * 
 * This file contains the main information about the plugin.
 * It is used to register all components necessary to run the plugin.
 * 
 * The comment above contains all information about the plugin 
 * that are used by WordPress to differenciate the plugin and register it properly.
 * It also contains further PHPDocs parameter for a better documentation
 * 
 * The function WCJD() is the main function that you will be able to 
 * use throughout your plugin to extend the logic. Further information
 * about that is available within the sub classes.
 * 
 * HELPER COMMENT END
 */

// Plugin name
define( 'WCJD_NAME',			'Woocommerce JD connector' );

// Plugin version
define( 'WCJD_VERSION',		'1.0.0' );

// Plugin Root File
define( 'WCJD_PLUGIN_FILE',	__FILE__ );

// Plugin base
define( 'WCJD_PLUGIN_BASE',	plugin_basename( WCJD_PLUGIN_FILE ) );

// Plugin Folder Path
define( 'WCJD_PLUGIN_DIR',	plugin_dir_path( WCJD_PLUGIN_FILE ) );

// Plugin Folder URL
define( 'WCJD_PLUGIN_URL',	plugin_dir_url( WCJD_PLUGIN_FILE ) );

// Zeus API service
define( 'WCJD_API_SERVICE',	'https://api.jd.com/routerjson' );

/**
 * Load the main class for the core functionality
 */
require_once WCJD_PLUGIN_DIR . 'core/class-wc-jd-connector.php';

/*add_action( 'woocommerce_api_jdconnector', 'jd_connector_handler' );

function jd_connector_handler(){
	header( 'HTTP/1.1 200 OK' );
	error_log("Callback worked!!");
    echo "callback";
}*/

/**
 * The main function to load the only instance
 * of our master class.
 *
 * @author  Felix Kipyego
 * @since   1.0.0
 * @return  object|Wc_Jd_Connector
 */
function WCJD() {
	return Wc_Jd_Connector::instance();
}

WCJD();
