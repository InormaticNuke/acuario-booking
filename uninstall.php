<?php
// Este archivo se ejecuta solo cuando el admin elimina el plugin desde el panel de WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}acuario_blocks" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}acuario_bookings" );
delete_option( 'acuario_booking_db_version' );
