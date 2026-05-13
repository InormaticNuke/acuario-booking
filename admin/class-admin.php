<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Admin {

    public function __construct() {
        add_action( 'admin_menu',            array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_dashboard_setup',    array( $this, 'register_dashboard_widget' ) );
        add_action( 'wp_ajax_acuario_cancel_booking',  array( $this, 'ajax_cancel' ) );
        add_action( 'wp_ajax_acuario_day_detail',      array( $this, 'ajax_day_detail' ) );
    }

    public function register_menu() {
        add_menu_page(
            'Acuario Booking',
            'Acuario Booking',
            'manage_options',
            'acuario-booking',
            array( $this, 'render_page' ),
            'dashicons-calendar-alt',
            30
        );
        add_submenu_page(
            'acuario-booking',
            'Reservas',
            'Reservas',
            'manage_options',
            'acuario-booking',
            array( $this, 'render_page' )
        );
        add_submenu_page(
            'acuario-booking',
            'Calendario',
            'Calendario',
            'manage_options',
            'acuario-calendar',
            array( $this, 'render_calendar_page' )
        );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'acuario' ) === false ) return;
        wp_enqueue_style(
            'acuario-admin',
            ACUARIO_BOOKING_URL . 'admin/admin.css',
            array(),
            ACUARIO_BOOKING_VERSION
        );
        wp_enqueue_script(
            'acuario-admin',
            ACUARIO_BOOKING_URL . 'admin/admin.js',
            array( 'jquery' ),
            ACUARIO_BOOKING_VERSION,
            true
        );
        wp_localize_script( 'acuario-admin', 'AcuarioAdmin', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'acuario_admin' ),
        ) );
    }

    public function render_page() {
        $view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
        if ( $view ) {
            $this->render_single( $view );
        } else {
            $this->render_list();
        }
    }

    // ─────────────────────────────────────────────
    // LISTA DE RESERVAS
    // ─────────────────────────────────────────────
    private function render_list() {
        $status    = sanitize_text_field( $_GET['status']    ?? '' );
        $date_from = sanitize_text_field( $_GET['date_from'] ?? '' );
        $date_to   = sanitize_text_field( $_GET['date_to']   ?? '' );
        $search    = sanitize_text_field( $_GET['search']    ?? '' );
        $page      = max( 1, absint( $_GET['paged'] ?? 1 ) );

        $bookings = Acuario_Booking::get_all( array(
            'status'    => $status,
            'date_from' => $date_from,
            'date_to'   => $date_to,
            'search'    => $search,
            'page'      => $page,
        ) );

        $status_labels = array(
            ''           => 'Todas',
            'pendiente'  => 'Pendiente',
            'confirmada' => 'Confirmada',
            'cancelada'  => 'Cancelada',
        );
        $type_labels = array(
            'individual' => 'Individual',
            'familiar'   => 'Familiar',
            'grupal'     => 'Grupal',
        );
        ?>
        <div class="wrap acuario-admin">
            <h1>Reservas del Acuario</h1>
            <form method="get" class="acuario-filters">
                <input type="hidden" name="page" value="acuario-booking">
                <input type="text" name="search" value="<?php echo esc_attr( $search ); ?>" placeholder="Buscar nombre, email, referencia...">
                <select name="status">
                    <?php foreach ( $status_labels as $val => $label ) : ?>
                        <option value="<?php echo esc_attr($val); ?>" <?php selected($status,$val); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>">
                <input type="date" name="date_to"   value="<?php echo esc_attr($date_to); ?>">
                <button type="submit" class="button">Filtrar</button>
                <a href="?page=acuario-booking" class="button">Limpiar</a>
            </form>

            <?php if ( empty( $bookings ) ) : ?>
                <p class="acuario-empty">No se encontraron reservas con esos filtros.</p>
            <?php else : ?>
            <table class="wp-list-table widefat fixed striped acuario-table">
                <thead>
                    <tr>
                        <th>Referencia</th><th>Tipo</th><th>Responsable</th>
                        <th>Institución</th><th>Fecha</th><th>Personas</th>
                        <th>Estado</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $bookings as $b ) : ?>
                    <tr>
                        <td><strong><?php echo esc_html($b['booking_ref']); ?></strong></td>
                        <td><?php echo esc_html($type_labels[$b['type']] ?? $b['type']); ?></td>
                        <td>
                            <?php echo esc_html($b['contact_name']); ?><br>
                            <small><?php echo esc_html($b['contact_email']); ?></small>
                        </td>
                        <td><?php echo esc_html($b['institution'] ?: '—'); ?></td>
                        <td><?php echo esc_html(date_i18n('d/m/Y', strtotime($b['booking_date']))); ?></td>
                        <td><?php echo esc_html($b['num_people']); ?></td>
                        <td>
                            <span class="acuario-status acuario-status--<?php echo esc_attr($b['status']); ?>">
                                <?php echo esc_html($status_labels[$b['status']] ?? $b['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="?page=acuario-booking&view=<?php echo (int)$b['id']; ?>" class="button button-small">Ver</a>
                            <?php if ( $b['status'] !== 'cancelada' ) : ?>
                            <button class="button button-small acuario-cancel-btn"
                                data-id="<?php echo (int)$b['id']; ?>"
                                data-ref="<?php echo esc_attr($b['booking_ref']); ?>">Cancelar</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <script>
        document.querySelectorAll('.acuario-cancel-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                if (!confirm('¿Cancelar la reserva ' + this.dataset.ref + '?')) return;
                var row = this.closest('tr');
                var me  = this;
                fetch(ajaxurl, {
                    method: 'POST',
                    headers: {'Content-Type':'application/x-www-form-urlencoded'},
                    body: 'action=acuario_cancel_booking&id=' + this.dataset.id + '&nonce=<?php echo wp_create_nonce("acuario_cancel"); ?>'
                }).then(r=>r.json()).then(function(d){
                    if(d.success){
                        row.querySelector('.acuario-status').className='acuario-status acuario-status--cancelada';
                        row.querySelector('.acuario-status').textContent='Cancelada';
                        me.remove();
                    } else { alert('Error: '+d.data); }
                });
            });
        });
        </script>
        <?php
    }

    // ─────────────────────────────────────────────
    // DETALLE DE RESERVA
    // ─────────────────────────────────────────────
    private function render_single( $booking_id ) {
        $booking = Acuario_Booking::get( $booking_id );
        if ( ! $booking ) { echo '<div class="wrap"><p>Reserva no encontrada.</p></div>'; return; }

        $type_labels = array( 'individual'=>'Individual','familiar'=>'Familiar','grupal'=>'Grupal' );
        ?>
        <div class="wrap acuario-admin">
            <h1>Reserva <?php echo esc_html($booking['booking_ref']); ?></h1>
            <a href="?page=acuario-booking" class="button">&larr; Volver</a>

            <div class="acuario-detail-grid" style="margin-top:16px;">
                <div class="acuario-card">
                    <h3>Información de contacto</h3>
                    <table class="acuario-detail-table">
                        <tr><th>Nombre</th><td><?php echo esc_html($booking['contact_name']); ?></td></tr>
                        <tr><th>Email</th><td><?php echo esc_html($booking['contact_email']); ?></td></tr>
                        <tr><th>Teléfono</th><td><?php echo esc_html($booking['contact_phone']); ?></td></tr>
                        <?php if ($booking['institution']): ?>
                        <tr><th>Institución</th><td><?php echo esc_html($booking['institution']); ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
                <div class="acuario-card">
                    <h3>Detalle de la reserva</h3>
                    <table class="acuario-detail-table">
                        <tr><th>Referencia</th><td><?php echo esc_html($booking['booking_ref']); ?></td></tr>
                        <tr><th>Tipo</th><td><?php echo esc_html($type_labels[$booking['type']] ?? $booking['type']); ?></td></tr>
                        <tr><th>Fecha</th><td><?php echo esc_html(date_i18n('d \d\e F \d\e Y', strtotime($booking['booking_date']))); ?></td></tr>
                        <tr><th>Personas</th><td><?php echo esc_html($booking['num_people']); ?></td></tr>
                        <tr><th>Estado</th><td><span class="acuario-status acuario-status--<?php echo esc_attr($booking['status']); ?>"><?php echo esc_html($booking['status']); ?></span></td></tr>
                        <tr><th>Creada</th><td><?php echo esc_html(date_i18n('d/m/Y H:i', strtotime($booking['created_at']))); ?></td></tr>
                    </table>
                </div>
            </div>

            <div class="acuario-card acuario-card--full" style="margin-top:16px;">
                <h3>Bloques horarios asignados</h3>
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr><th>Bloque</th><th>Horario</th><th>Personas</th></tr></thead>
                    <tbody>
                        <?php foreach ($booking['blocks'] as $i => $block): ?>
                        <tr>
                            <td>Bloque <?php echo $i+1; ?></td>
                            <td><?php echo esc_html(substr($block['block_start'],0,5).' – '.substr($block['block_end'],0,5)); ?></td>
                            <td><?php echo esc_html($block['capacity_used']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($booking['notes']): ?>
            <div class="acuario-card acuario-card--full" style="margin-top:16px;">
                <h3>Notas</h3>
                <p><?php echo esc_html($booking['notes']); ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    // ─────────────────────────────────────────────
    // CALENDARIO
    // ─────────────────────────────────────────────
    public function render_calendar_page() {
        $year  = isset($_GET['year'])  ? absint($_GET['year'])  : (int)date('Y');
        $month = isset($_GET['month']) ? absint($_GET['month']) : (int)date('n');
        if ($month < 1)  { $month = 12; $year--; }
        if ($month > 12) { $month = 1;  $year++; }

        $prev_month = $month - 1; $prev_year = $year;
        if ($prev_month < 1)  { $prev_month = 12; $prev_year--; }
        $next_month = $month + 1; $next_year = $year;
        if ($next_month > 12) { $next_month = 1; $next_year++; }

        // Cargar todas las reservas del mes con sus bloques
        $month_data = $this->get_month_calendar_data( $year, $month );

        $month_names = array(
            1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',
            7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'
        );
        $days_in_month = (int)date('t', mktime(0,0,0,$month,1,$year));
        $first_dow     = (int)date('N', mktime(0,0,0,$month,1,$year)); // 1=Mon
        $today         = date('Y-m-d');

        $all_blocks = Acuario_Availability::get_all_blocks(); // ['09:00','10:00',...,'16:00']
        ?>
        <div class="wrap acuario-admin acuario-cal-admin">
            <h1>Calendario de Reservas</h1>

            <!-- Navegación de mes -->
            <div class="acuario-cal-nav-bar">
                <a href="?page=acuario-calendar&year=<?php echo $prev_year; ?>&month=<?php echo $prev_month; ?>" class="button">‹ <?php echo $month_names[$prev_month]; ?></a>
                <h2><?php echo $month_names[$month] . ' ' . $year; ?></h2>
                <a href="?page=acuario-calendar&year=<?php echo $next_year; ?>&month=<?php echo $next_month; ?>" class="button"><?php echo $month_names[$next_month]; ?> ›</a>
            </div>

            <!-- Leyenda -->
            <div class="acuario-cal-legend-bar">
                <span class="acuario-legend-item acuario-legend-item--free">Libre</span>
                <span class="acuario-legend-item acuario-legend-item--partial">Con reservas</span>
                <span class="acuario-legend-item acuario-legend-item--full">Completo</span>
                <span class="acuario-legend-item acuario-legend-item--closed">Cerrado</span>
            </div>

            <!-- Grid del calendario -->
            <div class="acuario-month-grid">
                <div class="acuario-month-grid__header">
                    <span>Lun</span><span>Mar</span><span>Mié</span>
                    <span>Jue</span><span>Vie</span>
                    <span class="acuario-weekend-hdr">Sáb</span>
                    <span class="acuario-weekend-hdr">Dom</span>
                </div>
                <div class="acuario-month-grid__body">
                    <?php
                    // Celdas vacías al inicio
                    for ($i = 1; $i < $first_dow; $i++) {
                        echo '<div class="acuario-month-cell acuario-month-cell--empty"></div>';
                    }

                    for ($d = 1; $d <= $days_in_month; $d++) {
                        $date_str = sprintf('%04d-%02d-%02d', $year, $month, $d);
                        $dow      = (int)date('N', strtotime($date_str));
                        $is_weekend = ($dow >= 6);
                        $is_today   = ($date_str === $today);
                        $is_past    = ($date_str < $today);

                        $day_data = $month_data[$date_str] ?? null;

                        // Calcular estado del día
                        $day_status = 'closed';
                        $total_people = 0;
                        $total_bookings = 0;
                        $max_day_cap = count($all_blocks) * Acuario_Availability::MAX_PER_BLOCK;
                        $total_used = 0;

                        if (!$is_weekend && $day_data) {
                            foreach ($day_data as $booking) {
                                if ($booking['status'] !== 'cancelada') {
                                    $total_people   += $booking['num_people'];
                                    $total_bookings++;
                                    $total_used     += $booking['blocks_used'];
                                }
                            }
                            $pct = $max_day_cap > 0 ? ($total_used / $max_day_cap) : 0;
                            if ($total_used >= $max_day_cap) {
                                $day_status = 'full';
                            } elseif ($total_bookings > 0) {
                                $day_status = 'partial';
                            } else {
                                $day_status = 'free';
                            }
                        } elseif (!$is_weekend) {
                            $day_status = 'free';
                        }

                        $cell_cls = 'acuario-month-cell acuario-month-cell--' . $day_status;
                        if ($is_today)   $cell_cls .= ' acuario-month-cell--today';
                        if ($is_past)    $cell_cls .= ' acuario-month-cell--past';
                        if ($is_weekend) $cell_cls .= ' acuario-month-cell--weekend';
                        $clickable = !$is_weekend && $day_data && $total_bookings > 0;
                        ?>
                        <div class="<?php echo esc_attr($cell_cls); ?>"
                             <?php if ($clickable): ?>data-date="<?php echo esc_attr($date_str); ?>"<?php endif; ?>>
                            <div class="acuario-month-cell__day"><?php echo $d; ?></div>
                            <?php if (!$is_weekend && $total_bookings > 0): ?>
                            <div class="acuario-month-cell__summary">
                                <span class="acuario-month-cell__count"><?php echo $total_bookings; ?> reserva<?php echo $total_bookings > 1 ? 's' : ''; ?></span>
                                <span class="acuario-month-cell__people"><?php echo $total_people; ?> personas</span>
                            </div>
                            <!-- Bloques visuales del día -->
                            <div class="acuario-month-cell__blocks">
                                <?php
                                // Calcular ocupación por bloque
                                $block_occ = array_fill_keys($all_blocks, 0);
                                foreach ($day_data as $bk) {
                                    if ($bk['status'] === 'cancelada') continue;
                                    foreach ($bk['block_list'] as $bl) {
                                        $key = substr($bl['block_start'], 0, 5);
                                        if (isset($block_occ[$key])) {
                                            $block_occ[$key] += $bl['capacity_used'];
                                        }
                                    }
                                }
                                foreach ($all_blocks as $bs) {
                                    $used = $block_occ[$bs];
                                    $pct  = round(($used / Acuario_Availability::MAX_PER_BLOCK) * 100);
                                    $bcls = 'acuario-block-bar';
                                    if ($pct === 0)       $bcls .= ' acuario-block-bar--empty';
                                    elseif ($pct >= 100)  $bcls .= ' acuario-block-bar--full';
                                    elseif ($pct >= 60)   $bcls .= ' acuario-block-bar--high';
                                    else                  $bcls .= ' acuario-block-bar--low';
                                    echo '<div class="' . $bcls . '" title="' . esc_attr($bs . ': ' . $used . '/100') . '">';
                                    echo '<div class="acuario-block-bar__fill" style="width:' . $pct . '%"></div>';
                                    echo '</div>';
                                }
                                ?>
                            </div>
                            <?php elseif(!$is_weekend && !$is_past): ?>
                            <div class="acuario-month-cell__free">Libre</div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>

            <!-- Panel lateral de detalle del día (se abre al hacer clic) -->
            <div class="acuario-day-panel" id="acuario-day-panel" style="display:none;">
                <div class="acuario-day-panel__header">
                    <h3 id="acuario-day-panel-title"></h3>
                    <button class="acuario-day-panel__close" id="acuario-day-panel-close">✕</button>
                </div>
                <div class="acuario-day-panel__body" id="acuario-day-panel-body">
                    <div class="acuario-day-loading">Cargando...</div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Obtiene todas las reservas del mes con sus bloques para el calendario.
     */
    private function get_month_calendar_data( $year, $month ) {
        global $wpdb;

        $date_from = sprintf('%04d-%02d-01', $year, $month);
        $date_to   = sprintf('%04d-%02d-%02d', $year, $month, (int)date('t', mktime(0,0,0,$month,1,$year)));

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, GROUP_CONCAT(bl.block_start, '|', bl.block_end, '|', bl.capacity_used ORDER BY bl.block_start SEPARATOR ';;') as blocks_raw
             FROM {$wpdb->prefix}acuario_bookings b
             LEFT JOIN {$wpdb->prefix}acuario_blocks bl ON bl.booking_id = b.id
             WHERE b.booking_date BETWEEN %s AND %s
             GROUP BY b.id
             ORDER BY b.booking_date ASC, b.id ASC",
            $date_from, $date_to
        ), ARRAY_A );

        $result = array();
        foreach ($bookings as $b) {
            $block_list = array();
            $blocks_used = 0;
            if ($b['blocks_raw']) {
                foreach (explode(';;', $b['blocks_raw']) as $bl_str) {
                    list($bs, $be, $cap) = explode('|', $bl_str);
                    $block_list[] = array(
                        'block_start'   => $bs,
                        'block_end'     => $be,
                        'capacity_used' => (int)$cap,
                    );
                    if ($b['status'] !== 'cancelada') $blocks_used += (int)$cap;
                }
            }
            $b['block_list']  = $block_list;
            $b['blocks_used'] = $blocks_used;
            $result[$b['booking_date']][] = $b;
        }

        return $result;
    }

    /**
     * AJAX: retorna HTML del detalle de un día para el panel lateral.
     */
    public function ajax_day_detail() {
        check_ajax_referer( 'acuario_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $date = sanitize_text_field( $_POST['date'] ?? '' );
        if ( ! $date ) wp_send_json_error();

        global $wpdb;
        $bookings_raw = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, GROUP_CONCAT(bl.block_start, '|', bl.block_end, '|', bl.capacity_used ORDER BY bl.block_start SEPARATOR ';;') as blocks_raw
             FROM {$wpdb->prefix}acuario_bookings b
             LEFT JOIN {$wpdb->prefix}acuario_blocks bl ON bl.booking_id = b.id
             WHERE b.booking_date = %s
             GROUP BY b.id
             ORDER BY b.id ASC",
            $date
        ), ARRAY_A );

        $all_blocks = Acuario_Availability::get_all_blocks();

        // Construir grid de bloques del día
        $block_grid = array();
        foreach ($all_blocks as $bs) {
            $block_grid[$bs] = array( 'used' => 0, 'bookings' => array() );
        }

        $bookings = array();
        foreach ($bookings_raw as $b) {
            $block_list = array();
            if ($b['blocks_raw']) {
                foreach (explode(';;', $b['blocks_raw']) as $bl_str) {
                    list($bstart, $bend, $cap) = explode('|', $bl_str);
                    $key = substr($bstart, 0, 5);
                    $block_list[] = array('start'=>$key,'end'=>substr($bend,0,5),'cap'=>(int)$cap);
                    if ($b['status'] !== 'cancelada' && isset($block_grid[$key])) {
                        $block_grid[$key]['used']      += (int)$cap;
                        $block_grid[$key]['bookings'][] = array(
                            'id'  => $b['id'],
                            'ref' => $b['booking_ref'],
                            'cap' => (int)$cap,
                        );
                    }
                }
            }
            $b['block_list'] = $block_list;
            $bookings[] = $b;
        }

        ob_start();
        $type_labels   = array('individual'=>'Individual','familiar'=>'Familiar','grupal'=>'Grupal');
        $status_labels = array('pendiente'=>'Pendiente','confirmada'=>'Confirmada','cancelada'=>'Cancelada');
        ?>

        <!-- Timeline de bloques -->
        <div class="acuario-timeline">
            <?php foreach ($all_blocks as $bs):
                $be  = date('H:i', strtotime($date . ' ' . $bs) + 3600);
                $occ = $block_grid[$bs]['used'];
                $pct = round(($occ / Acuario_Availability::MAX_PER_BLOCK) * 100);
                $bks = $block_grid[$bs]['bookings'];
                $bar_cls = 'acuario-timeline__bar';
                if ($pct >= 100)    $bar_cls .= ' acuario-timeline__bar--full';
                elseif ($pct >= 60) $bar_cls .= ' acuario-timeline__bar--high';
                elseif ($pct > 0)   $bar_cls .= ' acuario-timeline__bar--low';
                else                $bar_cls .= ' acuario-timeline__bar--empty';
            ?>
            <div class="acuario-timeline__row">
                <div class="acuario-timeline__label"><?php echo esc_html($bs . '–' . $be); ?></div>
                <div class="acuario-timeline__track">
                    <div class="<?php echo $bar_cls; ?>" style="width:<?php echo max(4,$pct); ?>%">
                        <?php if ($pct > 0): ?><span><?php echo $occ; ?>/100</span><?php endif; ?>
                    </div>
                </div>
                <div class="acuario-timeline__refs">
                    <?php foreach ($bks as $bk): ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=acuario-booking&view='.$bk['id'])); ?>"
                           class="acuario-ref-chip"><?php echo esc_html($bk['ref']); ?> (<?php echo $bk['cap']; ?>)</a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Lista de reservas del día -->
        <h4 style="margin:16px 0 8px;">Reservas del día</h4>
        <?php if (empty($bookings)): ?>
            <p style="color:#64748b;font-size:13px;">Sin reservas para este día.</p>
        <?php else: ?>
        <?php foreach ($bookings as $b): ?>
        <div class="acuario-day-booking acuario-day-booking--<?php echo esc_attr($b['status']); ?>">
            <div class="acuario-day-booking__top">
                <strong><?php echo esc_html($b['booking_ref']); ?></strong>
                <span class="acuario-status acuario-status--<?php echo esc_attr($b['status']); ?>">
                    <?php echo esc_html($status_labels[$b['status']] ?? $b['status']); ?>
                </span>
            </div>
            <div class="acuario-day-booking__info">
                <span>👤 <?php echo esc_html($b['contact_name']); ?></span>
                <span>🏫 <?php echo esc_html($b['institution'] ?: ($type_labels[$b['type']] ?? '')); ?></span>
                <span>👥 <?php echo esc_html($b['num_people']); ?> personas</span>
            </div>
            <div class="acuario-day-booking__blocks">
                <?php foreach ($b['block_list'] as $bl): ?>
                <span class="acuario-block-chip"><?php echo esc_html($bl['start'].'–'.$bl['end']); ?> · <?php echo $bl['cap']; ?> p.</span>
                <?php endforeach; ?>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=acuario-booking&view='.$b['id'])); ?>"
               class="button button-small" style="margin-top:6px;">Ver detalle</a>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php
        $html = ob_get_clean();
        wp_send_json_success( array( 'html' => $html ) );
    }

    public function ajax_cancel() {
        check_ajax_referer( 'acuario_cancel', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sin permisos.' );
        $id = absint( $_POST['id'] );
        $ok = Acuario_Booking::cancel( $id );
        $ok !== false ? wp_send_json_success() : wp_send_json_error( 'No se pudo cancelar.' );
    }
    // ─────────────────────────────────────────────
    // DASHBOARD WIDGET
    // ─────────────────────────────────────────────
    public function register_dashboard_widget() {
        wp_add_dashboard_widget(
            'acuario_booking_widget',
            '🐠 Reservas del Acuario',
            array( $this, 'render_dashboard_widget' )
        );
    }

    public function render_dashboard_widget() {
        global $wpdb;

        $today    = date( 'Y-m-d' );
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, GROUP_CONCAT(bl.block_start, '|', bl.block_end ORDER BY bl.block_start SEPARATOR ';;') as blocks_raw
             FROM {$wpdb->prefix}acuario_bookings b
             LEFT JOIN {$wpdb->prefix}acuario_blocks bl ON bl.booking_id = b.id
             WHERE b.booking_date >= %s AND b.status != 'cancelada'
             GROUP BY b.id
             ORDER BY b.booking_date ASC, b.id ASC
             LIMIT 10",
            $today
        ), ARRAY_A );

        // Stats rápidas
        $stats = $wpdb->get_row(
            "SELECT
                COUNT(CASE WHEN booking_date = CURDATE() AND status != 'cancelada' THEN 1 END) as today_count,
                SUM(CASE WHEN booking_date = CURDATE() AND status != 'cancelada' THEN num_people ELSE 0 END) as today_people,
                COUNT(CASE WHEN booking_date >= CURDATE() AND status != 'cancelada' THEN 1 END) as upcoming_count,
                COUNT(CASE WHEN booking_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND status = 'confirmada' THEN 1 END) as month_count
             FROM {$wpdb->prefix}acuario_bookings",
            ARRAY_A
        );

        $type_labels = array( 'individual' => 'Individual', 'familiar' => 'Familiar', 'grupal' => 'Grupal' );
        ?>
        <style>
        #acuario_booking_widget .inside { padding: 0 !important; margin: 0 !important; }
        .acuario-widget { font-family: -apple-system, BlinkMacSystemFont, sans-serif; }
        .acuario-widget__stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border-bottom: 1px solid #e2e8f0;
        }
        .acuario-widget__stat {
            padding: 12px 14px;
            border-right: 1px solid #e2e8f0;
            text-align: center;
        }
        .acuario-widget__stat:last-child { border-right: none; }
        .acuario-widget__stat-num  { font-size: 22px; font-weight: 600; color: #0d9488; line-height: 1.2; }
        .acuario-widget__stat-lbl  { font-size: 11px; color: #64748b; margin-top: 2px; }
        .acuario-widget__list      { padding: 0; margin: 0; }
        .acuario-widget__item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 14px;
            border-bottom: 1px solid #f1f5f9;
            text-decoration: none;
            color: inherit;
            transition: background .15s;
        }
        .acuario-widget__item:last-child { border-bottom: none; }
        .acuario-widget__item:hover { background: #f8fafc; }
        .acuario-widget__date-badge {
            flex-shrink: 0;
            width: 38px;
            text-align: center;
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            border-radius: 6px;
            padding: 4px 2px;
        }
        .acuario-widget__date-badge .day   { font-size: 16px; font-weight: 600; color: #0d9488; line-height: 1; }
        .acuario-widget__date-badge .month { font-size: 10px; color: #0f766e; text-transform: uppercase; }
        .acuario-widget__item-body { flex: 1; min-width: 0; }
        .acuario-widget__item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 2px;
        }
        .acuario-widget__ref   { font-size: 12px; font-weight: 600; color: #374151; }
        .acuario-widget__type  { font-size: 11px; background: #e0f2fe; color: #0369a1; padding: 1px 7px; border-radius: 20px; white-space: nowrap; }
        .acuario-widget__name  { font-size: 12px; color: #374151; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .acuario-widget__meta  { font-size: 11px; color: #94a3b8; }
        .acuario-widget__blocks { font-size: 11px; color: #64748b; margin-top: 2px; }
        .acuario-widget__footer {
            padding: 8px 14px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            text-align: right;
        }
        .acuario-widget__footer a { font-size: 12px; color: #0d9488; text-decoration: none; font-weight: 500; }
        .acuario-widget__footer a:hover { text-decoration: underline; }
        .acuario-widget__empty { padding: 20px 14px; text-align: center; color: #94a3b8; font-size: 13px; }
        .acuario-widget__today-badge {
            font-size: 10px;
            background: #0d9488;
            color: #fff;
            padding: 1px 6px;
            border-radius: 10px;
            margin-left: 4px;
        }
        </style>

        <div class="acuario-widget">

            <!-- Stats -->
            <div class="acuario-widget__stats">
                <div class="acuario-widget__stat">
                    <div class="acuario-widget__stat-num"><?php echo (int)($stats['today_count'] ?? 0); ?></div>
                    <div class="acuario-widget__stat-lbl">Hoy</div>
                </div>
                <div class="acuario-widget__stat">
                    <div class="acuario-widget__stat-num"><?php echo (int)($stats['upcoming_count'] ?? 0); ?></div>
                    <div class="acuario-widget__stat-lbl">Próximas</div>
                </div>
                <div class="acuario-widget__stat">
                    <div class="acuario-widget__stat-num"><?php echo (int)($stats['month_count'] ?? 0); ?></div>
                    <div class="acuario-widget__stat-lbl">Este mes</div>
                </div>
            </div>

            <!-- Lista -->
            <?php if ( empty( $bookings ) ) : ?>
                <div class="acuario-widget__empty">No hay reservas próximas.</div>
            <?php else : ?>
            <div class="acuario-widget__list">
                <?php
                $months_short = array('','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic');
                foreach ( $bookings as $b ) :
                    $d_num   = date( 'j', strtotime( $b['booking_date'] ) );
                    $d_month = $months_short[ (int)date( 'n', strtotime( $b['booking_date'] ) ) ];
                    $is_today = ( $b['booking_date'] === $today );

                    // Parsear bloques
                    $first_block = '';
                    $last_block  = '';
                    if ( $b['blocks_raw'] ) {
                        $bls = explode( ';;', $b['blocks_raw'] );
                        $first_block = substr( $bls[0], 0, 5 );
                        $last_raw    = explode( '|', end( $bls ) );
                        $last_block  = substr( $last_raw[1] ?? '', 0, 5 );
                    }
                ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acuario-booking&view=' . (int)$b['id'] ) ); ?>"
                   class="acuario-widget__item">
                    <div class="acuario-widget__date-badge">
                        <div class="day"><?php echo $d_num; ?></div>
                        <div class="month"><?php echo $d_month; ?></div>
                    </div>
                    <div class="acuario-widget__item-body">
                        <div class="acuario-widget__item-top">
                            <span class="acuario-widget__ref">
                                <?php echo esc_html( $b['booking_ref'] ); ?>
                                <?php if ( $is_today ) : ?><span class="acuario-widget__today-badge">hoy</span><?php endif; ?>
                            </span>
                            <span class="acuario-widget__type"><?php echo esc_html( $type_labels[ $b['type'] ] ?? $b['type'] ); ?></span>
                        </div>
                        <div class="acuario-widget__name">
                            <?php echo esc_html( $b['institution'] ?: $b['contact_name'] ); ?>
                        </div>
                        <div class="acuario-widget__meta">
                            <?php echo esc_html( $b['num_people'] ); ?> personas
                            <?php if ( $first_block ) : ?>
                             · <?php echo esc_html( $first_block ); ?><?php if ( $last_block && $last_block !== $first_block ) echo '–' . esc_html( $last_block ); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="acuario-widget__footer">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acuario-calendar' ) ); ?>">Ver calendario →</a>
                &nbsp;&nbsp;
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=acuario-booking' ) ); ?>">Ver todas las reservas →</a>
            </div>

        </div>
        <?php
    }

}
