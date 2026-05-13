<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Public {

    public function __construct() {
        add_action( 'wp_enqueue_scripts',              array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_acuario_check_availability', array( $this, 'ajax_check_availability' ) );
        add_action( 'wp_ajax_nopriv_acuario_check_availability', array( $this, 'ajax_check_availability' ) );
        add_action( 'wp_ajax_acuario_month_availability', array( $this, 'ajax_month_availability' ) );
        add_action( 'wp_ajax_nopriv_acuario_month_availability', array( $this, 'ajax_month_availability' ) );
        add_action( 'wp_ajax_acuario_submit_booking',  array( $this, 'ajax_submit_booking' ) );
        add_action( 'wp_ajax_nopriv_acuario_submit_booking', array( $this, 'ajax_submit_booking' ) );
    }

    public function enqueue_assets() {
        global $post;
        if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'acuario_booking' ) ) return;

        wp_enqueue_style(
            'acuario-public',
            ACUARIO_BOOKING_URL . 'public/css/public.css',
            array(),
            ACUARIO_BOOKING_VERSION
        );
        wp_enqueue_script(
            'acuario-public',
            ACUARIO_BOOKING_URL . 'public/js/public.js',
            array( 'jquery' ),
            ACUARIO_BOOKING_VERSION,
            true
        );
        wp_localize_script( 'acuario-public', 'AcuarioBooking', array(
            'ajaxurl'   => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'acuario_public' ),
            'max_block' => Acuario_Availability::MAX_PER_BLOCK,
        ) );
    }

    /**
     * Renderiza el formulario de reserva (shortcode).
     */
    public static function render_form() {
        ob_start();
        include ACUARIO_BOOKING_PATH . 'templates/booking-form.php';
        return ob_get_clean();
    }

    /**
     * AJAX: retorna estado de disponibilidad de cada día del mes para colorear el calendario.
     * Devuelve un objeto { 'Y-m-d': 'available'|'limited'|'full'|'closed' }
     *
     * Usa una única query SQL para obtener toda la ocupación del mes y calcula
     * la disponibilidad en PHP, evitando el problema de N+1 queries del enfoque anterior.
     */
    public function ajax_month_availability() {
        check_ajax_referer( 'acuario_public', 'nonce' );

        $year       = absint( $_POST['year']       ?? date('Y') );
        $month      = absint( $_POST['month']      ?? date('n') );
        $num_people = absint( $_POST['num_people'] ?? 1 );

        if ( $month < 1 || $month > 12 ) wp_send_json_error( 'Mes inválido.' );

        $days_in_month = (int) date( 't', mktime( 0, 0, 0, $month, 1, $year ) );
        $today         = current_time( 'Y-m-d' );
        $result        = array();
        $all_blocks    = Acuario_Availability::get_all_blocks();
        $max_per_block = Acuario_Availability::MAX_PER_BLOCK;
        $block_count   = count( $all_blocks );
        $total_cap     = $block_count * $max_per_block;

        // Una sola query trae toda la ocupación del mes
        $first_day = sprintf( '%04d-%02d-01', $year, $month );
        $last_day  = sprintf( '%04d-%02d-%02d', $year, $month, $days_in_month );

        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.booking_date, b.block_start, COALESCE(SUM(b.capacity_used), 0) AS used
             FROM {$wpdb->prefix}acuario_blocks b
             INNER JOIN {$wpdb->prefix}acuario_bookings bk ON bk.id = b.booking_id
             WHERE b.booking_date BETWEEN %s AND %s
               AND bk.status != 'cancelada'
             GROUP BY b.booking_date, b.block_start",
            $first_day, $last_day
        ), ARRAY_A );

        // Mapa de ocupación: $occ[fecha][block_start] = personas usadas
        $occ = array();
        foreach ( $rows as $row ) {
            $occ[ $row['booking_date'] ][ $row['block_start'] ] = (int) $row['used'];
        }

        for ( $d = 1; $d <= $days_in_month; $d++ ) {
            $date_str = sprintf( '%04d-%02d-%02d', $year, $month, $d );

            // Pasado o fin de semana → cerrado
            if ( $date_str <= $today || ! Acuario_Availability::is_open_day( $date_str ) ) {
                $result[ $date_str ] = 'closed';
                continue;
            }

            $has_valid   = false;
            $total_avail = 0;

            foreach ( $all_blocks as $idx => $start ) {
                $used         = $occ[ $date_str ][ $start . ':00' ] ?? 0;
                $avail        = max( 0, $max_per_block - $used );
                $total_avail += $avail;

                if ( ! $has_valid ) {
                    // Simular distribución flexible desde este bloque de inicio
                    $rem   = $num_people;
                    $valid = true;
                    for ( $j = $idx; $j < $block_count && $rem > 0; $j++ ) {
                        $bused  = $occ[ $date_str ][ $all_blocks[ $j ] . ':00' ] ?? 0;
                        $bavail = max( 0, $max_per_block - $bused );
                        if ( $bavail === 0 ) { $valid = false; break; }
                        $rem -= min( $rem, $bavail, $max_per_block );
                    }
                    if ( $valid && $rem === 0 ) $has_valid = true;
                }
            }

            if ( ! $has_valid ) {
                $result[ $date_str ] = 'full';
            } elseif ( $total_avail < $total_cap * 0.4 ) {
                $result[ $date_str ] = 'limited';
            } else {
                $result[ $date_str ] = 'available';
            }
        }

        wp_send_json_success( $result );
    }

    /**
     * AJAX: retorna disponibilidad de bloques para una fecha.
     */
    public function ajax_check_availability() {
        check_ajax_referer( 'acuario_public', 'nonce' );

        $date       = sanitize_text_field( $_POST['date']       ?? '' );
        $num_people = absint( $_POST['num_people'] ?? 0 );

        if ( ! $date || ! $num_people ) {
            wp_send_json_error( 'Datos incompletos.' );
        }
        if ( ! Acuario_Availability::is_open_day( $date ) ) {
            wp_send_json_error( 'El acuario no opera ese día (solo lunes a viernes).' );
        }
        if ( $date <= current_time( 'Y-m-d' ) ) {
            wp_send_json_error( 'La fecha debe ser al menos mañana.' );
        }

        $blocks        = Acuario_Availability::get_day_availability( $date );
        $blocks_needed = (int) ceil( $num_people / Acuario_Availability::MAX_PER_BLOCK );

        // Para cada bloque indicar si es inicio válido y cuántos bloques reales usa
        // (puede ser más que el mínimo si bloques previos están parcialmente ocupados)
        foreach ( $blocks as &$block ) {
            $check = Acuario_Availability::check_group_availability( $date, $block['start'], $num_people );
            $block['valid_start']   = $check['ok'];
            $block['actual_blocks'] = $check['ok'] ? count( $check['blocks'] ) : 0;
        }

        wp_send_json_success( array(
            'blocks'        => $blocks,
            'blocks_needed' => $blocks_needed,
        ) );
    }

    /**
     * AJAX: procesa el envío del formulario.
     */
    public function ajax_submit_booking() {
        check_ajax_referer( 'acuario_public', 'nonce' );

        $result = Acuario_Booking::create( array(
            'type'          => $_POST['type']          ?? '',
            'contact_name'  => $_POST['contact_name']  ?? '',
            'contact_email' => $_POST['contact_email'] ?? '',
            'contact_phone' => $_POST['contact_phone'] ?? '',
            'institution'   => $_POST['institution']   ?? '',
            'num_people'    => $_POST['num_people']    ?? 0,
            'booking_date'  => $_POST['booking_date']  ?? '',
            'first_block'   => $_POST['first_block']   ?? '',
            'notes'         => $_POST['notes']         ?? '',
        ) );

        if ( $result['success'] ) {
            wp_send_json_success( array(
                'ref'    => $result['ref'],
                'blocks' => $result['blocks'],
            ) );
        } else {
            wp_send_json_error( array(
                'message'      => $result['error'],
                'suggest_date' => $result['suggest_date'] ?? false,
                'suggestions'  => $result['suggestions']  ?? array(),
            ) );
        }
    }
}
