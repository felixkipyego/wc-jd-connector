<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class Wc_Jd_Connector_Helpers
 *
 * This class contains repetitive functions that
 * are used globally within the plugin.
 *
 * @package		WCJD
 * @subpackage	Classes/Wc_Jd_Connector_Helpers
 * @author		Felix Kipyego
 * @since		1.0.0
 */
class Wc_Jd_Connector_Helpers {
	 
	/**
	 * Output some text
	 *
	 * WCJD()->helpers->is_enabled();
	 * @param	string	$text	The text to output
	 * @since	1.0.0
	 *
	 * @return	void
	 */
	public function is_enabled(){
		
		$active = get_option( 'wcjd_active' );

		if( ! empty( $active ) && $active ){
		 	return true;
		} else {
			return false;
		}

	}

	 /**
	 * Execute Get Request
	 *
	 * @access	public
	 * @since	1.0.0
	 *
	 */
	public function execute_get_request( $url ) {

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url );
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        $result = curl_exec($curl);

        if (!$result) {
            die("Connection Failure");
        }

        curl_close($curl);

        return $result;

    }

	 public function generate_access_token( $authorization_code = "" ){

		$app_key = get_option( 'wcjd_app_key' );
		$app_secret = get_option( 'wcjd_app_secret' );

		$url = sprintf("%s?%s", 'https://open-oauth.jd.com/oauth2/access_token', http_build_query(array(
	        "app_key" 	 => $app_key,
	        "app_secret" => $app_secret,
	        "grant_type" => 'authorization_code',
	        "code" 		 => $authorization_code
	    )));

	    $returned_response = json_decode( $this->execute_get_request( $url ) );
	    $access_token = isset( $returned_response->access_token ) ? $returned_response->access_token : '';
	    $refresh_token = isset( $returned_response->refresh_token ) ? $returned_response->refresh_token : '';
	    
	    if( ! empty( $access_token ) && ! empty( $refresh_token ) ){
	    	update_option( 'wcjd_access_token', $access_token );
	    	update_option( 'wcjd_refresh_token', $refresh_token );

	    	return true;

	    } else {

	    	return false;

	    }
	    
	}


    /**
	 * Refresh the validity period of the authorization
	 *
	 * @access	public
	 * @since	1.0.0
	 *
	 */
	public function refresh_authorization_validity_period() {

		$app_key = get_option( 'wcjd_app_key' );
		$app_secret = get_option( 'wcjd_app_secret' );
		$refresh_token = get_option( 'refresh_token' );

		$url = sprintf("%s?%s", 'https://open-oauth.jd.com/oauth2/refresh_token', http_build_query(array(
	        "app_key" 	 	=> $app_key,
	        "app_secret" 	=> $app_secret,
	        "grant_type" 	=> 'refresh_token',
	        "refresh_token" => $refresh_token
	    )));

	    $returned_response = json_decode( $this->execute_get_request( $url ) );
	    $access_token = isset( $returned_response->access_token ) ? $returned_response->access_token : '';
	    $refresh_token = isset( $returned_response->refresh_token ) ? $returned_response->refresh_token : '';
	        
	    update_option( 'wcjd_access_token', $access_token );
	    update_option( 'wcjd_refresh_token', $refresh_token );

	}

	/**
	 * Current datetime in UTC
	 *
	 * WCJD()->helpers->current_datetime_utc();	
	 * @since	1.0.0
	 *
	 * @return	string
	 */
	public function current_datetime_utc(){
		
		$dateTime = date("Y-m-d H:i:s");

		$newDateTime = new DateTime($dateTime);

		$newDateTime->setTimezone(new DateTimeZone("UTC"));

		$dateTimeUTC = $newDateTime->format("Y-m-d H:i:s");

		return $dateTimeUTC;

	}


	/**
	 * JD initiate API
	 *
	 * WCJD()->helpers->jd_initiate_api();	
	 * @since	1.0.0
	 *
	 * @return	object
	 */
	public function jd_initiate_api(){

		$jd = new JdClient();
		$jd->appKey = get_option( 'wcjd_app_key' );
		$jd->appSecret = get_option( 'wcjd_app_secret' );
		$jd->accessToken = get_option( 'wcjd_access_token' );
		$jd->serverUrl = WCJD_API_SERVICE;

		return $jd;
		
	}

}
