<?php
/**
 * Checks and small helpers that read and change no WordPress state.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything that comes from the key form, from MainWP's site list or from the Beamfar API passes through one of these before it is
 * stored, sent or shown.
 */
final class Beamfar_MainWP_Util {

	/**
	 * A public host name: at least two labels, the last one starts with a letter, so an IP address or "localhost" never matches.
	 *
	 * All patterns here end with \z, never $: in PHP, $ also matches before a line break at the end.
	 */
	const HOST_PATTERN = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]\z/';

	/**
	 * Ids look like `site_` and 20 hexadecimal digits.
	 */
	const ID_PATTERN = '/^[a-z]{2,4}_[0-9a-f]{20,40}\z/';

	/**
	 * Endings of names that exist only on a local network or on one computer (RFC 6761, 6762, 8375 and common private names). Beamfar
	 * checks from the internet, so it cannot reach such a site.
	 */
	const PRIVATE_SUFFIXES = array( '.localhost', '.local', '.test', '.invalid', '.internal', '.intranet', '.lan', '.home', '.corp', '.home.arpa' );

	/**
	 * Most host names one link carries to Beamfar (its import screen takes no more in one go).
	 */
	const MAX_HOSTS = 500;

	/**
	 * The public host name in an address.
	 *
	 * @param mixed $address An address such as `https://www.example.com/shop/`, or a host name.
	 * @return string The name in lower case, or an empty string: no name, an IP address, a name of a local network, or a name in another
	 *                alphabet on a PHP without its intl extension.
	 */
	public static function host( $address ) {
		$address = is_string( $address ) ? trim( $address ) : '';
		if ( '' === $address || preg_match( '/[\x00-\x20\x7F]/', $address ) ) {
			return '';
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $address ) ) {
			$address = 'https://' . $address;
		}
		$parts = wp_parse_url( $address );
		$host  = is_array( $parts ) ? strtolower( rtrim( (string) ( $parts['host'] ?? '' ), '.' ) ) : '';
		if ( preg_match( '/[^\x00-\x7F]/', $host ) ) {
			$host = function_exists( 'idn_to_ascii' ) ? (string) idn_to_ascii( $host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 ) : '';
		}
		if ( strlen( $host ) > 253 || ! preg_match( self::HOST_PATTERN, $host ) ) {
			return '';
		}
		foreach ( self::PRIVATE_SUFFIXES as $suffix ) {
			if ( substr( $host, -strlen( $suffix ) ) === $suffix ) {
				return '';
			}
		}
		return $host;
	}

	/**
	 * A host name without a leading `www.`: the two are one site.
	 *
	 * @param string $host From host().
	 * @return string
	 */
	public static function bare( $host ) {
		return ( 0 === strpos( $host, 'www.' ) ) ? substr( $host, 4 ) : $host;
	}

	/**
	 * Check an API key. The rule is wider than today's format on purpose, and leaves out whatever could break a header.
	 *
	 * @param mixed $input Text of the form, the environment or wp-config.php.
	 * @return string The key, or an empty string when the text is not shaped like one.
	 */
	public static function check_api_key( $input ) {
		$key = is_string( $input ) ? trim( $input ) : '';
		return preg_match( '/^bfk_[A-Za-z0-9_-]{16,124}\z/', $key ) ? $key : '';
	}

	/**
	 * Check an id such as `site_0123456789abcdef0123`.
	 *
	 * @param mixed $id Value to check.
	 * @return string The id, or an empty string.
	 */
	public static function check_id( $id ) {
		return ( is_string( $id ) && preg_match( self::ID_PATTERN, $id ) ) ? $id : '';
	}

	/**
	 * Text from outside, ready to be stored: no tags, no control characters, one line, cut to a length. It is escaped where it is printed.
	 *
	 * @param mixed $value Only texts and numbers are used.
	 * @param int   $max   Most characters.
	 * @return string
	 */
	public static function clean_text( $value, $max = 200 ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = wp_strip_all_tags( wp_check_invalid_utf8( (string) $value, true ) );
		$text = preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $text );
		$text = trim( (string) preg_replace( '/\s+/', ' ', (string) $text ) );
		if ( mb_strlen( $text ) > $max ) {
			$text = rtrim( mb_substr( $text, 0, max( 0, $max - 1 ) ) ) . '…';
		}
		return $text;
	}

	/**
	 * A time from an ISO 8601 text.
	 *
	 * @param mixed $value Text such as `2026-10-28T11:30:00+00:00`.
	 * @return int|null Unix time, or null when it is no date.
	 */
	public static function parse_time( $value ) {
		if ( ! is_string( $value ) || '' === $value || strlen( $value ) > 40 ) {
			return null;
		}
		$time = strtotime( $value );
		return ( false === $time || $time <= 0 ) ? null : $time;
	}

	/**
	 * The page of a site in the Beamfar app.
	 *
	 * @param string $org_id  Organisation id.
	 * @param string $site_id Site id.
	 * @return string An address to pass through esc_url() where it is printed; the app's first page when an id is none.
	 */
	public static function site_link( $org_id, $site_id ) {
		$link = Beamfar_MainWP_Api::HOST . '/app';
		if ( '' !== self::check_id( $org_id ) && '' !== self::check_id( $site_id ) ) {
			$link .= '#/o/' . $org_id . '/sites/' . $site_id;
		}
		return $link;
	}

	/**
	 * The import screen of the Beamfar app, with a list of host names.
	 *
	 * Everything stands after the `#`: a browser sends that part to no server, so the names reach the page in the person's browser and
	 * nothing else. `utm_source` and `utm_medium` name this add-on as the source of the link. `sites` stands last: assets/sites.js
	 * writes the ticked names behind it.
	 *
	 * @param string[] $hosts Host names or addresses; whatever is no public host name is left out.
	 * @return string An address to pass through esc_url() where it is printed.
	 */
	public static function import_link( array $hosts ) {
		$names = array_values( array_unique( array_filter( array_map( array( __CLASS__, 'host' ), $hosts ) ) ) );
		return Beamfar_MainWP_Api::HOST . '/app#/import?from=mainwp&utm_source=mainwp&utm_medium=plugin&sites=' . implode( ',', array_slice( $names, 0, self::MAX_HOSTS ) );
	}
}
