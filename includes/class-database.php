<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Database {

    /**
     * Crea las tablas al activar el plugin.
     */
    public static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // Tabla de reservas
        $bookings = $wpdb->prefix . 'acuario_bookings';
        // Tabla de bloques ocupados
        $blocks   = $wpdb->prefix . 'acuario_blocks';

        $sql = "
        CREATE TABLE IF NOT EXISTS {$bookings} (
            id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_ref     VARCHAR(20)     NOT NULL UNIQUE,
            type            ENUM('individual','familiar','grupal') NOT NULL,
            contact_name    VARCHAR(150)    NOT NULL,
            contact_email   VARCHAR(150)    NOT NULL,
            contact_phone   VARCHAR(30)     NOT NULL,
            institution     VARCHAR(200)    DEFAULT NULL,
            num_people      INT UNSIGNED    NOT NULL DEFAULT 1,
            booking_date    DATE            NOT NULL,
            status          ENUM('pendiente','confirmada','cancelada') NOT NULL DEFAULT 'pendiente',
            notes           TEXT            DEFAULT NULL,
            created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_date (booking_date),
            KEY idx_status (status)
        ) {$charset};

        CREATE TABLE IF NOT EXISTS {$blocks} (
            id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id      BIGINT UNSIGNED NOT NULL,
            booking_date    DATE            NOT NULL,
            block_start     TIME            NOT NULL,
            block_end       TIME            NOT NULL,
            capacity_used   INT UNSIGNED    NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_date_block (booking_date, block_start),
            FOREIGN KEY (booking_id) REFERENCES {$bookings}(id) ON DELETE CASCADE
        ) {$charset};
        ";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        update_option( 'acuario_booking_db_version', ACUARIO_BOOKING_VERSION );
    }

    public static function on_deactivation() {
        // No eliminamos tablas al desactivar, solo al desinstalar.
    }
}
