<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Settings {

    const OPTION_KEY = 'acuario_booking_settings';

    public function __construct() {
        add_action( 'admin_menu',            array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_ajax_acuario_save_settings',       array( $this, 'ajax_save' ) );
        add_action( 'wp_ajax_acuario_preview_email',       array( $this, 'ajax_preview' ) );
        add_action( 'wp_ajax_acuario_send_test_email',     array( $this, 'ajax_test_email' ) );
    }

    // ─── Defaults ────────────────────────────────
    public static function get_defaults() {
        return array(
            // Remitente
            'sender_name'       => get_bloginfo( 'name' ),
            'sender_email'      => get_option( 'admin_email' ),
            'reply_to_email'    => get_option( 'admin_email' ),
            'admin_notify_email'=> get_option( 'admin_email' ),

            // Branding
            'brand_color'       => '#0d9488',
            'brand_emoji'       => '🐠',
            'brand_tagline'     => 'Sistema de Reservas',

            // Plantilla cliente
            'client_subject'    => '✅ Reserva confirmada — %ref%',
            'client_greeting'   => 'Estimado/a %nombre%,',
            'client_intro'      => 'Su reserva en <strong>%sitio%</strong> ha sido <strong>confirmada con éxito</strong>.<br>Le recomendamos guardar este email como comprobante y presentarlo el día de la visita.',
            'client_footer_note'=> 'Para cancelar o modificar su reserva, responda a este email con su número de referencia <strong>%ref%</strong>.',
            'client_sign_off'   => 'Atentamente,',

            // Plantilla admin
            'admin_subject'     => '🆕 Nueva reserva — %ref%',
            'admin_banner'      => '🆕 Se ha realizado una nueva reserva',
        );
    }

    public static function get( $key = null ) {
        $saved    = get_option( self::OPTION_KEY, array() );
        $settings = wp_parse_args( $saved, self::get_defaults() );
        return $key ? ( $settings[ $key ] ?? null ) : $settings;
    }

    // ─── Menú ─────────────────────────────────────
    public function register_menu() {
        add_submenu_page(
            'acuario-booking',
            'Ajustes de email',
            'Ajustes de email',
            'manage_options',
            'acuario-settings',
            array( $this, 'render_page' )
        );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'acuario-settings' ) === false ) return;
        wp_enqueue_style(  'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_style(
            'acuario-settings',
            ACUARIO_BOOKING_URL . 'admin/settings/settings.css',
            array(),
            ACUARIO_BOOKING_VERSION
        );
        wp_enqueue_script(
            'acuario-settings',
            ACUARIO_BOOKING_URL . 'admin/settings/settings.js',
            array( 'jquery', 'wp-color-picker' ),
            ACUARIO_BOOKING_VERSION,
            true
        );
        wp_localize_script( 'acuario-settings', 'AcuarioSettings', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'acuario_settings' ),
        ) );
    }

    // ─── Render página ────────────────────────────
    public function render_page() {
        $s = self::get();
        ?>
        <div class="wrap acuario-settings-wrap">
            <h1>⚙️ Ajustes de Email — Acuario Booking</h1>
            <p class="acuario-settings-desc">Configura el remitente y la apariencia de los emails de confirmación.</p>

            <div class="acuario-settings-layout">

                <!-- Panel izquierdo: formulario -->
                <div class="acuario-settings-form-col">

                    <!-- Tabs -->
                    <div class="acuario-tabs">
                        <button class="acuario-tab acuario-tab--active" data-tab="sender">📤 Remitente</button>
                        <button class="acuario-tab" data-tab="branding">🎨 Diseño</button>
                        <button class="acuario-tab" data-tab="client">👤 Email cliente</button>
                        <button class="acuario-tab" data-tab="admin">🔔 Email admin</button>
                    </div>

                    <!-- TAB: Remitente -->
                    <div class="acuario-tab-panel acuario-tab-panel--active" id="tab-sender">
                        <div class="acuario-settings-section">
                            <h3>Datos del remitente</h3>
                            <div class="acuario-field-row">
                                <label>Nombre del remitente</label>
                                <input type="text" name="sender_name" value="<?php echo esc_attr( $s['sender_name'] ); ?>" placeholder="Acuario Municipal">
                                <span class="acuario-hint">Aparece como "De:" en el cliente de correo</span>
                            </div>
                            <div class="acuario-field-row">
                                <label>Email del remitente</label>
                                <input type="email" name="sender_email" value="<?php echo esc_attr( $s['sender_email'] ); ?>" placeholder="reservas@acuario.cl">
                                <span class="acuario-hint">Debe estar autorizado en tu servidor SMTP</span>
                            </div>
                            <div class="acuario-field-row">
                                <label>Email de respuesta (Reply-To)</label>
                                <input type="email" name="reply_to_email" value="<?php echo esc_attr( $s['reply_to_email'] ); ?>" placeholder="contacto@acuario.cl">
                                <span class="acuario-hint">A dónde llegan las respuestas del cliente</span>
                            </div>
                            <div class="acuario-field-row">
                                <label>Email de notificaciones al admin</label>
                                <input type="email" name="admin_notify_email" value="<?php echo esc_attr( $s['admin_notify_email'] ); ?>" placeholder="admin@acuario.cl">
                                <span class="acuario-hint">Recibe una copia de cada nueva reserva</span>
                            </div>
                            <div class="acuario-test-email-row">
                                <input type="email" id="test-email-to" placeholder="Enviar email de prueba a...">
                                <button class="button" id="acuario-send-test">Enviar prueba</button>
                                <span id="acuario-test-result"></span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB: Diseño -->
                    <div class="acuario-tab-panel" id="tab-branding">
                        <div class="acuario-settings-section">
                            <h3>Apariencia del email</h3>
                            <div class="acuario-field-row">
                                <label>Color principal</label>
                                <input type="text" name="brand_color" value="<?php echo esc_attr( $s['brand_color'] ); ?>" class="acuario-color-picker">
                                <span class="acuario-hint">Color del header, botones y acentos</span>
                            </div>
                            <div class="acuario-field-row">
                                <label>Emoji / ícono del header</label>
                                <input type="text" name="brand_emoji" value="<?php echo esc_attr( $s['brand_emoji'] ); ?>" maxlength="4" style="width:80px; font-size:20px; text-align:center;">
                                <span class="acuario-hint">Se muestra en el header del email</span>
                            </div>
                            <div class="acuario-field-row">
                                <label>Subtítulo del header</label>
                                <input type="text" name="brand_tagline" value="<?php echo esc_attr( $s['brand_tagline'] ); ?>" placeholder="Sistema de Reservas">
                            </div>
                        </div>
                    </div>

                    <!-- TAB: Email cliente -->
                    <div class="acuario-tab-panel" id="tab-client">
                        <div class="acuario-settings-section">
                            <h3>Email de confirmación al cliente</h3>
                            <div class="acuario-vars-bar">
                                <span>Variables disponibles:</span>
                                <?php foreach ( self::get_variables() as $var => $desc ) : ?>
                                <span class="acuario-var-chip" data-var="<?php echo esc_attr( $var ); ?>" title="<?php echo esc_attr( $desc ); ?>"><?php echo esc_html( $var ); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="acuario-field-row">
                                <label>Asunto del email</label>
                                <input type="text" name="client_subject" value="<?php echo esc_attr( $s['client_subject'] ); ?>">
                            </div>
                            <div class="acuario-field-row">
                                <label>Saludo inicial</label>
                                <input type="text" name="client_greeting" value="<?php echo esc_attr( $s['client_greeting'] ); ?>">
                            </div>
                            <div class="acuario-field-row">
                                <label>Párrafo de introducción</label>
                                <textarea name="client_intro" rows="3"><?php echo esc_textarea( $s['client_intro'] ); ?></textarea>
                                <span class="acuario-hint">Puedes usar HTML básico: &lt;strong&gt;, &lt;br&gt;, &lt;em&gt;</span>
                            </div>
                            <div class="acuario-field-row">
                                <label>Nota al pie (cancelaciones)</label>
                                <textarea name="client_footer_note" rows="2"><?php echo esc_textarea( $s['client_footer_note'] ); ?></textarea>
                            </div>
                            <div class="acuario-field-row">
                                <label>Despedida</label>
                                <input type="text" name="client_sign_off" value="<?php echo esc_attr( $s['client_sign_off'] ); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- TAB: Email admin -->
                    <div class="acuario-tab-panel" id="tab-admin">
                        <div class="acuario-settings-section">
                            <h3>Email de notificación al administrador</h3>
                            <div class="acuario-vars-bar">
                                <span>Variables disponibles:</span>
                                <?php foreach ( self::get_variables() as $var => $desc ) : ?>
                                <span class="acuario-var-chip" data-var="<?php echo esc_attr( $var ); ?>" title="<?php echo esc_attr( $desc ); ?>"><?php echo esc_html( $var ); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="acuario-field-row">
                                <label>Asunto del email</label>
                                <input type="text" name="admin_subject" value="<?php echo esc_attr( $s['admin_subject'] ); ?>">
                            </div>
                            <div class="acuario-field-row">
                                <label>Texto del banner superior</label>
                                <input type="text" name="admin_banner" value="<?php echo esc_attr( $s['admin_banner'] ); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Botón guardar -->
                    <div class="acuario-settings-footer">
                        <button class="button button-primary button-large" id="acuario-save-settings">💾 Guardar ajustes</button>
                        <button class="button" id="acuario-reset-settings">Restaurar defaults</button>
                        <span id="acuario-save-result"></span>
                    </div>

                </div><!-- /.acuario-settings-form-col -->

                <!-- Panel derecho: preview -->
                <div class="acuario-settings-preview-col">
                    <div class="acuario-preview-header">
                        <span class="acuario-preview-title">Vista previa</span>
                        <div class="acuario-preview-tabs">
                            <button class="acuario-preview-tab acuario-preview-tab--active" data-preview="client">Cliente</button>
                            <button class="acuario-preview-tab" data-preview="admin">Admin</button>
                        </div>
                    </div>
                    <div class="acuario-preview-loading" id="acuario-preview-loading">Cargando vista previa...</div>
                    <iframe id="acuario-preview-frame" class="acuario-preview-frame" src="about:blank"></iframe>
                </div>

            </div><!-- /.acuario-settings-layout -->
        </div>
        <?php
    }

    public static function get_variables() {
        return array(
            '%nombre%'      => 'Nombre del responsable',
            '%ref%'         => 'Código de referencia',
            '%fecha%'       => 'Fecha de la visita',
            '%personas%'    => 'Número de personas',
            '%tipo%'        => 'Tipo de visita',
            '%institucion%' => 'Nombre de la institución',
            '%sitio%'       => 'Nombre del sitio web',
        );
    }

    // ─── AJAX: guardar ────────────────────────────
    public function ajax_save() {
        check_ajax_referer( 'acuario_settings', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sin permisos.' );

        $data     = $_POST['settings'] ?? array();
        $defaults = self::get_defaults();
        $clean    = array();

        foreach ( $defaults as $key => $default ) {
            if ( isset( $data[ $key ] ) ) {
                // Permitir HTML básico solo en campos de plantilla
                $html_fields = array( 'client_intro', 'client_footer_note', 'admin_banner' );
                if ( in_array( $key, $html_fields ) ) {
                    $clean[ $key ] = wp_kses( $data[ $key ], array(
                        'strong' => array(), 'em' => array(), 'br' => array(),
                        'a'      => array( 'href' => array() ),
                    ) );
                } elseif ( $key === 'brand_color' ) {
                    $clean[ $key ] = sanitize_hex_color( $data[ $key ] ) ?: $default;
                } elseif ( in_array( $key, array( 'sender_email', 'reply_to_email', 'admin_notify_email' ) ) ) {
                    $clean[ $key ] = sanitize_email( $data[ $key ] );
                } else {
                    $clean[ $key ] = sanitize_text_field( $data[ $key ] );
                }
            }
        }

        update_option( self::OPTION_KEY, $clean );
        wp_send_json_success( 'Ajustes guardados.' );
    }

    // ─── AJAX: preview ────────────────────────────
    public function ajax_preview() {
        check_ajax_referer( 'acuario_settings', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sin permisos.' );

        $type     = sanitize_text_field( $_POST['preview_type'] ?? 'client' );
        $settings = $_POST['settings'] ?? array();

        // Merge con defaults para el preview sin guardar
        $defaults = self::get_defaults();
        $s        = array();
        foreach ( $defaults as $key => $default ) {
            $s[ $key ] = isset( $settings[ $key ] ) ? sanitize_text_field( $settings[ $key ] ) : $default;
        }
        // Permitir HTML en campos específicos
        foreach ( array( 'client_intro', 'client_footer_note', 'admin_banner' ) as $k ) {
            if ( isset( $settings[ $k ] ) ) {
                $s[ $k ] = wp_kses( $settings[ $k ], array(
                    'strong' => array(), 'em' => array(), 'br' => array(),
                ) );
            }
        }

        // Booking de muestra
        $sample = array(
            'id'            => 0,
            'booking_ref'   => 'ACU-PREVIEW',
            'type'          => 'grupal',
            'contact_name'  => 'María González',
            'contact_email' => 'maria@colegio.cl',
            'contact_phone' => '+56 9 8765 4321',
            'institution'   => 'Colegio San Andrés',
            'num_people'    => 150,
            'booking_date'  => date( 'Y-m-d', strtotime( '+7 days' ) ),
            'status'        => 'confirmada',
            'notes'         => 'Traemos 3 profesores a cargo.',
            'blocks'        => array(
                array( 'block_start' => '09:00:00', 'block_end' => '10:00:00', 'capacity_used' => 100 ),
                array( 'block_start' => '10:00:00', 'block_end' => '11:00:00', 'capacity_used' => 50 ),
            ),
        );

        $html = Acuario_Mailer::build_email( $sample, $type, $s );
        wp_send_json_success( array( 'html' => $html ) );
    }

    // ─── AJAX: email de prueba ────────────────────
    public function ajax_test_email() {
        check_ajax_referer( 'acuario_settings', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sin permisos.' );

        $to       = sanitize_email( $_POST['to'] ?? '' );
        $settings = $_POST['settings'] ?? array();

        if ( ! is_email( $to ) ) wp_send_json_error( 'Email inválido.' );

        $defaults = self::get_defaults();
        $s        = wp_parse_args( $settings, $defaults );

        $sample = array(
            'id'            => 0,
            'booking_ref'   => 'ACU-TEST-001',
            'type'          => 'grupal',
            'contact_name'  => 'María González',
            'contact_email' => $to,
            'contact_phone' => '+56 9 8765 4321',
            'institution'   => 'Colegio San Andrés',
            'num_people'    => 150,
            'booking_date'  => date( 'Y-m-d', strtotime( '+7 days' ) ),
            'status'        => 'confirmada',
            'notes'         => 'Email de prueba del sistema.',
            'blocks'        => array(
                array( 'block_start' => '09:00:00', 'block_end' => '10:00:00', 'capacity_used' => 100 ),
                array( 'block_start' => '10:00:00', 'block_end' => '11:00:00', 'capacity_used' => 50 ),
            ),
        );

        $html     = Acuario_Mailer::build_email( $sample, 'client', $s );
        $subject  = '[PRUEBA] ' . Acuario_Mailer::replace_vars( $s['client_subject'], $sample );
        $headers  = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $s['sender_name'] . ' <' . $s['sender_email'] . '>',
            'Reply-To: ' . $s['reply_to_email'],
        );

        $sent = wp_mail( $to, $subject, $html, $headers );
        if ( $sent ) {
            wp_send_json_success( 'Email enviado a ' . $to );
        } else {
            wp_send_json_error( 'No se pudo enviar. Verifica la configuración SMTP.' );
        }
    }
}
