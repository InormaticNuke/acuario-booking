<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Availability {

    const MAX_PER_BLOCK    = 100;
    const BLOCK_DURATION   = 60; // minutos
    const OPEN_HOUR        = 9;
    const CLOSE_HOUR       = 17; // último bloque empieza a las 16:00 (16-17h)
    const OPEN_DAYS        = array( 1, 2, 3, 4, 5 ); // Lun-Vie (0=Dom, 6=Sab)

    /**
     * Devuelve todos los bloques posibles del día como array de strings 'HH:MM'.
     */
    public static function get_all_blocks() {
        $blocks = array();
        for ( $h = self::OPEN_HOUR; $h < self::CLOSE_HOUR; $h++ ) {
            $blocks[] = sprintf( '%02d:00', $h );
        }
        return $blocks; // ['09:00','10:00',...,'16:00']
    }

    /**
     * Verifica si una fecha es día hábil para el acuario.
     */
    public static function is_open_day( $date_str ) {
        $dow = (int) date( 'N', strtotime( $date_str ) ); // 1=Lun ... 7=Dom
        return in_array( $dow, self::OPEN_DAYS );
    }

    /**
     * Retorna cuántas personas ya están reservadas en un bloque específico.
     *
     * @param bool $lock  Si true, añade FOR UPDATE para usarse dentro de una transacción
     *                    y evitar race conditions en reservas simultáneas.
     */
    public static function get_block_occupancy( $date_str, $block_start, $lock = false ) {
        global $wpdb;
        $blocks_table   = $wpdb->prefix . 'acuario_blocks';
        $bookings_table = $wpdb->prefix . 'acuario_bookings';
        $for_update     = $lock ? 'FOR UPDATE' : '';

        $result = $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(b.capacity_used), 0)
             FROM {$blocks_table} b
             INNER JOIN {$bookings_table} bk ON bk.id = b.booking_id
             WHERE b.booking_date = %s
               AND b.block_start  = %s
               AND bk.status     != 'cancelada'
             {$for_update}",
            $date_str,
            $block_start . ':00'
        ) );

        return (int) $result;
    }

    /**
     * Retorna disponibilidad restante de un bloque.
     *
     * @param bool $lock  Si true, pasa el bloqueo FOR UPDATE a get_block_occupancy.
     */
    public static function get_block_availability( $date_str, $block_start, $lock = false ) {
        $used = self::get_block_occupancy( $date_str, $block_start, $lock );
        return max( 0, self::MAX_PER_BLOCK - $used );
    }

    /**
     * Retorna un array con disponibilidad de todos los bloques del día.
     * [['start'=>'09:00','end'=>'10:00','available'=>85], ...]
     */
    public static function get_day_availability( $date_str ) {
        $all_blocks = self::get_all_blocks();
        $result     = array();

        foreach ( $all_blocks as $start ) {
            $start_ts   = strtotime( $date_str . ' ' . $start );
            $end        = date( 'H:i', $start_ts + self::BLOCK_DURATION * 60 );
            $available  = self::get_block_availability( $date_str, $start );

            $result[] = array(
                'start'     => $start,
                'end'       => $end,
                'available' => $available,
                'full'      => $available === 0,
            );
        }

        return $result;
    }

    /**
     * Verifica disponibilidad consecutiva con distribución flexible:
     * llena cada bloque hasta su capacidad disponible y desborda el remanente
     * al siguiente, en lugar de exigir exactamente MAX_PER_BLOCK en el primero.
     *
     * Ejemplo: 150 personas, bloque 09:00 con 80 libres → asigna 80 en 09:00
     * y 70 en 10:00, en vez de rechazar por no tener 100 en el primer bloque.
     *
     * @param string $date_str    Fecha en formato Y-m-d
     * @param string $first_block Hora de inicio ('09:00')
     * @param int    $num_people  Número de personas
     * @param bool   $lock        Si true usa SELECT FOR UPDATE (llamar dentro de transacción)
     *
     * @return array [
     *   'ok'            => bool,
     *   'blocks_needed' => int,   mínimo teórico = ceil(personas/100)
     *   'blocks'        => [['start','end','capacity_used'], ...],
     *   'error'         => string|null,
     *   'suggest_date'  => bool
     * ]
     */
    public static function check_group_availability( $date_str, $first_block, $num_people, $lock = false ) {
        $all_blocks    = self::get_all_blocks();
        $blocks_needed = (int) ceil( $num_people / self::MAX_PER_BLOCK ); // mínimo teórico
        $first_index   = array_search( $first_block, $all_blocks );

        if ( $first_index === false ) {
            return array(
                'ok'            => false,
                'blocks_needed' => $blocks_needed,
                'blocks'        => array(),
                'error'         => 'El bloque horario seleccionado no existe.',
                'suggest_date'  => false,
            );
        }

        $selected_blocks  = array();
        $remaining        = $num_people;
        $offset           = 0;
        $available_slots  = count( $all_blocks ) - $first_index;

        while ( $remaining > 0 ) {

            // Sin más bloques antes del cierre
            if ( $offset >= $available_slots ) {
                return array(
                    'ok'            => false,
                    'blocks_needed' => $blocks_needed,
                    'blocks'        => array(),
                    'error'         => sprintf(
                        'Tu grupo de %d personas necesita al menos %d bloques consecutivos, pero no hay suficiente tiempo antes del cierre comenzando a las %s. Te recomendamos reservar para un día diferente o comenzar más temprano.',
                        $num_people,
                        $blocks_needed,
                        $first_block
                    ),
                    'suggest_date'  => true,
                );
            }

            $start     = $all_blocks[ $first_index + $offset ];
            $start_ts  = strtotime( $date_str . ' ' . $start );
            $end       = date( 'H:i', $start_ts + self::BLOCK_DURATION * 60 );
            $available = self::get_block_availability( $date_str, $start, $lock );

            // Bloque completo → secuencia rota
            if ( $available === 0 ) {
                return array(
                    'ok'            => false,
                    'blocks_needed' => $blocks_needed,
                    'blocks'        => array(),
                    'error'         => sprintf(
                        'El bloque %s–%s está completo. No es posible acomodar tu grupo de %d personas de forma consecutiva desde las %s. Te recomendamos elegir otra fecha u hora de inicio.',
                        $start,
                        $end,
                        $num_people,
                        $first_block
                    ),
                    'suggest_date'  => true,
                );
            }

            $take = min( $remaining, $available, self::MAX_PER_BLOCK );

            $selected_blocks[] = array(
                'start'         => $start,
                'end'           => $end,
                'capacity_used' => $take,
            );

            $remaining -= $take;
            $offset++;
        }

        return array(
            'ok'            => true,
            'blocks_needed' => $blocks_needed,
            'blocks'        => $selected_blocks,
            'error'         => null,
            'suggest_date'  => false,
        );
    }

    /**
     * Sugiere las próximas 3 fechas disponibles con cupo para N personas.
     */
    public static function suggest_next_dates( $from_date, $num_people, $limit = 3 ) {
        $suggestions = array();
        $current     = strtotime( $from_date . ' +1 day' );
        $max_iter    = 60; // máximo 60 días hacia adelante
        $iter        = 0;

        while ( count( $suggestions ) < $limit && $iter < $max_iter ) {
            $date_str = date( 'Y-m-d', $current );
            $iter++;

            if ( self::is_open_day( $date_str ) ) {
                $all_blocks    = self::get_all_blocks();
                $blocks_needed = (int) ceil( $num_people / self::MAX_PER_BLOCK );

                foreach ( $all_blocks as $idx => $start ) {
                    if ( $idx + $blocks_needed > count( $all_blocks ) ) break;

                    $check = self::check_group_availability( $date_str, $start, $num_people );
                    if ( $check['ok'] ) {
                        $suggestions[] = array(
                            'date'  => $date_str,
                            'start' => $start,
                        );
                        break;
                    }
                }
            }

            $current = strtotime( $date_str . ' +1 day' );
        }

        return $suggestions;
    }
}
