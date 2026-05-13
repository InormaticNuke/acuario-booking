<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Acuario_Mailer {

    public static function send_confirmation( $booking_id ) {
        $booking = Acuario_Booking::get( $booking_id );
        if ( ! $booking ) return;
        $s = Acuario_Settings::get();

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: '     . $s['sender_name']    . ' <' . $s['sender_email']    . '>',
            'Reply-To: ' . $s['reply_to_email'],
        );

        // Email al cliente
        $client_subject = self::replace_vars( $s['client_subject'], $booking );
        $client_html    = self::build_email( $booking, 'client', $s );
        wp_mail( $booking['contact_email'], $client_subject, $client_html, $headers );

        // Email al admin
        $admin_subject = self::replace_vars( $s['admin_subject'], $booking );
        $admin_html    = self::build_email( $booking, 'admin', $s );
        wp_mail( $s['admin_notify_email'], $admin_subject, $admin_html, $headers );
    }

    // ─────────────────────────────────────────────
    // Reemplaza variables en una cadena de texto
    // ─────────────────────────────────────────────
    public static function replace_vars( $text, $booking ) {
        $date_fmt = date_i18n( 'l j \d\e F \d\e Y', strtotime( $booking['booking_date'] ) );
        $map = array(
            '%nombre%'      => explode( ' ', trim( $booking['contact_name'] ) )[0],
            '%ref%'         => $booking['booking_ref'],
            '%fecha%'       => $date_fmt,
            '%personas%'    => $booking['num_people'],
            '%tipo%'        => self::type_label( $booking['type'] ),
            '%institucion%' => $booking['institution'] ?: $booking['contact_name'],
            '%sitio%'       => get_bloginfo( 'name' ),
        );
        return str_replace( array_keys( $map ), array_values( $map ), $text );
    }

    // ─────────────────────────────────────────────
    // Construye el HTML completo del email
    // Público para que Settings pueda generar previews
    // ─────────────────────────────────────────────
    public static function build_email( $booking, $type = 'client', $s = null ) {
        if ( ! $s ) $s = Acuario_Settings::get();

        $site_name  = get_bloginfo( 'name' );
        $site_url   = get_bloginfo( 'url' );
        $color      = sanitize_hex_color( $s['brand_color'] ) ?: '#0d9488';
        $color_dark = self::darken_hex( $color, 15 );
        $color_light = self::lighten_hex( $color, 90 );
        $color_mid   = self::lighten_hex( $color, 75 );

        $content = $type === 'client'
            ? self::client_content( $booking, $s, $color, $color_light )
            : self::admin_content( $booking, $s, $color );

        $year = date( 'Y' );
        return '<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Reserva Acuario</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f1f5f9;padding:32px 16px;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;width:100%;">

  <!-- Header -->
  <tr>
    <td style="background:linear-gradient(135deg,' . $color . ',' . $color_dark . ');border-radius:12px 12px 0 0;padding:32px 36px;text-align:center;">
      <div style="font-size:32px;margin-bottom:8px;">' . esc_html( $s['brand_emoji'] ) . '</div>
      <h1 style="margin:0;color:#fff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">' . esc_html( $site_name ) . '</h1>
      <p style="margin:6px 0 0;color:rgba(255,255,255,0.85);font-size:13px;">' . esc_html( $s['brand_tagline'] ) . '</p>
    </td>
  </tr>

  <!-- Body -->
  <tr>
    <td style="background:#fff;padding:32px 36px;">
      ' . $content . '
    </td>
  </tr>

  <!-- Footer -->
  <tr>
    <td style="background:#f8fafc;border-top:1px solid #e2e8f0;border-radius:0 0 12px 12px;padding:20px 36px;text-align:center;">
      <p style="margin:0;font-size:12px;color:#94a3b8;">
        &copy; ' . $year . ' ' . esc_html( $site_name ) . ' &middot;
        <a href="' . esc_url( $site_url ) . '" style="color:' . $color . ';text-decoration:none;">' . esc_url( $site_url ) . '</a>
      </p>
      <p style="margin:6px 0 0;font-size:11px;color:#cbd5e1;">Este es un email automático, por favor no respondas directamente a este mensaje.</p>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>';
    }

    // ─── Contenido email cliente ──────────────────
    private static function client_content( $booking, $s, $color, $color_light ) {
        $first_name = explode( ' ', trim( $booking['contact_name'] ) )[0];
        $greeting   = self::replace_vars( $s['client_greeting'],   $booking );
        $intro      = self::replace_vars( $s['client_intro'],      $booking );
        $footer_note= self::replace_vars( $s['client_footer_note'],$booking );
        $sign_off   = $s['client_sign_off'];
        $site_name  = get_bloginfo( 'name' );

        return '
        <p style="margin:0 0 6px;font-size:15px;color:#0f172a;">' . esc_html( $greeting ) . '</p>
        <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">' . wp_kses_post( $intro ) . '</p>

        ' . self::details_table( $booking, false, $color ) . '

        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:24px;">
          <tr>
            <td style="background:' . $color_light . ';border-left:3px solid ' . $color . ';border-radius:0 6px 6px 0;padding:12px 16px;">
              <p style="margin:0;font-size:13px;color:#0f172a;line-height:1.6;">' . wp_kses_post( $footer_note ) . '</p>
            </td>
          </tr>
        </table>

        <p style="margin:28px 0 0;font-size:14px;color:#64748b;line-height:1.6;">
          ' . esc_html( $sign_off ) . '<br>
          <strong style="color:#0f172a;">' . esc_html( $site_name ) . '</strong>
        </p>';
    }

    // ─── Contenido email admin ────────────────────
    private static function admin_content( $booking, $s, $color ) {
        $banner    = self::replace_vars( $s['admin_banner'], $booking );
        $admin_url = admin_url( 'admin.php?page=acuario-booking&view=' . (int) $booking['id'] );
        $site_name = get_bloginfo( 'name' );

        return '
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;">
          <tr>
            <td style="background:' . $color . ';border-radius:8px;padding:14px 20px;text-align:center;">
              <p style="margin:0;font-size:15px;font-weight:600;color:#fff;">' . wp_kses_post( $banner ) . '</p>
            </td>
          </tr>
        </table>

        ' . self::details_table( $booking, true, $color ) . '

        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
          <tr>
            <td align="center">
              <a href="' . esc_url( $admin_url ) . '"
                 style="display:inline-block;background:' . $color . ';color:#fff;text-decoration:none;
                        font-size:14px;font-weight:600;padding:12px 28px;border-radius:8px;">
                Ver reserva en el panel &rarr;
              </a>
            </td>
          </tr>
        </table>

        <p style="margin:24px 0 0;font-size:13px;color:#94a3b8;text-align:center;">
          Aviso automático del sistema de reservas de ' . esc_html( $site_name ) . '.
        </p>';
    }

    // ─── Tabla de detalles ────────────────────────
    private static function details_table( $booking, $include_contact, $color ) {
        $date_fmt    = date_i18n( 'l j \d\e F \d\e Y', strtotime( $booking['booking_date'] ) );
        $color_light = self::lighten_hex( $color, 93 );
        $color_mid   = self::lighten_hex( $color, 80 );

        $rows = self::detail_row( 'Referencia',
            '<span style="font-family:monospace;font-weight:700;font-size:14px;color:' . $color . ';">'
            . esc_html( $booking['booking_ref'] ) . '</span>',
            '#fff' );
        $rows .= self::detail_row( 'Tipo de visita', esc_html( self::type_label( $booking['type'] ) ), $color_light );

        if ( $booking['institution'] ) {
            $rows .= self::detail_row( 'Institución', esc_html( $booking['institution'] ), '#fff' );
        }

        $rows .= self::detail_row( 'Fecha',             esc_html( ucfirst( $date_fmt ) ),         $color_light );
        $rows .= self::detail_row( 'Cantidad de personas', (int) $booking['num_people'] . ' personas', '#fff' );

        if ( $include_contact ) {
            $rows .= self::detail_row( 'Responsable', esc_html( $booking['contact_name'] ),  $color_light );
            $rows .= self::detail_row( 'Email',       esc_html( $booking['contact_email'] ), '#fff' );
            $rows .= self::detail_row( 'Teléfono',    esc_html( $booking['contact_phone'] ), $color_light );
        }

        if ( $booking['notes'] ) {
            $rows .= self::detail_row( 'Notas', esc_html( $booking['notes'] ), '#fff' );
        }

        // Filas de bloques
        $blocks_rows = '';
        foreach ( $booking['blocks'] as $i => $block ) {
            $bg = $i % 2 === 0 ? $color_light : '#fff';
            $blocks_rows .= '
            <tr style="background:' . $bg . ';">
                <td style="padding:8px 16px;font-size:13px;color:#475569;">Bloque ' . ( $i + 1 ) . '</td>
                <td style="padding:8px 16px;font-size:13px;color:#0f172a;font-weight:500;">
                    ' . esc_html( substr( $block['block_start'], 0, 5 ) ) . ' &ndash; ' . esc_html( substr( $block['block_end'], 0, 5 ) ) . '
                </td>
                <td style="padding:8px 16px;font-size:13px;color:#0f172a;">' . (int) $block['capacity_used'] . ' personas</td>
            </tr>';
        }

        return '
        <table width="100%" cellpadding="0" cellspacing="0" border="0"
               style="border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;">
          <thead>
            <tr style="background:' . $color_mid . ';">
              <td colspan="2" style="padding:10px 16px;font-size:12px;font-weight:600;color:' . $color . ';
                                     text-transform:uppercase;letter-spacing:.06em;border-bottom:1px solid #e2e8f0;">
                Detalles de la visita
              </td>
            </tr>
          </thead>
          <tbody>' . $rows . '</tbody>
        </table>

        <table width="100%" cellpadding="0" cellspacing="0" border="0"
               style="border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;margin-top:16px;">
          <thead>
            <tr style="background:' . $color_mid . ';">
              <td colspan="3" style="padding:10px 16px;font-size:12px;font-weight:600;color:' . $color . ';
                                     text-transform:uppercase;letter-spacing:.06em;border-bottom:1px solid #e2e8f0;">
                Bloques horarios reservados
              </td>
            </tr>
          </thead>
          <tbody>' . $blocks_rows . '</tbody>
        </table>';
    }

    private static function detail_row( $label, $value, $bg ) {
        return '
        <tr style="background:' . $bg . ';">
            <td style="padding:10px 16px;font-size:13px;color:#64748b;width:170px;border-bottom:1px solid #e2e8f0;">'
                . esc_html( $label ) . '</td>
            <td style="padding:10px 16px;font-size:13px;color:#0f172a;font-weight:500;border-bottom:1px solid #e2e8f0;">'
                . $value . '</td>
        </tr>';
    }

    // ─── Helpers de color ─────────────────────────
    private static function type_label( $type ) {
        return array( 'individual' => 'Individual', 'familiar' => 'Familiar', 'grupal' => 'Grupal' )[ $type ] ?? $type;
    }

    private static function hex_to_rgb( $hex ) {
        $hex = ltrim( $hex, '#' );
        if ( strlen( $hex ) === 3 ) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        return array( hexdec( substr($hex,0,2) ), hexdec( substr($hex,2,2) ), hexdec( substr($hex,4,2) ) );
    }

    private static function darken_hex( $hex, $pct ) {
        list($r,$g,$b) = self::hex_to_rgb( $hex );
        $f = ( 100 - $pct ) / 100;
        return sprintf( '#%02x%02x%02x', max(0,(int)($r*$f)), max(0,(int)($g*$f)), max(0,(int)($b*$f)) );
    }

    private static function lighten_hex( $hex, $pct ) {
        list($r,$g,$b) = self::hex_to_rgb( $hex );
        $f = $pct / 100;
        return sprintf( '#%02x%02x%02x',
            min(255,(int)($r + (255-$r)*$f)),
            min(255,(int)($g + (255-$g)*$f)),
            min(255,(int)($b + (255-$b)*$f))
        );
    }
}
