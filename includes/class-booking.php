<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Booking {

    /**
     * Genera un código de referencia único.
     */
    public static function generate_ref() {
        return 'ACU-' . strtoupper( wp_generate_password( 8, false ) );
    }

    /**
     * Crea una reserva completa con sus bloques.
     *
     * @param array $data {
     *   type, contact_name, contact_email, contact_phone,
     *   institution, num_people, booking_date, first_block, notes
     * }
     * @return array ['success'=>bool, 'booking_id'=>int|null, 'ref'=>string|null, 'error'=>string|null]
     */
    public static function create( $data ) {
        global $wpdb;

        // Sanitizar
        $type          = sanitize_text_field( $data['type'] );
        $contact_name  = sanitize_text_field( $data['contact_name'] );
        $contact_email = sanitize_email( $data['contact_email'] );
        $contact_phone = sanitize_text_field( $data['contact_phone'] );
        $institution   = sanitize_text_field( $data['institution'] ?? '' );
        $num_people    = absint( $data['num_people'] );
        $booking_date  = sanitize_text_field( $data['booking_date'] );
        $first_block   = sanitize_text_field( $data['first_block'] );
        $notes         = sanitize_textarea_field( $data['notes'] ?? '' );

        // Validaciones básicas
        if ( ! in_array( $type, array( 'individual', 'familiar', 'grupal' ) ) ) {
            return array( 'success' => false, 'error' => 'Tipo de reserva inválido.' );
        }
        if ( empty( $contact_name ) || empty( $contact_email ) || empty( $contact_phone ) ) {
            return array( 'success' => false, 'error' => 'Todos los campos de contacto son obligatorios.' );
        }
        if ( ! is_email( $contact_email ) ) {
            return array( 'success' => false, 'error' => 'El email no es válido.' );
        }
        if ( $num_people < 1 ) {
            return array( 'success' => false, 'error' => 'El número de personas debe ser al menos 1.' );
        }
        if ( ! Acuario_Availability::is_open_day( $booking_date ) ) {
            return array( 'success' => false, 'error' => 'El acuario solo atiende de lunes a viernes.' );
        }
        if ( $booking_date <= current_time( 'Y-m-d' ) ) {
            return array( 'success' => false, 'error' => 'La fecha debe ser al menos mañana.' );
        }

        // La transacción abre ANTES del check de disponibilidad para evitar race conditions.
        // get_block_occupancy usa SELECT FOR UPDATE dentro de la transacción, bloqueando
        // las filas relevantes hasta el COMMIT y previniendo overbooking por reservas simultáneas.
        $wpdb->query( 'START TRANSACTION' );

        try {
            $availability = Acuario_Availability::check_group_availability( $booking_date, $first_block, $num_people, true );
            if ( ! $availability['ok'] ) {
                $wpdb->query( 'ROLLBACK' );
                $suggestions = Acuario_Availability::suggest_next_dates( $booking_date, $num_people );
                return array(
                    'success'      => false,
                    'error'        => $availability['error'],
                    'suggest_date' => $availability['suggest_date'],
                    'suggestions'  => $suggestions,
                );
            }

            $ref = self::generate_ref();

            // Insertar reserva principal
            $inserted = $wpdb->insert(
                $wpdb->prefix . 'acuario_bookings',
                array(
                    'booking_ref'   => $ref,
                    'type'          => $type,
                    'contact_name'  => $contact_name,
                    'contact_email' => $contact_email,
                    'contact_phone' => $contact_phone,
                    'institution'   => $institution ?: null,
                    'num_people'    => $num_people,
                    'booking_date'  => $booking_date,
                    'status'        => 'confirmada',
                    'notes'         => $notes ?: null,
                ),
                array( '%s','%s','%s','%s','%s','%s','%d','%s','%s','%s' )
            );

            if ( ! $inserted ) {
                throw new Exception( 'No se pudo crear la reserva.' );
            }

            $booking_id = $wpdb->insert_id;

            // Insertar bloques
            foreach ( $availability['blocks'] as $block ) {
                $ok = $wpdb->insert(
                    $wpdb->prefix . 'acuario_blocks',
                    array(
                        'booking_id'    => $booking_id,
                        'booking_date'  => $booking_date,
                        'block_start'   => $block['start'] . ':00',
                        'block_end'     => $block['end'] . ':00',
                        'capacity_used' => $block['capacity_used'],
                    ),
                    array( '%d','%s','%s','%s','%d' )
                );

                if ( ! $ok ) {
                    throw new Exception( 'No se pudo registrar el bloque horario.' );
                }
            }

            $wpdb->query( 'COMMIT' );

            // Enviar emails
            Acuario_Mailer::send_confirmation( $booking_id );

            return array(
                'success'    => true,
                'booking_id' => $booking_id,
                'ref'        => $ref,
                'blocks'     => $availability['blocks'],
            );

        } catch ( Exception $e ) {
            $wpdb->query( 'ROLLBACK' );
            return array( 'success' => false, 'error' => $e->getMessage() );
        }
    }

    /**
     * Obtiene una reserva por ID con sus bloques.
     */
    public static function get( $booking_id ) {
        global $wpdb;

        $booking = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}acuario_bookings WHERE id = %d",
            $booking_id
        ), ARRAY_A );

        if ( ! $booking ) return null;

        $booking['blocks'] = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}acuario_blocks WHERE booking_id = %d ORDER BY block_start ASC",
            $booking_id
        ), ARRAY_A );

        return $booking;
    }

    /**
     * Obtiene todas las reservas con filtros opcionales.
     */
    public static function get_all( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'       => '',
            'date_from'    => '',
            'date_to'      => '',
            'search'       => '',
            'per_page'     => 20,
            'page'         => 1,
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( $args['status'] ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( $args['date_from'] ) {
            $where[]  = 'booking_date >= %s';
            $params[] = $args['date_from'];
        }
        if ( $args['date_to'] ) {
            $where[]  = 'booking_date <= %s';
            $params[] = $args['date_to'];
        }
        if ( $args['search'] ) {
            $where[]  = '(contact_name LIKE %s OR contact_email LIKE %s OR booking_ref LIKE %s OR institution LIKE %s)';
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $params   = array_merge( $params, array( $like, $like, $like, $like ) );
        }

        $where_sql = implode( ' AND ', $where );
        $offset    = ( $args['page'] - 1 ) * $args['per_page'];

        $query = "SELECT * FROM {$wpdb->prefix}acuario_bookings WHERE {$where_sql} ORDER BY booking_date DESC, id DESC LIMIT %d OFFSET %d";
        $params[] = $args['per_page'];
        $params[] = $offset;

        return $wpdb->get_results( $wpdb->prepare( $query, $params ), ARRAY_A );
    }

    /**
     * Cancela una reserva.
     */
    public static function cancel( $booking_id ) {
        global $wpdb;
        return $wpdb->update(
            $wpdb->prefix . 'acuario_bookings',
            array( 'status' => 'cancelada' ),
            array( 'id'     => $booking_id ),
            array( '%s' ),
            array( '%d' )
        );
    }
}
