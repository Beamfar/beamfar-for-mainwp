<?php
/**
 * The connection to Beamfar: one read key and the organisation it belongs to.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * A key comes in through accept(), and through nothing else: the form hands it a pasted key today, and a "connect" button could hand it
 * a key tomorrow without another change here.
 *
 * What is stored: the sealed key (none when the key comes from the environment or wp-config.php), a mark that says which key was tested,
 * the id and the name of the organisation, and the name of the key.
 */
final class Beamfar_MainWP_Connection {

	/**
	 * Name of the option.
	 */
	const OPTION = 'beamfar_mainwp_connection';

	/**
	 * The connection as it stands. `state` is one of:
	 *
	 * - `none`: there is no key.
	 * - `ready`: a tested key; the only state in which `key` holds it.
	 * - `unchecked`: the key comes from outside the database and nobody has tested it yet (it could be one that can write).
	 * - `malformed`: the text outside the database is not a key.
	 * - `unreadable`: the saved key cannot be opened, because the secret keys in wp-config.php changed.
	 *
	 * @return array{state:string,source:string,key:string,org_id:string,org_name:string,key_name:string}
	 */
	public static function get() {
		$stored  = get_option( self::OPTION );
		$stored  = is_array( $stored ) ? $stored : array();
		$outside = Beamfar_MainWP_Secrets::external();
		$key     = '';
		if ( '' !== $outside['value'] ) {
			$key   = Beamfar_MainWP_Util::check_api_key( $outside['value'] );
			$state = ( '' === $key ) ? 'malformed' : ( self::was_tested( $key, $stored ) ? 'ready' : 'unchecked' );
		} elseif ( empty( $stored['key'] ) ) {
			$state = 'none';
		} else {
			$key   = Beamfar_MainWP_Util::check_api_key( Beamfar_MainWP_Secrets::open( $stored['key'] ) );
			$state = ( '' !== $key && self::was_tested( $key, $stored ) ) ? 'ready' : 'unreadable';
		}
		return array(
			'state'    => $state,
			'source'   => ( '' !== $outside['source'] ) ? $outside['source'] : ( 'none' === $state ? '' : 'database' ),
			'key'      => ( 'ready' === $state ) ? $key : '',
			'org_id'   => Beamfar_MainWP_Util::check_id( $stored['org_id'] ?? '' ),
			'org_name' => Beamfar_MainWP_Util::clean_text( $stored['org_name'] ?? '', 100 ),
			'key_name' => Beamfar_MainWP_Util::clean_text( $stored['key_name'] ?? '', 80 ),
		);
	}

	/**
	 * Test a key and keep it. A key that can do more than read is refused: every administrator of this WordPress could get to it.
	 *
	 * @param mixed $key The key, or the text somebody pasted.
	 * @return string `connected`, or why not: `malformed`, `outside` (another key is set in the environment or in wp-config.php),
	 *                `scope`, or a key of Beamfar_MainWP_Api::messages(). What was connected before stays when the new key is refused.
	 */
	public static function accept( $key ) {
		$key = Beamfar_MainWP_Util::check_api_key( $key );
		if ( '' === $key ) {
			return 'malformed';
		}
		$outside = Beamfar_MainWP_Secrets::external();
		if ( '' !== $outside['value'] && ! hash_equals( $outside['value'], $key ) ) {
			return 'outside';
		}
		$answer = ( new Beamfar_MainWP_Api( $key ) )->get( '/me' );
		if ( ! $answer['ok'] ) {
			return $answer['code'];
		}
		$about = is_array( $answer['data']['key'] ?? null ) ? $answer['data']['key'] : array();
		$org   = is_array( $answer['data']['organization'] ?? null ) ? $answer['data']['organization'] : array();
		if ( 'read' !== ( $about['scope'] ?? '' ) ) {
			return 'scope';
		}
		$org_id = Beamfar_MainWP_Util::check_id( $org['id'] ?? '' );
		if ( '' === $org_id ) {
			return 'bad_answer';
		}
		update_option(
			self::OPTION,
			array(
				'key'      => ( '' === $outside['value'] ) ? Beamfar_MainWP_Secrets::seal( $key ) : '',
				'mark'     => Beamfar_MainWP_Secrets::mark( $key ),
				'org_id'   => $org_id,
				'org_name' => Beamfar_MainWP_Util::clean_text( $org['name'] ?? '', 100 ),
				'key_name' => Beamfar_MainWP_Util::clean_text( $about['name'] ?? '', 80 ),
			),
			false
		);
		Beamfar_MainWP_Status::clear();
		return 'connected';
	}

	/**
	 * Test the key that comes from the environment or from wp-config.php.
	 *
	 * @return string As accept().
	 */
	public static function check() {
		return self::accept( Beamfar_MainWP_Secrets::external()['value'] );
	}

	/**
	 * Forget the key and everything that was read with it. The key itself stays valid in Beamfar until somebody revokes it there.
	 *
	 * @return void
	 */
	public static function remove() {
		delete_option( self::OPTION );
		Beamfar_MainWP_Status::clear();
	}

	/**
	 * Whether this very key passed the test of accept().
	 *
	 * @param string              $key    A key.
	 * @param array<string,mixed> $stored The stored record.
	 * @return bool
	 */
	private static function was_tested( $key, array $stored ) {
		return is_string( $stored['mark'] ?? null ) && hash_equals( Beamfar_MainWP_Secrets::mark( $key ), $stored['mark'] );
	}
}
