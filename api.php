<?php
namespace WFPCheckout;

defined( 'ABSPATH' ) || exit;

function valid_signature( $data, $key, $refund = false ) {
	$fields = [ 'merchantAccount', 'orderReference' ];
	if ( ! $refund ) {
		$fields = array_merge( $fields, [ 'amount', 'currency', 'authCode', 'cardPan' ] );
	}
	$fields[] = 'transactionStatus';
	$fields[] = 'reasonCode';
	$parts = [];
	foreach ( $fields as $field ) {
		$value = $data[ $field ] ?? '';
		if ( ! is_scalar( $value ) || false !== strpos( (string) $value, ';' ) ) {
			return false;
		}
		$parts[] = $value;
	}
	return $key && is_string( $data['merchantSignature'] ?? null )
		&& hash_equals( hash_hmac( 'md5', implode( ';', $parts ), $key ), $data['merchantSignature'] );
}

function api_request( $order, $ref, $type, $params = [] ) {
	$credentials = credentials( attempt_mode( $order, $ref ) );
	if ( ! $credentials || ID !== $order->get_payment_method()
		|| ! in_array( $ref, wp_list_pluck( $order->get_meta( '_wfp_attempt', false ), 'value' ), true ) ) {
		return null;
	}
	[ $account, $key ] = $credentials;
	$parts = [ $account, $ref ];
	if ( 'REFUND' === $type ) {
		$parts[] = $params['amount'];
		$parts[] = $params['currency'];
	}
	$body = [
		'transactionType' => $type,
		'merchantAccount' => $account,
		'orderReference' => $ref,
		'apiVersion' => 1,
		'merchantSignature' => hash_hmac( 'md5', implode( ';', $parts ), $key ),
	] + $params;
	$response = wp_remote_post( 'https://api.wayforpay.com/api', [
		'timeout' => 12, 'redirection' => 0,
		'headers' => [ 'Content-Type' => 'application/json' ],
		'body' => wp_json_encode( $body ),
	] );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $response )
		|| $account !== ( $data['merchantAccount'] ?? null ) || $ref !== ( $data['orderReference'] ?? null )
		|| ! is_string( $data['transactionStatus'] ?? null )
		|| ! valid_signature( $data, $key, 'REFUND' === $type ) ) {
		log_event( $type . ' response unavailable or unverified', $order->get_id(), 'warning' );
		return null;
	}
	log_event( $type . ' response verified', $order->get_id() );
	return $data;
}

function with_order_lock( $id, $callback ) {
	global $wpdb;
	$lock = 'wfp_' . md5( $wpdb->prefix . $id );
	// MySQL advisory locks are connection-specific. A cached value cannot serialize
	// concurrent callbacks and refunds, and WordPress has no advisory lock API.
	if ( ! $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
		return null;
	}
	try {
		return $callback( wc_get_order( $id ) );
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
}
