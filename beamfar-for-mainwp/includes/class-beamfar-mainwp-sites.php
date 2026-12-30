<?php
/**
 * The child sites of this MainWP, sorted by what Beamfar knows of them.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads the list through MainWP's documented filter `mainwp_getsites`, which gives only the sites the person may see. Nothing is asked of
 * a child site, and the list goes nowhere from here: it reaches Beamfar only in the link a person presses.
 */
final class Beamfar_MainWP_Sites {

	/**
	 * The child sites.
	 *
	 * @return array<int,array{name:string,host:string}>|null `host` is empty for an address without a public name.
	 *                                                        Null when MainWP gives no list (it is not active, or refused).
	 */
	public static function all() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a filter of MainWP.
		$rows = apply_filters( 'mainwp_getsites', BEAMFAR_MAINWP_FILE, Beamfar_MainWP_Plugin::key(), null );
		if ( ! is_array( $rows ) ) {
			return null;
		}
		$sites = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['url'] ) ) {
				continue;
			}
			$host    = Beamfar_MainWP_Util::host( $row['url'] );
			$name    = Beamfar_MainWP_Util::clean_text( $row['name'] ?? '', 120 );
			$sites[] = array(
				'name' => ( '' !== $name ) ? $name : $host,
				'host' => $host,
			);
		}
		return $sites;
	}

	/**
	 * Sort the child sites by what Beamfar knows of them.
	 *
	 * - `watched`: how many are in Beamfar with a check that runs.
	 * - `resting`: how many are in Beamfar, but no check of them runs (paused, or none).
	 * - `nameless`: how many have an address without a public name (a local one, an IP address).
	 * - `missing`: the sites to offer to Beamfar, each host name once. Without an answer of Beamfar these are all of them: its import
	 *   screen leaves out the ones it already has.
	 * - `incidents`: what is open on the child sites; a site that is down is in it even when its incident could not be read.
	 *
	 * @param array<int,array{name:string,host:string}> $sites From all().
	 * @return array{total:int,watched:int,resting:int,nameless:int,missing:array,incidents:array}
	 */
	public static function split( array $sites ) {
		$split = array(
			'total'     => count( $sites ),
			'watched'   => 0,
			'resting'   => 0,
			'nameless'  => 0,
			'missing'   => array(),
			'incidents' => array(),
		);
		$names = array();
		foreach ( $sites as $site ) {
			if ( '' === $site['host'] ) {
				++$split['nameless'];
				continue;
			}
			$state = Beamfar_MainWP_Status::of( $site['host'] );
			if ( 'unwatched' === $state['code'] || ( 'unknown' === $state['code'] && '' === $state['id'] ) ) {
				$split['missing'] += array( Beamfar_MainWP_Util::bare( $site['host'] ) => $site );
			} elseif ( in_array( $state['code'], array( 'paused', 'not_monitored' ), true ) ) {
				++$split['resting'];
			} else {
				++$split['watched'];
			}
			if ( '' !== $state['id'] && ! isset( $names[ $state['id'] ] ) ) {
				$names[ $state['id'] ] = $site['name'];
				if ( 'down' === $state['code'] && ! $state['since'] ) {
					$split['incidents'][] = array(
						'id'    => '',
						'site'  => $state['id'],
						'since' => 0,
						'name'  => $site['name'],
					);
				}
			}
		}
		foreach ( Beamfar_MainWP_Status::read()['incidents'] as $incident ) {
			if ( isset( $names[ $incident['site'] ] ) ) {
				$split['incidents'][] = $incident + array( 'name' => $names[ $incident['site'] ] );
			}
		}
		$split['missing'] = array_values( $split['missing'] );
		return $split;
	}
}
