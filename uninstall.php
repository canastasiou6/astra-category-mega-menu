<?php
/**
 * Removes the plugin's settings and cache when it is deleted.
 *
 * @package AstraCategoryMegaMenu
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'acmm_settings' );
delete_transient( 'acmm_tree_v1' );
