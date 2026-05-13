(function($) {
    'use strict';

    var MONTH_NAMES = ['Enero','Febrero','Marzo','Abril','Mayo','Junio',
                       'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

    // Click en celda del día
    $(document).on('click', '.acuario-month-cell[data-date]', function() {
        var date  = $(this).data('date');
        var parts = date.split('-');
        var label = parseInt(parts[2]) + ' de ' + MONTH_NAMES[parseInt(parts[1]) - 1] + ' de ' + parts[0];

        // Highlight celda activa
        $('.acuario-month-cell').removeClass('acuario-month-cell--active');
        $(this).addClass('acuario-month-cell--active');

        // Mostrar panel
        var $panel = $('#acuario-day-panel');
        $('#acuario-day-panel-title').text(label);
        $('#acuario-day-panel-body').html('<div class="acuario-day-loading">Cargando...</div>');
        $panel.show();

        // Scroll al panel
        $('html, body').animate({ scrollTop: $panel.offset().top - 40 }, 300);

        // Cargar detalle vía AJAX
        $.post(AcuarioAdmin.ajaxurl, {
            action: 'acuario_day_detail',
            nonce:  AcuarioAdmin.nonce,
            date:   date,
        })
        .done(function(res) {
            if (res.success) {
                $('#acuario-day-panel-body').html(res.data.html);
            } else {
                $('#acuario-day-panel-body').html('<p style="color:#ef4444;">Error al cargar el detalle.</p>');
            }
        })
        .fail(function() {
            $('#acuario-day-panel-body').html('<p style="color:#ef4444;">Error de conexión.</p>');
        });
    });

    // Cerrar panel
    $(document).on('click', '#acuario-day-panel-close', function() {
        $('#acuario-day-panel').hide();
        $('.acuario-month-cell').removeClass('acuario-month-cell--active');
    });

})(jQuery);
