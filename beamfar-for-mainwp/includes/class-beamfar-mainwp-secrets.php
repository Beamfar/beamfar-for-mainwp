<?php
/**
 * Where the API key comes from, and how it is kept in the database.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * The key is read as WordPress core reads the keys of its own connectors: an environment variable first, then a constant in
 * wp-config.php, then the database. A key from the first two is never written to the database.
 *
 * In the database it is sealed with sodium_crypto_secretbox() (in PHP since 7.2, and in the sodium_compat library that WordPress ships).
 * The seal's key is made from this WordPress's secret keys (wp_salt( 'secure_auth' )), so a leaked database alone does not give the
 * API key away as long as wp-config.php defines them, as it normally does (protected_by_config()). The seal does not protect against
 * someone who can run code here or read wp-config.php. When the secret keys change, the API key cannot be opened any more and is
 * entered again.
 */
final class Beamfar_MainWP_Secrets {

	/**
	 * Marks a sealed value and its format.
	 */
	const PREFIX = 'bfenc1:';

	/**
	 * The environment variable and the constant in wp-config.php that may hold the API key.
	 *
	 * It is not `BEAMFAR_API_KEY`, the name our other plugin reads: that one is about the one site it is installed on.
	 */
	const API_KEY = 'BEAMFAR_MAINWP_API_KEY';

	/**
	 * The key set outside the database.
	 *
	 * Never on a multisite network: wp-config.php and the environment belong to every site of a network, and the key reads a whole
	 * Beamfar organisation.
	 *
	 * @return array{value:string,source:string} The text and `environment` or `constant`; both empty when it is not set.
	 */
	public static function external() {
		$found = array(
			'value'  => '',
			'source' => '',
		);
		if ( is_multisite() ) {
			return $found;
		}
		$texts = array(
			'environment' => getenv( self::API_KEY ),
			'constant'    => defined( self::API_KEY ) ? constant( self::API_KEY ) : '',
		);
		foreach ( $texts as $source => $text ) {
			if ( is_string( $text ) && '' !== trim( $text ) ) {
				return array(
					'value'  => trim( $text ),
					'source' => $source,
				);
			}
		}
		return $found;
	}

	/**
	 * Seal a secret for the database.
	 *
	 * @param string $plain The secret.
	 * @return string `bfenc1:` and the nonce and the box in hexadecimal digits; empty for an empty secret.
	 */
	public static function seal( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return self::PREFIX . bin2hex( $nonce . sodium_crypto_secretbox( $plain, $nonce, self::key() ) );
	}

	/**
	 * Open a sealed secret.
	 *
	 * @param mixed $stored A value from seal().
	 * @return string|null The secret, an empty string when nothing is stored, or null when it cannot be opened.
	 */
	public static function open( $stored ) {
		if ( '' === $stored || null === $stored ) {
			return '';
		}
		if ( ! is_string( $stored ) || ! preg_match( '/^' . self::PREFIX . '((?:[0-9a-f]{2})+)\z/', $stored, $match ) ) {
			return null;
		}
		$raw = (string) hex2bin( $match[1] );
		if ( strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
			return null;
		}
		$plain = sodium_crypto_secretbox_open(
			substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
			substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
			self::key()
		);
		return is_string( $plain ) ? $plain : null;
	}

	/**
	 * A short mark that tells one key from another without giving it away: what was tested, and what was read, belongs to one key.
	 *
	 * @param string $key An API key.
	 * @return string 32 hexadecimal digits, made with this WordPress's secret keys.
	 */
	public static function mark( $key ) {
		return substr( hash_hmac( 'sha256', 'beamfar-for-mainwp/mark/v1|' . $key, wp_salt( 'secure_auth' ) ), 0, 32 );
	}

	/**
	 * Whether the seal's key really comes from wp-config.php. WordPress ignores a constant that still holds the sample phrase and keeps
	 * generated keys in the database instead, next to the sealed value; so its answer is compared with the two constants.
	 *
	 * @return bool
	 */
	public static function protected_by_config() {
		$key  = defined( 'SECURE_AUTH_KEY' ) ? constant( 'SECURE_AUTH_KEY' ) : '';
		$salt = defined( 'SECURE_AUTH_SALT' ) ? constant( 'SECURE_AUTH_SALT' ) : '';
		if ( ! is_string( $key ) || ! is_string( $salt ) || '' === $key || '' === $salt ) {
			return false;
		}
		return hash_equals( $key . $salt, (string) wp_salt( 'secure_auth' ) );
	}

	/**
	 * The 32 bytes the seal is made with.
	 *
	 * @return string
	 */
	private static function key() {
		return hash_hmac( 'sha256', 'beamfar-for-mainwp/secretbox/v1', wp_salt( 'secure_auth' ), true );
	}
}
