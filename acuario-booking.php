<?php
/**
 * Plugin Name: Acuario Booking
 * Description: Sistema de reservas para el acuario. Soporta visitas individuales, familiares y grupales con bloques horarios automáticos.
 * Version: 0.11
 * Author: InformaticNuke
 * Text Domain: acuario-booking
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'ACUARIO_BOOKING_VERSION', '0.11' );
define( 'ACUARIO_BOOKING_PATH', plugin_dir_path( __FILE__ ) );
define( 'ACUARIO_BOOKING_URL', plugin_dir_url( __FILE__ ) );

require_once ACUARIO_BOOKING_PATH . 'includes/class-database.php';
require_once ACUARIO_BOOKING_PATH . 'includes/class-booking.php';
require_once ACUARIO_BOOKING_PATH . 'includes/class-availability.php';
require_once ACUARIO_BOOKING_PATH . 'includes/class-mailer.php';
require_once ACUARIO_BOOKING_PATH . 'admin/class-admin.php';
require_once ACUARIO_BOOKING_PATH . 'admin/class-settings.php';
require_once ACUARIO_BOOKING_PATH . 'public/class-public.php';

register_activation_hook( __FILE__, array( 'Acuario_Database', 'create_tables' ) );
register_deactivation_hook( __FILE__, array( 'Acuario_Database', 'on_deactivation' ) );

function acuario_booking_init() {
    new Acuario_Admin();
    new Acuario_Settings();
    new Acuario_Public();
}
add_action( 'plugins_loaded', 'acuario_booking_init' );

// Shortcode para el frontend
add_shortcode( 'acuario_booking', array( 'Acuario_Public', 'render_form' ) );
