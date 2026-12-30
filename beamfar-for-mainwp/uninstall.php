<?php
/**
 * Runs when the plugin is deleted on the Plugins screen: removes everything it stored.
 *
 * That is the sealed API key with the name of its organisation, the last answer of Beamfar, the likely causes, and the one-time notices.
 * A key set in the environment or in wp-config.php is not the plugin's to remove: delete it there. The key stays valid in Beamfar until
 * somebody revokes it.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the options of the current site.
 *
 * @return void
 */
function beamfar_mainwp_uninstall_site() {
	delete_option( 'beamfar_mainwp_connection' );
	delete_option( 'beamfar_mainwp_status' );
	delete_option( 'beamfar_mainwp_causes' );
}

if ( is_multisite() ) {
	$beamfar_mainwp_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $beamfar_mainwp_sites as $beamfar_mainwp_site ) {
		switch_to_blog( $beamfar_mainwp_site );
		beamfar_mainwp_uninstall_site();
		restore_current_blog();
	}
} else {
	beamfar_mainwp_uninstall_site();
}

delete_metadata( 'user', 0, 'beamfar_mainwp_notice', '', true );
