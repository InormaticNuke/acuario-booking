(function($) {
    'use strict';

    var previewType    = 'client';
    var previewTimeout = null;

    // ─── Tabs ─────────────────────────────────────
    $('.acuario-tab').on('click', function() {
        var tab = $(this).data('tab');
        $('.acuario-tab').removeClass('acuario-tab--active');
        $(this).addClass('acuario-tab--active');
        $('.acuario-tab-panel').removeClass('acuario-tab-panel--active');
        $('#tab-' + tab).addClass('acuario-tab-panel--active');
    });

    // ─── Preview tabs ─────────────────────────────
    $('.acuario-preview-tab').on('click', function() {
        previewType = $(this).data('preview');
        $('.acuario-preview-tab').removeClass('acuario-preview-tab--active');
        $(this).addClass('acuario-preview-tab--active');
        requestPreview();
    });

    // ─── Recolectar valores del formulario ────────
    function collectSettings() {
        var data = {};
        $('[name]', '.acuario-settings-form-col').each(function() {
            var name = $(this).attr('name');
            if ( name ) data[name] = $(this).val();
        });
        return data;
    }

    // ─── Preview en tiempo real ───────────────────
    function requestPreview() {
        clearTimeout( previewTimeout );
        previewTimeout = setTimeout( doPreview, 400 );
    }

    function doPreview() {
        $('#acuario-preview-loading').show();
        $('#acuario-preview-frame').hide();

        $.post( AcuarioSettings.ajaxurl, {
            action:       'acuario_preview_email',
            nonce:        AcuarioSettings.nonce,
            preview_type: previewType,
            settings:     collectSettings(),
        })
        .done(function(res) {
            $('#acuario-preview-loading').hide();
            if ( res.success ) {
                var frame = document.getElementById('acuario-preview-frame');
                frame.style.display = 'block';
                var doc = frame.contentDocument || frame.contentWindow.document;
                doc.open();
                doc.write( res.data.html );
                doc.close();
            }
        })
        .fail(function() {
            $('#acuario-preview-loading').text('Error al cargar preview.');
        });
    }

    // Disparar preview al cambiar cualquier campo
    $(document).on( 'input change', '.acuario-settings-form-col [name]', function() {
        requestPreview();
    });

    // ─── Variables — insertar al hacer clic ───────
    $(document).on('click', '.acuario-var-chip', function() {
        var variable = $(this).data('var');
        var $panel   = $(this).closest('.acuario-tab-panel');
        var $inputs  = $panel.find('input[type="text"], textarea').not('[name="brand_color"]');
        // Insertar en el último campo activo o el primero del panel
        var $target  = $panel.find('input:focus, textarea:focus');
        if ( ! $target.length ) $target = $inputs.first();
        if ( ! $target.length ) return;

        var el    = $target[0];
        var start = el.selectionStart;
        var end   = el.selectionEnd;
        var val   = el.value;
        el.value  = val.slice(0, start) + variable + val.slice(end);
        el.setSelectionRange(start + variable.length, start + variable.length);
        $target.trigger('input');
    });

    // ─── Guardar ──────────────────────────────────
    $('#acuario-save-settings').on('click', function() {
        var $btn    = $(this);
        var $result = $('#acuario-save-result');
        $btn.prop('disabled', true).text('Guardando...');
        $result.text('').removeClass('success error');

        $.post( AcuarioSettings.ajaxurl, {
            action:   'acuario_save_settings',
            nonce:    AcuarioSettings.nonce,
            settings: collectSettings(),
        })
        .done(function(res) {
            if ( res.success ) {
                $result.text('✓ ' + res.data).addClass('success');
            } else {
                $result.text('✗ ' + res.data).addClass('error');
            }
        })
        .fail(function() {
            $result.text('✗ Error de conexión.').addClass('error');
        })
        .always(function() {
            $btn.prop('disabled', false).text('💾 Guardar ajustes');
            setTimeout(function() { $result.text('').removeClass('success error'); }, 4000);
        });
    });

    // ─── Restaurar defaults ───────────────────────
    $('#acuario-reset-settings').on('click', function() {
        if ( ! confirm('¿Restaurar todos los ajustes a los valores por defecto?') ) return;
        $.post( AcuarioSettings.ajaxurl, {
            action:   'acuario_save_settings',
            nonce:    AcuarioSettings.nonce,
            settings: {},
        })
        .done(function() { location.reload(); });
    });

    // ─── Color picker ─────────────────────────────
    $('.acuario-color-picker').wpColorPicker({
        change: function() {
            setTimeout( requestPreview, 100 );
        },
        clear: function() {
            setTimeout( requestPreview, 100 );
        }
    });

    // ─── Enviar email de prueba ───────────────────
    $('#acuario-send-test').on('click', function() {
        var to      = $('#test-email-to').val().trim();
        var $result = $('#acuario-test-result');
        $result.text('').removeClass('success error');

        if ( ! to ) { $result.text('Ingresa un email.').addClass('error'); return; }

        $(this).prop('disabled', true).text('Enviando...');

        $.post( AcuarioSettings.ajaxurl, {
            action:   'acuario_send_test_email',
            nonce:    AcuarioSettings.nonce,
            to:       to,
            settings: collectSettings(),
        })
        .done(function(res) {
            if ( res.success ) {
                $result.text('✓ ' + res.data).addClass('success');
            } else {
                $result.text('✗ ' + res.data).addClass('error');
            }
        })
        .fail(function() {
            $result.text('✗ Error de conexión.').addClass('error');
        })
        .always(function() {
            $('#acuario-send-test').prop('disabled', false).text('Enviar prueba');
        });
    });

    // ─── Init ─────────────────────────────────────
    doPreview();

})(jQuery);
