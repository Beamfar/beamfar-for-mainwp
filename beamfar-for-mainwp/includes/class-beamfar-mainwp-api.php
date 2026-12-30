<?php
/**
 * Reads the Beamfar public API, version 1.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * GET requests to `https://app.beamfar.com/api/v1`, and to nowhere else: the address is fixed here and there is no setting for it.
 *
 * - Redirects are not followed, so the key cannot travel to another address.
 * - Every request has a time limit, and the size of the answer is capped.
 * - The key is sent in the Authorization header only: never in an address, never in a message, never in a log.
 */
final class Beamfar_MainWP_Api {

	/**
	 * The Beamfar app: the only host this add-on talks to.
	 */
	const HOST = 'https://app.beamfar.com';

	/**
	 * Seconds to wait for one answer.
	 */
	const TIMEOUT = 6;

	/**
	 * Largest answer read, in bytes.
	 */
	const MAX_BYTES = 2097152;

	/**
	 * The API key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * A client for one key.
	 *
	 * @param string $key From Beamfar_MainWP_Util::check_api_key().
	 */
	public function __construct( $key ) {
		$this->key = (string) $key;
	}

	/**
	 * Keep the key out of var_dump() and print_r().
	 *
	 * @return array<string,string>
	 */
	public function __debugInfo() {
		return array( 'host' => self::HOST );
	}

	/**
	 * One GET request.
	 *
	 * @param string              $path  Path below /api/v1, with its first slash.
	 * @param array<string,mixed> $query Query arguments.
	 * @return array{ok:bool,data?:array,code?:string,wait?:int} The decoded answer, or a failure.
	 */
	public function get( $path, array $query = array() ) {
		if ( '' === $this->key ) {
			return self::failure( 'invalid_api_key' );
		}
		$url = self::HOST . '/api/v1' . $path;
		if ( $query ) {
			$url .= '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		}
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => self::TIMEOUT,
				'redirection'         => 0,
				'limit_response_size' => self::MAX_BYTES,
				'user-agent'          => 'Beamfar-MainWP/' . BEAMFAR_MAINWP_VERSION,
				'headers'             => array(
					'Authorization' => 'Bearer ' . $this->key,
					'Accept'        => 'application/json',
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::failure( 'unreachable' );
		}
		return self::parse(
			wp_remote_retrieve_response_code( $response ),
			wp_remote_retrieve_body( $response ),
			wp_remote_retrieve_header( $response, 'retry-after' )
		);
	}

	/**
	 * Turn an HTTP answer into a result. The server's own message is never passed on: messages() says what happened in our words.
	 *
	 * @param int|string $status      HTTP status.
	 * @param string     $body        Body.
	 * @param mixed      $retry_after Value of the Retry-After header.
	 * @param int|null   $now         Unix time (now, when left out).
	 * @return array{ok:bool,data?:array,code?:string,wait?:int}
	 */
	public static function parse( $status, $body, $retry_after = '', $now = null ) {
		$status = (int) $status;
		$now    = ( null === $now ) ? time() : (int) $now;
		$data   = json_decode( (string) $body, true );
		if ( 200 === $status ) {
			return is_array( $data ) ? array(
				'ok'   => true,
				'data' => $data,
			) : self::failure( 'bad_answer' );
		}
		$error = ( is_array( $data ) && is_array( $data['error'] ?? null ) ) ? $data['error'] : array();
		$code  = is_string( $error['code'] ?? null ) ? $error['code'] : '';
		if ( ! isset( self::messages()[ $code ] ) ) {
			$code = self::code_for_status( $status );
		}
		if ( 'quota_exceeded' === $code ) {
			// The month may have weeks to go, but the plan can change today: ask again a few times a day.
			$left = (int) Beamfar_MainWP_Util::parse_time( $error['resets_at'] ?? null ) - $now;
			return self::failure( $code, max( 0, min( 6 * 3600, $left ) ) );
		}
		$wait = is_numeric( $retry_after ) ? $retry_after : ( $error['retry_after_s'] ?? '' );
		return self::failure( $code, is_numeric( $wait ) ? max( 1, min( 900, (int) $wait ) ) : 0 );
	}

	/**
	 * What a status means when the answer names no reason we know.
	 *
	 * @param int $status HTTP status.
	 * @return string A key of messages().
	 */
	private static function code_for_status( $status ) {
		$codes = array(
			401 => 'invalid_api_key',
			403 => 'insufficient_scope',
			429 => 'rate_limited',
		);
		return $codes[ $status ] ?? ( $status >= 500 ? 'server_error' : 'bad_answer' );
	}

	/**
	 * A failed result.
	 *
	 * @param string $code A key of messages().
	 * @param int    $wait Seconds to wait before the next try (0: the answer did not say).
	 * @return array{ok:bool,code:string,wait:int}
	 */
	private static function failure( $code, $wait = 0 ) {
		return array(
			'ok'   => false,
			'code' => $code,
			'wait' => (int) $wait,
		);
	}

	/**
	 * What went wrong and what to do about it.
	 *
	 * @return array<string,string>
	 */
	public static function messages() {
		return array(
			'unreachable'               => __( 'Beamfar could not be reached. Check that this server may make outgoing https requests to app.beamfar.com.', 'beamfar-for-mainwp' ),
			'bad_answer'                => __( 'The answer was not one of the Beamfar API. A proxy or a firewall on this server may be changing requests.', 'beamfar-for-mainwp' ),
			'invalid_api_key'           => __( 'Beamfar did not accept the key. Create a new key with the read scope in Beamfar and save it here.', 'beamfar-for-mainwp' ),
			'api_key_revoked'           => __( 'This key was revoked in Beamfar. Create a new key with the read scope and save it here.', 'beamfar-for-mainwp' ),
			'api_key_expired'           => __( 'This key has expired. Create a new key with the read scope in Beamfar and save it here.', 'beamfar-for-mainwp' ),
			'api_key_owner_gone'        => __( 'The person who created this key no longer has access in Beamfar. Create a new key with a current account and save it here.', 'beamfar-for-mainwp' ),
			'not_in_plan'               => __( 'The Beamfar plan of this organisation does not include the API. Check the plan in Beamfar.', 'beamfar-for-mainwp' ),
			'insufficient_scope'        => __( 'This key may not read your sites. Create a key with the read scope in Beamfar and save it here.', 'beamfar-for-mainwp' ),
			'terms_acceptance_required' => __( 'The terms of Beamfar changed, and the owner who made this key has not accepted them yet. Sign in to Beamfar to read them.', 'beamfar-for-mainwp' ),
			'rate_limited'              => __( 'Beamfar asked this panel to slow down. It asks again in a few minutes.', 'beamfar-for-mainwp' ),
			'quota_exceeded'            => __( 'Your Beamfar organisation has used the API requests of its plan for this month. The states come back when the count starts again, or when the plan changes.', 'beamfar-for-mainwp' ),
			'server_error'              => __( 'Beamfar had a problem answering. This panel asks again in a few minutes.', 'beamfar-for-mainwp' ),
		);
	}
}
