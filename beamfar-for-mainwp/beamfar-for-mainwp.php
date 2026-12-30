<?php
/**
 * Plugin Name:       Beamfar for MainWP
 * Description:       Shows in your MainWP Dashboard what Beamfar sees from outside: which client sites are up or down, since when, and the likely cause. Sends the sites you tick to Beamfar's import screen.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  mainwp
 * Author:            Beamfar
 * Author URI:        https://beamfar.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       beamfar-for-mainwp
 *
 * Beamfar for MainWP is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by the
 * Free Software Foundation; either version 2 of the License, or (at your
 * option) any later version.
 *
 * This plugin is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for
 * more details.
 *
 * @package Beamfar_For_MainWP
 */

defined( 'ABSPATH' ) || exit;

define( 'BEAMFAR_MAINWP_VERSION', '1.0.0' );
define( 'BEAMFAR_MAINWP_FILE', __FILE__ );

// The address of the service is fixed in Beamfar_MainWP_Api::HOST; there is no setting for it.
// The API key may be set in wp-config.php or in the environment instead of the form: BEAMFAR_MAINWP_API_KEY.
require_once __DIR__ . '/includes/class-beamfar-mainwp-util.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-secrets.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-api.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-connection.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-status.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-sites.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-view.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-page.php';
require_once __DIR__ . '/includes/class-beamfar-mainwp-plugin.php';

if ( is_admin() ) {
	Beamfar_MainWP_Plugin::init();
}
