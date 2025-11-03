<?php

/**
 *	WooCommerce settings page
 *
 *	This code creates a full WooCommerce settings page by extending the WC_Settings_Page class.
 *	By extending the WC_Settings_Page class, we can control every part of the settings page.
 *
 *	@author Felix Kipyego
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'Wc_Jd_WooCommerce_Settings_Page', false ) ) {
	return new Wc_Jd_WooCommerce_Settings_Page();
}

class Wc_Jd_WooCommerce_Settings_Page extends WC_Settings_Page {
	
	public function __construct() {

		$this->id = 'wc_jd_options';
		$this->label = __( 'JD Connector', 'wc-jd-connector' );

		/**
		 *	Define all hooks instead of inheriting from parent
		 */

		// Add the tab to the tabs array
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_settings_page' ), 99 );

		// Add new section to the page
		add_action( 'woocommerce_sections_' . $this->id, array( $this, 'output_sections' ) );

		// Add settings
		add_action( 'woocommerce_settings_' . $this->id, array( $this, 'output' ) );

		// Process/save the settings
		add_action( 'woocommerce_settings_save_' . $this->id, array( $this, 'save' ) );

	}

	/**
	 *	Get sections
	 *
	 *	@return array
	 */
	public function get_sections() {

		// Must contain more than one section to display the links
		// Make first element's key empty ('')
		$sections = array(
			'' => __( 'API Options', 'wc-jd-connector' ),
			'jd_order_data' => __( 'JD Order Data', 'wc-jd-connector' ),
		);

		return apply_filters( 'woocommerce_get_sections_' . $this->id, $sections );

	}

	/**
	 *	Output sections
	 */
	public function output_sections() {

		global $current_section;

		$sections = $this->get_sections();

		if ( empty( $sections ) || 1 === sizeof( $sections ) ) {
			return;
		}

		echo '<ul class="subsubsub">';

		$array_keys = array_keys( $sections );

		foreach ( $sections as $id => $label ) {
			echo '<li><a href="' . admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) ) . '" class="' . ( $current_section == $id ? 'current' : '' ) . '">' . $label . '</a> ' . ( end( $array_keys ) == $id ? '' : '|' ) . ' </li>';
		}

		echo '</ul><br class="clear" />';

	}

	/**
	 *	Get settings array
	 *
	 *	@return array
	 */
	public function get_settings() {

		global $current_section;

		$state_check = date('Ymd');
		$callback_url = home_url( 'wp-json/wcjd/v1/callback' );
		$app_key = get_option( 'wcjd_app_key' );
		$app_secret = get_option( 'wcjd_app_secret' );
		$link = '';

		//Display access token and refresh token
		$access_token = get_option( 'wcjd_access_token' );
		$refresh_token = get_option( 'wcjd_refresh_token' );


		$token_content = '';
		if( !empty( $access_token ) ){
			$token_content = '<br/><br/>Access Token: ' . $access_token . ' <br/>Refresh Token: ' . $refresh_token;
		} else {
			$token_content = '<br/><br/><span style="color: #F00;">Please generate access token.</span>';
		}


		if( !empty($app_key) && !empty($app_secret) ){
			$link = 'https://open-oauth.jd.com/oauth2/to_login?app_key=' . $app_key . '&response_type=code&redirect_uri=' . $callback_url . '&state=' . $state_check . '&scope=snsapi_base';
		}

		if ( $current_section == 'jd_order_data' ) {

			$settings = array();

			$settings[] = array( 
				'title' => __( 'JD Data', 'wc-jd-connector' ), 
				'type' => 'title', 
				'id' => 'jd_data_options'
			);

			$settings[] = array(
				'name'     => __( 'Department Number', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Department No', 'wc-jd-connector' ),
				'id'       => 'wcjd_department_no',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Warehouse No', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Warehouse No', 'wc-jd-connector' ),
				'id'       => 'wcjd_warehouse_no',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'ISV Source', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD ISV Source', 'wc-jd-connector' ),
				'id'       => 'wcjd_isv_source',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Sale Platform Source', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Sale Platform Source', 'wc-jd-connector' ),
				'id'       => 'wcjd_sale_platform_source',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Consignee Name', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Consignee Name', 'wc-jd-connector' ),
				'id'       => 'wcjd_consignee_name',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Consignee Address', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Consignee Address', 'wc-jd-connector' ),
				'id'       => 'wcjd_consignee_address',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Consignee Mobile', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Consignee Mobile', 'wc-jd-connector' ),
				'id'       => 'wcjd_consignee_mobile',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Order Mark', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Order Mark', 'wc-jd-connector' ),
				'id'       => 'wcjd_order_mark',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Shop No', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Shop No', 'wc-jd-connector' ),
				'id'       => 'wcjd_shop_no',
				'type'     => 'text',
			);

			$settings[] = array(
				'name'     => __( 'Supplier No', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Supplier No', 'wc-jd-connector' ),
				'id'       => 'wcjd_supplier_no',
				'type'     => 'text',
			);

			$settings[] = array(
				'type' 	=> 'sectionend',
				'id' 	=> 'wcjd_order_section_1'
			);

		} else {

			$settings = array();

			$settings[] = array(
				'title' => __( 'WooCommerce JD Connector', 'wc-jd-connector' ),
				'desc'  => __( 'API integration between a Woocommerce site and JD.com', 'wc-jd-connector' ),
				'type'  => 'title',
				'id'    => 'wcjd_section_1',
			);

			//$settings[] = array(
			//	'title'         => __( 'Enable WC JD Connector', 'wc-jd-connector' ),
			//	'desc'          => __( 'Turn WooCommerce JD Connector on.', 'wc-jd-connector' ),
			//	'desc_tip'      => __( 'Once this is turned on, the plugin will be able to send and receive data from JD.com', 'wc-jd-connector' ),
			//	'id'            => 'wcjd_active',
			//	'type'          => 'checkbox',
			//	'checkboxgroup' => 'start',
			//	'default'       => 'no',
			//	'autoload'      => false,
			//);

			$settings[] = array(
				'name'     => __( 'App Key', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Application Key', 'wc-jd-connector' ),
				'id'       => 'wcjd_app_key',
				'type'     => 'text',
				'desc'     => __( 'JD Application Key', 'wc-jd-connector' ),
			);

			$settings[] = array(
				'name'     => __( 'App Secret', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Application Secret', 'wc-jd-connector' ),
				'id'       => 'wcjd_app_secret',
				'type'     => 'password',
				'desc'     => __( 'JD Application Secret', 'wc-jd-connector' ),
			);

			$settings[] = array(
				'name'     => __( 'Access Token', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Access Token', 'wc-jd-connector' ),
				'id'       => 'wcjd_access_token',
				'type'     => 'text',
				'desc'     => __( 'JD Access Token', 'wc-jd-connector' ),
			);

			$settings[] = array(
				'name'     => __( 'Refresh Token', 'wc-jd-connector' ),
				'desc_tip' => __( 'JD Refresh Token', 'wc-jd-connector' ),
				'id'       => 'wcjd_refresh_token',
				'type'     => 'text',
				'desc'     => __( 'JD Refresh Token', 'wc-jd-connector' ),
			);


			$settings[] = array(
				'name'     => __( 'WayBill Tracking Token', 'wc-jd-connector' ),
				'desc_tip' => __( 'This token is generated by WooCommerce Site and provided to JD Contact', 'wc-jd-connector' ),
				'id'       => 'wcjd_waybill_traking_token',
				'type'     => 'text',
				'desc'     => __( 'JD Refresh Token', 'wc-jd-connector' ),
				'desc'  => sprintf( __( 'Auto-generate Token example: %s', 'wc-jd-connector' ), wp_generate_password(20, false)),
			);

			$settings[] = array(
				'type' => 'sectionend',
				'id'   => 'wcjd_section_1',
			);

			if( !empty( $link ) ){
				$settings[] = array(
					'title' => __( 'Get Authorization Code', 'wc-jd-connector' ),
					'desc'  => sprintf( __( 'Click <a href="%s" target="_blank">here</a> to get authorization code. Ensure that Callback URL on JD console is %s %s', 'wc-jd-connector' ), $link, $callback_url, $token_content),
					'type'  => 'title',
					'id'    => 'wcjd_section_2',
				);
			}

			$settings[] = array(
				'type' 	=> 'sectionend',
				'id' 	=> 'wcjd_section_2'
			);

		}

		return apply_filters( 'woocommerce_get_settings_' . $this->id, $settings );

	}

	/**
	 *	Output the settings
	 */
	public function output() {

		$settings = $this->get_settings();

		WC_Admin_Settings::output_fields( $settings );

	}

	/**
	 *	Process save
	 *
	 *	@return array
	 */
	public function save() {

		global $current_section;

		$settings = $this->get_settings();

		WC_Admin_Settings::save_fields( $settings );

		if ( $current_section ) {
			do_action( 'woocommerce_update_options_' . $this->id . '_' . $current_section );
		}

	}

}

return new Wc_Jd_WooCommerce_Settings_Page();