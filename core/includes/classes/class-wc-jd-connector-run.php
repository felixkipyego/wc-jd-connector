<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * HELPER COMMENT START
 * 
 * This class is used to bring your plugin to life. 
 * All the other registered classed bring features which are
 * controlled and managed by this class.
 * 
 * Within the add_hooks() function, you can register all of 
 * your WordPress related actions and filters as followed:
 * 
 * add_action( 'my_action_hook_to_call', array( $this, 'the_action_hook_callback', 10, 1 ) );
 * or
 * add_filter( 'my_filter_hook_to_call', array( $this, 'the_filter_hook_callback', 10, 1 ) );
 * or
 * add_shortcode( 'my_shortcode_tag', array( $this, 'the_shortcode_callback', 10 ) );
 * 
 * Once added, you can create the callback function, within this class, as followed: 
 * 
 * public function the_action_hook_callback( $some_variable ){}
 * or
 * public function the_filter_hook_callback( $some_variable ){}
 * or
 * public function the_shortcode_callback( $attributes = array(), $content = '' ){}
 * 
 * 
 * HELPER COMMENT END
 */

/**
 * Class Wc_Jd_Connector_Run
 *
 * Thats where we bring the plugin to life
 *
 * @package		WCJD
 * @subpackage	Classes/Wc_Jd_Connector_Run
 * @author		Felix Kipyego
 * @since		1.0.0
 */
class Wc_Jd_Connector_Run{

	/**
	 * Our Wc_Jd_Connector_Run constructor 
	 * to run the plugin logic.
	 *
	 * @since 1.0.0
	 */
	function __construct(){
		$this->add_hooks();
	}

	/**
	 * ######################
	 * ###
	 * #### WORDPRESS HOOKS
	 * ###
	 * ######################
	 */

	/**
	 * Registers all WordPress and plugin related hooks
	 *
	 * @access	private
	 * @since	1.0.0
	 * @return	void
	 */
	private function add_hooks(){
		
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'wc_load_custom_settings_tab' ) );
		add_action( 'plugin_action_links_' . WCJD_PLUGIN_BASE, array( $this, 'add_plugin_action_link' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_backend_scripts_and_styles' ), 20 );
		add_action( 'rest_api_init', array( $this, 'add_rest_api_endpoints' ), 20 );
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'wcjd_product_custom_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'wcjd_product_custom_fields_save' ), 99 );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'wcjd_add_custom_field_to_variations' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'wcjd_save_custom_field_variations' ), 99, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'wcjd_add_custom_field_variation_data' ) );

		//add_action( 'woocommerce_thankyou', array( $this, 'wcjd_order_placed' ), 10, 1 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'wcjd_order_placed' ), 10, 4 );

		// Show Custom order meta
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'wcjd_custom_order_meta' ), 10, 1 );

		// Cancel order on JD when cancelled on woocommerce
		add_action( 'woocommerce_order_status_changed', array( $this, 'wcjd_cancel_order' ), 10, 4 );

		// Add Custom Order Actions
		add_action( 'woocommerce_order_actions', array( $this, 'wcjd_add_order_meta_box_action' ) );
		add_action( 'wcjd_query_way_bill', array( $this, 'wcjd_query_eclp_order' ), 10, 1 );
		add_action( 'woocommerce_order_action_wc_jd_tracking_order_action', array( $this, 'wcjd_order_tracking_action_handler' ) );
		//add_filter( 'woocommerce_rest_prepare_shop_order_object', array( $this, 'wcjd_add_api_tracking_information' ), 10, 3 );
		
	}

	/**
	 * ######################
	 * ###
	 * #### WORDPRESS HOOK CALLBACKS
	 * ###
	 * ######################
	 */

	/**
	* Adds action links to the plugin list table
	*
	* @access	public
	* @since	1.0.0
	*
	* @param	array	$links An array of plugin action links.
	*
	* @return	array	An array of plugin action links.
	*/
	public function add_plugin_action_link( $links ) {
		$links['wcjd_options'] = sprintf( '<a href="%s" title="Settings">%s</a>', esc_url( get_admin_url(null, 'admin.php?page=wc-settings&tab=wc_jd_options') ), __( 'Settings', 'wc-jd-connector' ) );
		return $links;
	}

	/**
	 * Enqueue the backend related scripts and styles for this plugin.
	 * All of the added scripts andstyles will be available on every page within the backend.
	 *
	 * @access	public
	 * @since	1.0.0
	 *
	 * @return	void
	 */
	public function enqueue_backend_scripts_and_styles() {
		wp_enqueue_style( 'wcjd-backend-styles', WCJD_PLUGIN_URL . 'core/includes/assets/css/backend-styles.css', array(), WCJD_VERSION, 'all' );
		wp_enqueue_script( 'wcjd-backend-scripts', WCJD_PLUGIN_URL . 'core/includes/assets/js/backend-scripts.js', array(), WCJD_VERSION, false );
		wp_localize_script( 'wcjd-backend-scripts', 'wcjd', array(
			'plugin_name'   	=> __( WCJD_NAME, 'wc-jd-connector' ),
		));
	}

	/**
	 * Add the REST API endpoints for this plugin
	 *
	 * Accessibility:
	 * https://domain.com/wp-json/wcjd/v1/callback
	 *
	 * @access	public
	 * @since	1.0.0
	 *
	 * @return	void
	 */
	public function add_rest_api_endpoints() {

		if( ! class_exists( 'WP_REST_Server' ) ){
			return;
		}

		register_rest_route( 'wcjd/v1', '/callback/', array(
			array(
				'methods'  => \WP_REST_Server::READABLE,
				'callback' => array( $this, 'prepare_rest_api_jd_response' ),
				'permission_callback' => function( $request ) {
					return true; //Change to limit access
				}
			),
		) );


		register_rest_route( 'wcjd/v1', '/waybill/', array(
			array(
				'methods'  => \WP_REST_Server::EDITABLE,
				'callback' => array( $this, 'waybill_rest_api_jd_push' ),
				'permission_callback' => function( $request ) {
					return true; //Change to limit access
				}
			),
		) );

	}

	/**
	 * The callback for the demo REST API endpoint
	 *
	 * @access	public
	 * @since	1.0.0
	 *
	 */
	public function prepare_rest_api_jd_response( $request ){

		$response = array(
			'success' => false,
			'msg' => '',
		);

		$authorization_code = $request->get_param( 'code' );
		$state_check = $request->get_param( 'state' );

		if( ! empty( $request->get_param( 'code' ) ) && ! empty( $request->get_param( 'state' ) )  ) {

			//Verify the state check
			if( $state_check != date('Ymd') ) {
				$response['msg'] = __( 'Basic security check failed!', 'wc-jd-connector' );
			}

			$generate_response = WCJD()->helpers->generate_access_token( $authorization_code );

			if( $generate_response ) {
				$response['msg'] = __( 'Access Token Generated.', 'wc-jd-connector' );
				$response['success'] = true;

			} else {
				$response['msg'] = __( 'Access Token could not be generated.', 'wc-jd-connector' );
			}


		} else {
			$response['msg'] = __( 'Required Parameters are missing!', 'wc-jd-connector' );
		}

		//Return appropriate response
		if( $response['success'] ) {
			return new WP_REST_Response( $response, 200 );
		} else {
			return new WP_REST_Response( $response, 500 );
		}
		

	}


	/**
	 * The callback for the JD Waybill tracking information
	 *
	 * @access	public
	 * @since	1.0.2
	 *
	 */
	public function waybill_rest_api_jd_push( $request ){

		$response = array(
			'statusCode' => 1,
			'statusMessage' => '',
		);

		$post_data = urldecode_deep( $request->get_body_params() );
		
		if( ! empty( $post_data )  ) {

			$message_id 	= $post_data['message_id'];
			$token 			= $post_data['token'];
			$format 		= $post_data['format'];
			$request_body 	= $post_data['request_body'];
			$timestamp 		= $post_data['timestamp'];
			$internal_token = md5( $request_body . $timestamp . get_option( 'wcjd_waybill_traking_token' ) );

			// Token check
			if( $token != $internal_token ) {
				$response['statusMessage'] = __( 'Basic security check failed!', 'wc-jd-connector' );
			}

			if( $format == 'JSON' ) {

				$body = json_decode( $request_body );
				if( isset( $body->waybillCode ) ) {
					
					global $wpdb;

			        $result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}postmeta WHERE meta_key=%s AND meta_value=%s", '_wcjd_way_bill', $body->waybillCode ), ARRAY_A );

			        if (isset( $result['post_id'] ) && $result['post_id'] > 0 ) {

			            $order_id = $result['post_id'];
			            
			            $order = wc_get_order( $order );

			            // Now update tracking information
			            $this->wcjd_order_tracking_action_handler( $order );

			            $response['statusMessage'] = __( 'Tracking information captured.', 'wc-jd-connector' );
			            $response['statusCode'] = 0;
			        } else {
			        	$response['statusMessage'] = __( 'Waybill code could not be found.', 'wc-jd-connector' );
			        	
			        }

				} else {
					$response['statusMessage'] = __( 'Waybill Code Missing.', 'wc-jd-connector' );
				}

				

			} else {
				$response['statusMessage'] = __( 'We could not capture the information', 'wc-jd-connector' );
			}


		} else {
			$response['statusMessage'] = __( 'Required Parameters are missing!', 'wc-jd-connector' );
		}

		//Return appropriate response
		if( ! $response['statusCode'] ) {
			return new WP_REST_Response( $response, 200 );
		} else {

			// Logger
			$logger = wc_get_logger();

   			// Log the information
   			$logger->info( 'JD Tracking Push Error: ' . $response['statusMessage'] );
			
			return new WP_REST_Response( $response, 500 );
		}
		

	}


	/*
	 * Load WooCommerce Options page
 	 *
	 * @access	public
	 * @since	1.0.0
	 */
	public function wc_load_custom_settings_tab( $settings ) {

		$settings[] = require_once WCJD_PLUGIN_DIR . 'core/includes/classes/class-wc-jd-connector-options.php';
		
		return $settings;

	}


	public function wcjd_product_custom_fields(){

	    global $woocommerce, $post;

	    $product = wc_get_product( $post->ID );

	    echo '<div class="product_custom_field">';

	    // Product Barcode
	    woocommerce_wp_text_input( array(
	        'id' => '_wcjd_product_barcode',
	        'label' => __('Barcode', 'wc-jd-connector'),
	    ));

	    //Third Category Number
	    woocommerce_wp_text_input( array(
	        'id' => '_wcjd_third_category_number',
	        'label' => __('Third Category Number (Cannot be modified)', 'wc-jd-connector'),
	        'type' => 'number',
	        'custom_attributes' => array(
	            'step' => 'any',
	            'min' => '1'
	        )
	    ));

	    //Safe Days
	    woocommerce_wp_text_input( array(
	        'id' => '_wcjd_safe_days',
	        'label' => __('Safe Days (Cannot be modified)', 'wc-jd-connector'),
	        'type' => 'number',
	        'custom_attributes' => array(
	            'step' => 'any',
	            'min' => '1'
	        )
	    ));

	    //Goods No
	    woocommerce_wp_text_input( array(
	        'id' => '_wcjd_goods_no',
	        'label' => __('Goods No (Generated from JD)', 'wc-jd-connector')
	    ));

	    //Po Order Number
	    woocommerce_wp_text_input( array(
	        'id' => '_wcjd_po_order_number',
	        'label' => __('Po Order Number (Generated from JD)', 'wc-jd-connector')
	    ));

	    // Sync with JD 
	    if( $product->get_stock_quantity() > 0 ){
		    woocommerce_wp_checkbox( array(
			    'id'    => '_wcjd_sync_with_jd',
			    'label' => __('Sync Data with JD', 'wc-jd-connector'),
			    'description'   => __( 'If checked the information will synchronized with JD', 'wc-jd-connector' )
		    ));
		}

		if( !empty( get_post_meta( $product->get_id(), '_wcjd_po_order_number', true ) ) ){
			woocommerce_wp_checkbox( array(
			    'id'    => '_wcjd_cancel_current_po_number',
			    'label' => __('Cancel Po Number', 'wc-jd-connector'),
			    'description'   => __( 'If checked the current Po number will be cancelled on JD', 'wc-jd-connector' )
		    ));
		}

	    echo '</div>';

	}

	public function wcjd_product_custom_fields_save( $post_id ){

	    // Product Barcode
	    $barcode = $_POST['_wcjd_product_barcode'];
	    if ( !empty( $barcode ) ){
	        update_post_meta( $post_id, '_wcjd_product_barcode', esc_attr( $barcode ) );
	    }
		
		//Third Category Number
	    $third_category_number = $_POST['_wcjd_third_category_number'];
	    if ( !empty( $third_category_number ) ){
	        update_post_meta( $post_id, '_wcjd_third_category_number', esc_attr( $third_category_number ) );
	    }
		
		//Safe Days
	    $safe_days = $_POST['_wcjd_safe_days'];
	    if ( !empty( $safe_days ) ){
	        update_post_meta( $post_id, '_wcjd_safe_days', esc_html( $safe_days ) );
	    }

	    //Goods No
	    $goods_no = $_POST['_wcjd_goods_no'];
	    if ( !empty( $goods_no ) ){
	        update_post_meta( $post_id, '_wcjd_goods_no', esc_html( $goods_no ) );
	    }

	    //Po Order Number
	    $po_order_number = $_POST['_wcjd_po_order_number'];
	    if ( isset( $po_order_number ) ){
	        update_post_meta( $post_id, '_wcjd_po_order_number', esc_html( $po_order_number ) );
	    }

	    $sync_with_jd = isset( $_POST['_wcjd_sync_with_jd'] ) ? 'yes' : 'no';
	    $cancel_po_order = isset( $_POST['_wcjd_cancel_current_po_number'] ) ? 'yes' : 'no';

	    $product = wc_get_product( get_the_id() );
	    $product_quantity = $product->get_stock_quantity() > 0 ? $product->get_stock_quantity() : 10;

	    //Compile the data here
	    $data = array();
	    $data['product_id'] = $post_id;
	    $data['product_name'] = $product->get_name();
	    $data['product_barcode'] = $barcode;
	    $data['third_category_number'] = $third_category_number;
	    $data['safe_days'] = $safe_days;
	    $data['goods_no'] = $goods_no;
	    $data['stock_quantity'] = $product_quantity;
	    $data['po_order_number'] = $po_order_number;
	    $data['cancel_po_order'] = $cancel_po_order;

	    if( $sync_with_jd == 'yes' ){
	    	//Send the data for processing
	    	$this->wcjd_goods_info_handler( $data );
		}

	}

	public function wcjd_add_custom_field_to_variations( $loop, $variation_data, $variation ) {
	   	// Barcode custom field
	   	woocommerce_wp_text_input( array(
			'id' => '_wcjd_product_barcode[' . $loop . ']',
			'class' => 'short',
			'label' => __( 'Barcode', 'wc-jd-connector' ),
			'value' => get_post_meta( $variation->ID, '_wcjd_product_barcode', true )
	   	) );

	   	// Third Category Number Custom field
	   	woocommerce_wp_text_input( array(
			'id' => '_wcjd_third_category_number[' . $loop . ']',
			'class' => 'short',
			'label' => __( 'Third Category Number (Cannot be modified)', 'wc-jd-connector' ),
			'value' => get_post_meta( $variation->ID, '_wcjd_third_category_number', true )
	   	) );

	   	// Safe Days Custom field
	   	woocommerce_wp_text_input( array(
			'id' => '_wcjd_safe_days[' . $loop . ']',
			'class' => 'short',
			'label' => __( 'Safe Days (Cannot be modified)', 'wc-jd-connector' ),
			'value' => get_post_meta( $variation->ID, '_wcjd_safe_days', true )
	   	) );

	   	// Goods No
	   	woocommerce_wp_text_input( array(
			'id' => '_wcjd_goods_no[' . $loop . ']',
			'class' => 'short',
			'label' => __( 'Goods No', 'wc-jd-connector' ),
			'value' => get_post_meta( $variation->ID, '_wcjd_goods_no', true )
	   	) );

	   	// Po Order Number
	   	woocommerce_wp_text_input( array(
			'id' => '_wcjd_po_order_number[' . $loop . ']',
			'class' => 'short',
			'label' => __( 'Po Order Number', 'wc-jd-connector' ),
			'value' => get_post_meta( $variation->ID, '_wcjd_po_order_number', true )
	   	) );

	   	if( $variation->get_stock_quantity() > 0 ){
		   	// Sync with JD
		   	woocommerce_wp_checkbox( array(
			    'id'    => '_wcjd_sync_with_jd[' . $loop . ']',
			    'label' => __('Sync Data with JD', 'wc-jd-connector'),
			    'description'   => __( 'If checked the information will synchronized with JD', 'wc-jd-connector' )
		    ));
	   }

	   if( !empty( get_post_meta( $variation->ID, '_wcjd_po_order_number', true ) ) ){
			woocommerce_wp_checkbox( array(
			    'id'    => '_wcjd_cancel_current_po_number[' . $loop . ']',
			    'label' => __('Cancel Po Number', 'wc-jd-connector'),
			    'description'   => __( 'If checked the current Po number will be cancelled on JD', 'wc-jd-connector' )
		    ));
		}


	}

	public function wcjd_save_custom_field_variations( $variation_id, $i ) {
	    
	    // Barcode custom field
	    $barcode = $_POST['_wcjd_product_barcode'][$i];
	    if ( isset( $barcode ) ) update_post_meta( $variation_id, '_wcjd_product_barcode', esc_attr( $barcode ) );

	    // Third Category Number Custom field
	    $third_category_number = $_POST['_wcjd_third_category_number'][$i];
	    if ( isset( $third_category_number ) ) update_post_meta( $variation_id, '_wcjd_third_category_number', esc_attr( $third_category_number ) );

	    // Safe Days Custom field
	    $safe_days = $_POST['_wcjd_safe_days'][$i];
	    if ( isset( $safe_days ) ) update_post_meta( $variation_id, '_wcjd_safe_days', esc_attr( $safe_days ) );
	
	    // Goods Number Custom field
	    $goods_no = $_POST['_wcjd_goods_no'][$i];
	    if ( isset( $goods_no ) ) update_post_meta( $variation_id, '_wcjd_goods_no', esc_attr( $goods_no ) );

	    // Po Order Number Custom field
	    $po_order_number = $_POST['_wcjd_po_order_number'][$i];
	    if ( isset( $po_order_number ) ) update_post_meta( $variation_id, '_wcjd_po_order_number', esc_attr( $po_order_number ) );
		
		$sync_with_jd = isset( $_POST['_wcjd_sync_with_jd'][$i] ) ? 'yes' : 'no';
		$cancel_po_order = isset( $_POST['_wcjd_cancel_current_po_number'][$i] ) ? 'yes' : 'no';

		$variation = new WC_Product_Variation( $variation_id );
		$variation_name = implode(" / ", $variation->get_variation_attributes());
		$variation_quantity = $variation->get_stock_quantity() > 0 ? $variation->get_stock_quantity() : 10;

		//Compile the data here
	    $data = array();
	    $data['product_id'] = $variation_id;
	    $data['product_name'] = $variation_name;
	    $data['product_barcode'] = $barcode;
	    $data['third_category_number'] = $third_category_number;
	    $data['safe_days'] = $safe_days;
	    $data['goods_no'] = $goods_no;
	    $data['stock_quantity'] = $variation_quantity;
	    $data['po_order_number'] = $po_order_number;
	    $data['cancel_po_order'] = $cancel_po_order;

	    if( $sync_with_jd == 'yes' ){
	    	//Send the data for processing
	    	$this->wcjd_goods_info_handler( $data );
		}

	}


	public function wcjd_add_custom_field_variation_data( $variations ) {
	   $variations['_wcjd_product_barcode'] = '<div class="woocommerce_custom_field">Barcode: <span>' . get_post_meta( $variations[ 'variation_id' ], '_wcjd_product_barcode', true ) . '</span></div>';
	   $variations['_wcjd_third_category_number'] = '<div class="woocommerce_custom_field">Third Category Number: <span>' . get_post_meta( $variations[ 'variation_id' ], '_wcjd_third_category_number', true ) . '</span></div>';
	   $variations['_wcjd_safe_days'] = '<div class="woocommerce_custom_field">Safe Days: <span>' . get_post_meta( $variations[ 'variation_id' ], '_wcjd_safe_days', true ) . '</span></div>';
	   $variations['_wcjd_goods_no'] = '<div class="woocommerce_custom_field">Goods No: <span>' . get_post_meta( $variations[ 'variation_id' ], '_wcjd_goods_no', true ) . '</span></div>';
	   return $variations;
	}


	public function wcjd_goods_info_handler( $data ){

		$add_goods = true;

		if( isset( $data['goods_no'] ) && !empty( $data['goods_no'] ) ){
			$add_goods = false;
		}

		if( $add_goods ){
			$this->wcjd_api_add_goods( $data );
		} else {
			$this->wcjd_api_update_goods( $data );
		}

	} 


	public function wcjd_api_add_goods( $data ){

		$jd = WCJD()->helpers->jd_initiate_api();

		$req = new EclpGoodsTransportGoodsInfoRequest();

		$req->setDeptNo( get_option( 'wcjd_department_no' ) );
		$req->setIsvGoodsNo( $data['product_id'] );
		$req->setBarcodes( $data['product_barcode'] );
		$req->setThirdCategoryNo( $data['third_category_number'] );
		$req->setGoodsName( $data['product_name'] );
		$req->setSafeDays( $data['safe_days'] );

		$resp = $jd->execute($req, $jd->accessToken);

		if( isset( $resp->jingdong_eclp_goods_transportGoodsInfo_responce ) ) {
			$response = 'success';
			$goods_no = $resp->jingdong_eclp_goods_transportGoodsInfo_responce->goodsNo;
			$response_description = 'Product added successfully. Goods No: ' . $goods_no;
		} else if( isset( $resp->error_response ) ) {
			$response = 'failed';
			$response_code = $resp->error_response->code;
			//$response_desc = $resp->error_response->en_desc;
			$response_desc = $resp->error_response->zh_desc;
			$response_description = 'Product add failed. Code: ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Product add failed. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		//Update the product accordingly
		if( $response == 'success' ){
			update_post_meta( $data['product_id'], '_wcjd_goods_no', $goods_no );
		}
		

		// LOAD THE WC LOGGER
   		$logger = wc_get_logger();

   		// LOG NEW PRICE TO CUSTOM "price-changes" LOG
   		$logger->info( 'JD Goods Added ' . $data['product_id'] . ' Response: ' . $response_description );

   		//Add purchase order
   		$this->wcjd_add_purchase_order( $data );
		
	}

	public function wcjd_api_update_goods( $data ){
		
		$jd = WCJD()->helpers->jd_initiate_api();

		$req = new EclpGoodsUpdateGoodsInfoRequest();

		$req->setGoodsNo( $data['goods_no'] );
		$req->setDeptNo( get_option( 'wcjd_department_no' ) );
		$req->setIsvGoodsNo( $data['product_id'] );
		$req->setBarcodes( $data['product_barcode'] );
		//$req->setThirdCategoryNo( $data['third_category_number'] );
		//$req->setGoodsName( $data['product_name'] );
		//$req->setSafeDays( $data['safe_days'] );

		$resp = $jd->execute( $req, $jd->accessToken );

		if( isset( $resp->jingdong_eclp_goods_updateGoodsInfo_responce ) && $resp->jingdong_eclp_goods_updateGoodsInfo_responce->updateResult ) {
			$response = 'success';
			$response_description = 'Product updated successfully.';
		} else if( isset( $resp->error_response ) ) {
			$response = 'failed';
			$response_code = $resp->error_response->code;
			//$response_desc = $resp->error_response->en_desc;
			$response_desc = $resp->error_response->zh_desc;
			$response_description = 'Product update failed. Code: ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Product update failed. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		// LOAD THE WC LOGGER
   		$logger = wc_get_logger();

   		// LOG NEW PRICE TO CUSTOM "price-changes" LOG
   		$logger->info( 'JD Goods Update ' . $data['product_id'] . ' Response: ' . $response_description );

   		

   		$cancel_po_order = false;

		if( isset( $data['cancel_po_order'] ) && $data['cancel_po_order'] == 'yes' ){
			$cancel_po_order = true;
		}

		if( $cancel_po_order ){
			// Cancel purchase order
   			$this->wcjd_cancel_purchase_order( $data );
		} else {
			// Add purchase order
   			$this->wcjd_add_purchase_order( $data );
		}

	}

	public function wcjd_add_purchase_order( $data ) {

		if ( ! $data ) {
			return;
		}

		$jd = WCJD()->helpers->jd_initiate_api();

		$req = new EclpPoAddPoOrderRequest();

		$req->setSpPoOrderNo( $data['product_id'] );
		$req->setDeptNo( get_option( 'wcjd_department_no' ) );
		$req->setWhNo( get_option( 'wcjd_warehouse_no' ) );
		$req->setSupplierNo( get_option( 'wcjd_supplier_no' ) );
		$req->setIsvGoodsNo( $data['product_id'] );
		$req->setNumApplication( $data['stock_quantity'] ); //Quantity in stock
		$req->setGoodsStatus( 1 );  //1 Good 2 Defect 3 Sample

		$resp = $jd->execute( $req, $jd->accessToken );

		if( isset( $resp->jingdong_eclp_po_addPoOrder_responce ) ) {
			$response = 'success';
			$po_order_no = $resp->jingdong_eclp_po_addPoOrder_responce->poOrderNo;
			$response_description = 'Product replenished successfully. Po Order No: ' . $po_order_no;
		} else if( isset( $resp->error_response ) ) {
			$response = 'failed';
			$response_code = $resp->error_response->code;
			$response_desc = $resp->error_response->zh_desc;
			$response_description = 'Product could not be replenished. Code: ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Product could not be replenished. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		//Update the product accordingly
		if( $response == 'success' ){
			update_post_meta( $data['product_id'], '_wcjd_po_order_number', $po_order_no );
		}
		

		// LOAD THE WC LOGGER
   		$logger = wc_get_logger();

   		// LOG NEW PRICE TO CUSTOM "price-changes" LOG
   		$logger->info( 'JD Goods replenished ' . $data['product_id'] . ' Response: ' . $response_description );

	}


	public function wcjd_cancel_purchase_order( $data ) {

		if ( ! $data ) {
			return;
		}

		$jd = WCJD()->helpers->jd_initiate_api();

		$req = new EclpPoCancalPoOrderRequest();

		$req->setPoOrderNo( $data['po_order_number'] );

		$resp = $jd->execute( $req, $jd->accessToken );

		if( isset( $resp->jingdong_eclp_po_cancalPoOrder_responce ) ) {
			$response = 'success';
			$result = $resp->jingdong_eclp_po_cancalPoOrder_responce->poResult;
			$response_description = 'Purchase Order cancellation response: ' . $result->msg;
		} else if( isset( $resp->error_response ) ) {
			$response = 'failed';
			$response_code = $resp->error_response->code;
			$response_desc = $resp->error_response->zh_desc;
			$response_description = 'Purchase order could not be cancelled ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Purchase order could not be cancelled. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		//Update the product accordingly
		if( $response == 'success' ){
			update_post_meta( $data['product_id'], '_wcjd_po_order_number', '' );
		}
		

		// LOAD THE WC LOGGER
   		$logger = wc_get_logger();

   		// Add log information
   		$logger->info( 'Purchase order cancellation ' . $data['product_id'] . ' Response: ' . $response_description );

	}


	public function wcjd_order_placed( $order_id, $old_status, $new_status, $order ) {
		
		if ( ! $order_id ) {
			return;
		}

		if ( $new_status != 'processing' ) {
			return;
		}

		// Allow code execution only once 
    	if( get_post_meta( $order_id, '_jd_order_created', true ) ) {
    		return;
    	}

		// Getting an instance of the order object
    	$order = wc_get_order( $order_id );

    	// Product Ids variable
    	$product_ids = '';
    	$product_quantities = '';
    	$product_jd_ids = '';

    	//Items count
    	$items_count = count( $order->get_items() );
    	$count = 0;

    	// Loop through the order items
	    foreach ( $order->get_items() as $item_id => $item ) {

	    	$count++;

	        if( $item['variation_id'] > 0 ){
	            $product_id = $item['variation_id']; // variable product
	        } else {
	            $product_id = $item['product_id']; // simple product
	        }

	        $product_jd_ids .= get_post_meta( $product_id, '_wcjd_goods_no', true );

	        $product_ids .= $product_id; //Use another value per product
	        //$product_ids .= 'EMG4418280625455';
	        $product_quantities .= $item->get_quantity(); //Item quantity

	        if( $count < $items_count ){
	        	$product_ids .= ",";
	        	$product_quantities .= ",";
	        	$product_jd_ids . ",";
	        }

	    }

		//Get esssential data
		$jd = WCJD()->helpers->jd_initiate_api();

		$req = new EclpOrderAddOrderRequest();

		//Set the needed values
		$req->setDepartmentNo( get_option( 'wcjd_department_no' ) );
		$req->setIsvSource( get_option( 'wcjd_isv_source' ) );
		$req->setShopNo( get_option( 'wcjd_shop_no' ) );
		$req->setWarehouseNo( get_option( 'wcjd_warehouse_no' ) );
		$req->setConsigneeName( get_option( 'wcjd_consignee_name' ) );
		$req->setConsigneeMobile( get_option( 'wcjd_consignee_mobile' ) );
		$req->setConsigneeAddress( get_option( 'wcjd_consignee_address' ) );
		$req->setSalePlatformSource( get_option( 'wcjd_sale_platform_source' ) );
		$req->setOrderMark( get_option( 'wcjd_order_mark' ) );
		$req->setIsvUUID( $order_id ); //Woocommerce Order ID
		$req->setQuantity( $product_quantities ); //Order Quantity
		$req->setIsvGoodsNo( $product_ids );
		$req->setSkuGoodsLevel( 100 ); // A good product is 100，Defective product is 200

		$resp = $jd->execute( $req, $jd->accessToken );

        if( isset( $resp->jingdong_eclp_order_addOrder_responce ) ) {
			$response = 'success';
			$eclp_so_no = $resp->jingdong_eclp_order_addOrder_responce->eclpSoNo;
			$response_description = 'Order placed successfully. eclpSoNo: ' . $eclp_so_no;
		} else if( isset( $resp->error_response ) ) {
			$response = 'failed';
			$response_code = $resp->error_response->code;
			$response_desc = $resp->error_response->zh_desc;
			$response_description = 'Order could not be placed. Code: ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Order could not be placed. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		//Update the product accordingly
		if( $response == 'success' ){
			$order->update_meta_data( '_wcjd_eclp_so_no', wc_clean( $eclp_so_no ) );
			$order->update_meta_data( '_jd_order_created', true );
		}
		

		// LOAD THE WC LOGGER
   		$logger = wc_get_logger();

   		// Add order notes
   		$order->add_order_note( sprintf( __('JD Order Placement: %s', 'wc-jd-connector'), $response_description ) );

   		// Log the information
   		$logger->info( 'JD Order Placed ' . $eclp_so_no . ' Response: ' . $response_description );

		// Add the note
        $order->save();	

        // Since Waybill Number is not available immediately, delay query for 5 mins
        wp_schedule_single_event( time() + 300, 'wcjd_query_way_bill', array( $order_id ) );

        // Get Way Bill number via the query
        //$this->wcjd_query_eclp_order( $order_id );

        // Get tracking information
        //$this->wcjd_order_tracking_action_handler( $order );

	}

	/**
	 * Display field value on the order edit page
	 */
	public function wcjd_custom_order_meta( $order ){
	    echo '<p><strong>' . __('JD Order Number', 'wc-jd-connector') . ':</strong> <br/>' . get_post_meta( $order->get_id(), '_wcjd_eclp_so_no', true ) . '</p>';
	}
	

	public function wcjd_cancel_order( $order_id, $old_status, $new_status, $order ) {

		if ( $new_status == 'cancelled' ) {

			// Get esssential data
			$eclp_so_no = get_post_meta( $order_id, '_wcjd_eclp_so_no', true );

			$jd = WCJD()->helpers->jd_initiate_api();
			$req = new EclpOrderCancelOrderRequest();
			$req->setEclpSoNo( $eclp_so_no );
			$resp = $jd->execute( $req, $jd->accessToken );

			if( isset( $resp->jingdong_eclp_order_cancelOrder_responce ) ) {
				$response = 'success';
				$cancelorder_result = $resp->jingdong_eclp_order_cancelOrder_responce->cancelorder_result;
				$cancel_message = $cancelorder_result->msg;
				$cancel_code = $cancelorder_result->code;
				$response_description = 'Order cancelled successfully. Message: ' . $cancel_message . ' Code: ' . $cancel_code;
			} else if( isset( $resp->error_response ) ) {
				$response = 'failed';
				$response_code = $resp->error_response->code;
				//$response_desc = $resp->error_response->en_desc;
				$response_desc = $resp->error_response->zh_desc;
				$response_description = 'Order could not be cancelled. Code: ' . $response_code . ' Desc: ' . $response_desc;
			} else {
				$response = 'unknown';
				$response_description = 'Order could not be cancelled. Unknown response from the JD Endpoint. ' . serialize( $resp );
			}

			// LOAD THE WC LOGGER
	   		$logger = wc_get_logger();

	   		// Log the information
	   		$logger->info( 'JD Order Cancel Response: ' . $response_description );

	   		// Add order notes
	   		$order->add_order_note( sprintf( __('JD Order Cancellation: %s', 'wc-jd-connector'), $response_description ) );

			// Add the note
	        $order->save();

		}

	}

	public function wcjd_query_eclp_order( $order_id = 0 ) {

		// Get the order
		$order = wc_get_order( $order_id );

		if( ! is_object( $order ) ){
			return;
		}

		$eclp_so_no = get_post_meta( $order_id, '_wcjd_eclp_so_no', true );

		$jd = WCJD()->helpers->jd_initiate_api();
		$req = new EclpOrderQueryOrderRequest();
		$req->setEclpSoNo( $eclp_so_no );

		$resp = $jd->execute( $req, $jd->accessToken );

		if( isset( $resp->jingdong_eclp_order_queryOrder_responce ) ) {
			$response = 'success';
			$queryorder_result = $resp->jingdong_eclp_order_queryOrder_responce->queryorder_result;
			$way_bill = $queryorder_result->wayBill;
			$response_description = 'Order queried successfully. Way Bill: ' . $way_bill;
		} else if( isset( $resp->error_response ) ) {
			$response = 'failed';
			$response_code = $resp->error_response->code;
			//$response_desc = $resp->error_response->en_desc;
			$response_desc = $resp->error_response->zh_desc;
			$response_description = 'Order could not be queried. Code: ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Order could not be queried. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		//Update the product accordingly
		if( $response == 'success' ){
			$order->update_meta_data( '_wcjd_way_bill', wc_clean( $way_bill ) );
		}

		// LOAD THE WC LOGGER
	   	$logger = wc_get_logger();

	   	// Log the information
	   	$logger->info( 'JD Order Query Response: ' . $response_description );

	   	// Add order notes
	   	$order->add_order_note( sprintf( __('JD Order Query: %s', 'wc-jd-connector'), $response_description ) );

		// Add the note
	    $order->save();

	}

	/**
	 * Add Custom Order action
	 */
	public function wcjd_add_order_meta_box_action(){

		$actions['wc_jd_tracking_order_action'] = __( 'Update JD Tracking Information', 'wc-jd-connector' );
		
		return $actions;

	}

	/**
	 * Order tracking handler
	 */
	public function wcjd_order_tracking_action_handler( $order ){

		if ( ! is_object( $order ) ) {
			return;
		}

		// Get required data
		$way_bill = get_post_meta( $order->get_id(), '_wcjd_way_bill', true );

		if( empty( $way_bill ) ) {
			// Attempt to get Waybill number via the api
			$this->wcjd_query_eclp_order( $order->get_id() );

			// Now get the waybill number
			$way_bill = get_post_meta( $order->get_id(), '_wcjd_way_bill', true );
		}

		if( empty( $way_bill ) ){
			return;
		}

		$jd = WCJD()->helpers->jd_initiate_api();
		$req = new EclpCoGotoB2BSWbMainAllTrackRequest();

		$req->setDeptNo( get_option( 'wcjd_department_no' ) );
		$req->setNewWBType( 2 );
		$req->setNo( $way_bill );
		$resp = $jd->execute( $req, $jd->accessToken );

		if( isset( $resp->jingdong_eclp_co_gotoB2BSWbMainAllTrack_responce ) ) {
			$response 			= 'success';
			$CoCreateLwbResult 	= $resp->jingdong_eclp_co_gotoB2BSWbMainAllTrack_responce->CoCreateLwbResult_result;
			$b2bLwbTrack 		= $CoCreateLwbResult->b2bLwbTrack;
			$resultCode 		= $CoCreateLwbResult->resultCode;
			$resultMsg 			= $CoCreateLwbResult->resultMsg;

			// Loop through the response
			$tracking_information = array();

			if( count( $b2bLwbTrack ) > 0 ){
				foreach( $b2bLwbTrack as $key => $trackinfo ){
					$tracking_information[$key]['title'] = $trackinfo->opeTitle;
					$tracking_information[$key]['remark'] = $trackinfo->opeRemark;
					$tracking_information[$key]['time'] = $trackinfo->opeTime;
					//$tracking_information[$key]['name'] = $trackinfo->opeName;
					//$tracking_information[$key]['waybillCode'] = $trackinfo->waybillCode;
				}
			}

			delete_post_meta( $order->get_id(), '_order_tracking_info' );
			update_post_meta( $order->get_id(), '_jd_tracking_data', $tracking_information );
			$tracking_information = json_encode( $tracking_information, JSON_UNESCAPED_UNICODE );
			$response_description = 'Tracking information response: ' . $tracking_information . ' Message: ' . $resultMsg . ' Code: ' . $resultCode;
		} else if( isset( $resp->error_response ) ) {
			$response 				= 'failed';
			$response_code 			= $resp->error_response->code;
			$response_desc 			= $resp->error_response->zh_desc;
			$response_description 	= 'Tracking information could not be obtained. Code: ' . $response_code . ' Desc: ' . $response_desc;
		} else {
			$response = 'unknown';
			$response_description = 'Tracking information could not be obtained. Unknown response from the JD Endpoint. ' . serialize( $resp );
		}

		// LOAD THE WC LOGGER
	   	$logger = wc_get_logger();

	   	// Log the information
	   	$logger->info( 'JD Order Tracking Response: ' . $response_description );

	   	// Add order notes
	   	//$order->add_order_note( sprintf( __('JD Order Tracking: %s', 'wc-jd-connector'), $response_description ) );

		// Add the note
	    $order->save();

	}


	/*public function wcjd_add_api_tracking_information( $response, $object, $request ){

		if( empty( $response->data ) ){
        	return $response;
		}

		$order_id = $object->get_id();
		$response->data['jd_tracking_data'] = get_post_meta( $order_id, '_order_tracking_info', true );
    	
    	return $response;

	}*/

}
