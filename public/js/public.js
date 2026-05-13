(function($) {
    'use strict';

    var state = {
        type:         '',
        institution:  '',
        date:         '',
        numPeople:    1,
        firstBlock:   '',
        blocksData:   [],
        blocksNeeded: 1,
        name:         '',
        email:        '',
        phone:        '',
        notes:        '',
        currentStep:  1,
    };

    var cal = {
        year:          0,
        month:         0,
        monthCache:    {},
        lastNumPeople: 0,
    };

    var MONTH_NAMES = ['Enero','Febrero','Marzo','Abril','Mayo','Junio',
                       'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

    // ─── UI helpers ───────────────────────────────
    function showStep(n) {
        state.currentStep = n;
        $('.acuario-step').hide();
        $('#acuario-step-' + n).show();
        hideError();
        updateSidebar(n);
        updateFooter(n);
        if (n === 2) initCalendar();
    }

    function updateSidebar(active) {
        $('.acuario-sidebar__step').each(function() {
            var s = parseInt($(this).data('step'));
            $(this).removeClass('acuario-sidebar__step--active acuario-sidebar__step--done');
            if (s === active) {
                $(this).addClass('acuario-sidebar__step--active');
                $(this).find('.acuario-sidebar__num').text(s);
            } else if (s < active) {
                $(this).addClass('acuario-sidebar__step--done');
                $(this).find('.acuario-sidebar__num').html('');
            } else {
                $(this).find('.acuario-sidebar__num').text(s);
            }
        });
    }

    function updateFooter(n) {
        var $back   = $('#acuario-btn-back');
        var $next   = $('#acuario-btn-next');
        var $submit = $('#acuario-btn-submit');
        var $footer = $('#acuario-footer');

        $back.toggle(n > 1);
        $submit.hide();
        $next.show();

        if (n === 4) {
            $next.hide();
            $submit.show();
        }
        if (n === 1) {
            $next.prop('disabled', !state.type);
        }
        if (n === 2) {
            $next.prop('disabled', !state.firstBlock);
        }
        if (n === 3 || n === 4) {
            $next.prop('disabled', false);
        }

        // Hide footer on success
        $footer.toggle(n !== 99);
    }

    function showLoading() {
        $('.acuario-content__body').hide();
        $('#acuario-loading').show();
        $('#acuario-footer').hide();
    }

    function hideLoading() {
        $('#acuario-loading').hide();
        $('#acuario-footer').show();
        showStep(state.currentStep);
    }

    function showError(msg) {
        $('#acuario-error-msg').text(msg);
        $('#acuario-suggestions').html('');
        $('#acuario-error-box').show();
    }

    function showErrorWithSuggestions(msg, suggestions) {
        $('#acuario-error-msg').text(msg);
        var $sug = $('#acuario-suggestions');
        $sug.html('');
        if (suggestions && suggestions.length) {
            var html = '<div class="acuario-suggestions"><p>Fechas alternativas disponibles:</p>';
            suggestions.forEach(function(s) {
                var d     = new Date(s.date + 'T00:00:00');
                var label = d.toLocaleDateString('es-CL', {weekday:'long', day:'numeric', month:'long'});
                html += '<button class="acuario-suggestion-btn" data-date="' + s.date +
                        '" data-block="' + s.start + '">' + label + ' · desde ' + s.start + '</button>';
            });
            html += '</div>';
            $sug.html(html);
        }
        $('#acuario-error-box').show();
    }

    function hideError() {
        $('#acuario-error-box').hide();
        $('#acuario-suggestions').html('');
    }

    function formatDate(dateStr) {
        var d = new Date(dateStr + 'T00:00:00');
        return d.toLocaleDateString('es-CL', {weekday:'long', day:'numeric', month:'long', year:'numeric'});
    }

    function typeLabel(t) {
        return {individual:'Individual', familiar:'Familiar', grupal:'Grupal'}[t] || t;
    }

    function escHtml(str) { return $('<div>').text(str).html(); }
    function pad2(n)      { return String(n).padStart(2, '0'); }

    // ─── PASO 1 ───────────────────────────────────
    $('input[name="booking_type"]').on('change', function() {
        state.type = $(this).val();
        $('#acuario-btn-next').prop('disabled', false);
        if (state.type === 'grupal') {
            $('#acuario-institution-wrap').show();
        } else {
            $('#acuario-institution-wrap').hide();
            state.institution = '';
        }
    });

    // ─── NAV BUTTONS ──────────────────────────────
    $('#acuario-btn-back').on('click', function() {
        if (state.currentStep > 1) showStep(state.currentStep - 1);
    });

    $('#acuario-btn-next').on('click', function() {
        var n = state.currentStep;

        if (n === 1) {
            if (!state.type) { showError('Selecciona un tipo de visita.'); return; }
            state.institution = $('#acuario-institution').val().trim();
            if (state.type === 'grupal' && !state.institution) {
                showError('El nombre de la institución es obligatorio para reservas grupales.');
                return;
            }
            showStep(2);

        } else if (n === 2) {
            if (!state.firstBlock) { showError('Selecciona un bloque horario.'); return; }
            showStep(3);

        } else if (n === 3) {
            state.name  = $('#acuario-name').val().trim();
            state.email = $('#acuario-email').val().trim();
            state.phone = $('#acuario-phone').val().trim();
            state.notes = $('#acuario-notes').val().trim();

            if (!state.name)  { showError('El nombre es obligatorio.'); return; }
            if (!state.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(state.email)) {
                showError('Ingresa un email válido.'); return;
            }
            if (!state.phone) { showError('El teléfono es obligatorio.'); return; }
            if (!/^\+?[\d\s\-()+]{7,20}$/.test(state.phone)) {
                showError('Ingresa un teléfono válido (solo números, +, -, espacios y paréntesis).');
                return;
            }

            renderSummary();
            showStep(4);
        }
    });

    // ─── PASO 2: Calendario ───────────────────────
    function initCalendar() {
        if (cal.year === 0) {
            var now  = new Date();
            cal.year  = now.getFullYear();
            cal.month = now.getMonth() + 1;
        }
        renderCalendar();
    }

    function loadMonthAndRender() {
        var key       = cal.year + '-' + cal.month;
        var numPeople = parseInt($('#acuario-num-people').val(), 10) || 1;

        if (cal.lastNumPeople !== numPeople) {
            cal.monthCache    = {};
            cal.lastNumPeople = numPeople;
        }

        if (cal.monthCache[key]) {
            renderCalendarDays(cal.monthCache[key]);
            return;
        }

        $('#acuario-cal-loading').show();
        $('#acuario-cal-grid').css('opacity', '0.4');

        $.post(AcuarioBooking.ajaxurl, {
            action:     'acuario_month_availability',
            nonce:      AcuarioBooking.nonce,
            year:       cal.year,
            month:      cal.month,
            num_people: numPeople,
        })
        .done(function(res) {
            $('#acuario-cal-loading').hide();
            $('#acuario-cal-grid').css('opacity', '1');
            if (res.success) {
                cal.monthCache[key] = res.data;
                renderCalendarDays(res.data);
            }
        })
        .fail(function() {
            $('#acuario-cal-loading').hide();
            $('#acuario-cal-grid').css('opacity', '1');
        });
    }

    function renderCalendar() {
        $('#acuario-cal-label').text(MONTH_NAMES[cal.month - 1] + ' ' + cal.year);
        renderCalendarDays({});
        loadMonthAndRender();
    }

    function renderCalendarDays(availability) {
        var grid = document.getElementById('acuario-cal-grid');
        var firstDow = new Date(cal.year, cal.month - 1, 1).getDay();
        firstDow = (firstDow === 0) ? 6 : firstDow - 1;
        var daysInMonth = new Date(cal.year, cal.month, 0).getDate();
        var html = '';

        for (var i = 0; i < firstDow; i++) {
            html += '<div class="acuario-cal__cell acuario-cal__cell--empty"></div>';
        }
        for (var d = 1; d <= daysInMonth; d++) {
            var dateStr    = cal.year + '-' + pad2(cal.month) + '-' + pad2(d);
            var status     = availability[dateStr] || 'loading';
            var isSelected = (dateStr === state.date);
            var cls        = 'acuario-cal__cell acuario-cal__cell--' + status + (isSelected ? ' acuario-cal__cell--selected' : '');
            var clickable  = (status === 'available' || status === 'limited');
            html += '<div class="' + cls + '"' + (clickable ? ' data-date="' + dateStr + '"' : '') + '>' +
                    '<span class="acuario-cal__day">' + d + '</span>' +
                    '</div>';
        }
        grid.innerHTML = html;

        $(grid).off('click').on('click', '.acuario-cal__cell[data-date]', function() {
            selectDate($(this).data('date'));
        });
    }

    function selectDate(dateStr) {
        state.date       = dateStr;
        state.firstBlock = '';
        $('#acuario-btn-next').prop('disabled', true);
        hideError();

        $('.acuario-cal__cell').removeClass('acuario-cal__cell--selected');
        $('.acuario-cal__cell[data-date="' + dateStr + '"]').addClass('acuario-cal__cell--selected');

        state.numPeople = parseInt($('#acuario-num-people').val(), 10) || 1;
        $('#acuario-blocks-wrap').hide();
        $('#acuario-blocks-grid').html('');

        var $body = $('#acuario-step-2');
        $body.css('opacity', '0.6');

        $.post(AcuarioBooking.ajaxurl, {
            action:     'acuario_check_availability',
            nonce:      AcuarioBooking.nonce,
            date:       dateStr,
            num_people: state.numPeople,
        })
        .done(function(res) {
            $body.css('opacity', '1');
            if (!res.success) { showError(res.data); return; }
            renderBlocks(res.data.blocks, res.data.blocks_needed, dateStr);
        })
        .fail(function() {
            $body.css('opacity', '1');
            showError('Error de conexión. Por favor intenta nuevamente.');
        });
    }

    function renderBlocks(blocks, blocksNeeded, dateStr) {
        state.blocksData   = blocks;
        state.blocksNeeded = blocksNeeded;

        $('#acuario-blocks-title').text(formatDate(dateStr) + ' — Selecciona un bloque de inicio:');

        if (blocksNeeded > 1) {
            $('#acuario-block-notice')
                .html('Tu grupo de <strong>' + state.numPeople + ' personas</strong> necesita <strong>al menos ' +
                      blocksNeeded + ' bloques consecutivos</strong>. Al elegir uno, se reservarán los bloques necesarios.')
                .show();
        } else {
            $('#acuario-block-notice').hide();
        }

        var html = '';
        blocks.forEach(function(b) {
            var cls = 'acuario-block';
            var spotsHtml = '';
            if (b.full) {
                cls += ' acuario-block--full';
                spotsHtml = '<div class="acuario-block__label">Sin cupo</div>';
            } else if (!b.valid_start) {
                cls += ' acuario-block--invalid';
                spotsHtml = '<div class="acuario-block__spots">' + b.available + ' disp.</div>';
            } else if (b.available >= AcuarioBooking.max_block) {
                cls += ' acuario-block--available';
                spotsHtml = '<div class="acuario-block__spots">' + b.available + ' disp.</div>';
            } else {
                cls += ' acuario-block--partial';
                spotsHtml = '<div class="acuario-block__spots">' + b.available + ' disp.</div>';
            }
            var clickable = !b.full && b.valid_start;
            html += '<div class="' + cls + '" data-start="' + b.start + '"' +
                    (clickable ? ' data-clickable="1"' : '') + '>' +
                    '<div class="acuario-block__time">' + b.start + '–' + b.end + '</div>' +
                    spotsHtml + '</div>';
        });

        $('#acuario-blocks-grid').html(html);
        $('#acuario-blocks-wrap').show();

        $('#acuario-blocks-grid').off('click').on('click', '.acuario-block[data-clickable]', function() {
            $('.acuario-block')
                .removeClass('acuario-block--selected acuario-block--selected-mid acuario-block--selected-last');

            var startTime = $(this).data('start');
            state.firstBlock = startTime;

            var clickedIdx = -1;
            for (var j = 0; j < state.blocksData.length; j++) {
                if (state.blocksData[j].start === startTime) { clickedIdx = j; break; }
            }

            // Usar el nº real de bloques para este punto de inicio (puede ser mayor que el
            // mínimo teórico si algún bloque está parcialmente ocupado)
            var blocksToHighlight = (state.blocksData[clickedIdx] && state.blocksData[clickedIdx].actual_blocks)
                ? state.blocksData[clickedIdx].actual_blocks
                : state.blocksNeeded;

            for (var i = 0; i < blocksToHighlight; i++) {
                var blockTime = state.blocksData[clickedIdx + i].start;
                var $target   = $('#acuario-blocks-grid .acuario-block[data-start="' + blockTime + '"]');
                if (i === 0) {
                    $target.addClass('acuario-block--selected');
                } else if (i === blocksToHighlight - 1) {
                    $target.addClass('acuario-block--selected-last');
                } else {
                    $target.addClass('acuario-block--selected-mid');
                }
            }

            $('#acuario-btn-next').prop('disabled', false);
            hideError();
        });
    }

    $('#acuario-cal-prev').on('click', function() {
        cal.month--;
        if (cal.month < 1)  { cal.month = 12; cal.year--; }
        state.date = ''; state.firstBlock = '';
        $('#acuario-btn-next').prop('disabled', true);
        $('#acuario-blocks-wrap').hide();
        renderCalendar();
    });

    $('#acuario-cal-next').on('click', function() {
        cal.month++;
        if (cal.month > 12) { cal.month = 1; cal.year++; }
        state.date = ''; state.firstBlock = '';
        $('#acuario-btn-next').prop('disabled', true);
        $('#acuario-blocks-wrap').hide();
        renderCalendar();
    });

    $('#acuario-num-people').on('change', function() {
        cal.monthCache = {};
        state.date = ''; state.firstBlock = '';
        $('#acuario-btn-next').prop('disabled', true);
        $('#acuario-blocks-wrap').hide();
        if (cal.year > 0) renderCalendar();
    });

    $(document).on('click', '.acuario-suggestion-btn', function() {
        var date  = $(this).data('date');
        var parts = date.split('-');
        cal.year  = parseInt(parts[0]);
        cal.month = parseInt(parts[1]);
        state.date = ''; state.firstBlock = '';
        $('#acuario-btn-next').prop('disabled', true);
        $('#acuario-blocks-wrap').hide();
        hideError();
        showStep(2);
        setTimeout(function() {
            renderCalendar();
            setTimeout(function() { selectDate(date); }, 700);
        }, 100);
    });

    // ─── PASO 4: Resumen ──────────────────────────
    function renderSummary() {
        var allBlocks  = state.blocksData;
        var startIdx   = allBlocks.findIndex(function(b) { return b.start === state.firstBlock; });
        var actualCount = (allBlocks[startIdx] && allBlocks[startIdx].actual_blocks)
            ? allBlocks[startIdx].actual_blocks
            : state.blocksNeeded;
        var selectedBlocks = allBlocks.slice(startIdx, startIdx + actualCount);

        var blocksHtml = '<div class="acuario-summary__blocks"><h4>Bloques reservados:</h4>';
        var remaining  = state.numPeople;
        selectedBlocks.forEach(function(b) {
            // Distribución flexible: usar lo disponible en cada bloque, no siempre max_block
            var inBlock = Math.min(remaining, b.available > 0 ? Math.min(b.available, AcuarioBooking.max_block) : AcuarioBooking.max_block);
            remaining  -= inBlock;
            blocksHtml += '<span class="acuario-block-pill">' + b.start + ' – ' + b.end +
                          ' <small>(' + inBlock + ' personas)</small></span>';
        });
        blocksHtml += '</div>';

        var html = '<table>';
        html += '<tr><th>Tipo</th><td>' + typeLabel(state.type) + '</td></tr>';
        if (state.institution) html += '<tr><th>Institución</th><td>' + escHtml(state.institution) + '</td></tr>';
        html +=
            '<tr><th>Fecha</th><td>'       + formatDate(state.date)   + '</td></tr>' +
            '<tr><th>Personas</th><td>'    + state.numPeople          + '</td></tr>' +
            '<tr><th>Responsable</th><td>' + escHtml(state.name)      + '</td></tr>' +
            '<tr><th>Email</th><td>'       + escHtml(state.email)     + '</td></tr>' +
            '<tr><th>Teléfono</th><td>'    + escHtml(state.phone)     + '</td></tr>';
        if (state.notes) html += '<tr><th>Notas</th><td>' + escHtml(state.notes) + '</td></tr>';
        html += '</table>' + blocksHtml;
        $('#acuario-summary').html(html);
    }

    // ─── SUBMIT ───────────────────────────────────
    $('#acuario-btn-submit').on('click', function() {
        hideError();
        showLoading();
        $(this).prop('disabled', true);

        $.post(AcuarioBooking.ajaxurl, {
            action:         'acuario_submit_booking',
            nonce:          AcuarioBooking.nonce,
            type:           state.type,
            contact_name:   state.name,
            contact_email:  state.email,
            contact_phone:  state.phone,
            institution:    state.institution,
            num_people:     state.numPeople,
            booking_date:   state.date,
            first_block:    state.firstBlock,
            notes:          state.notes,
        })
        .done(function(res) {
            $('#acuario-loading').hide();
            if (res.success) {
                showSuccess(res.data);
            } else {
                $('#acuario-btn-submit').prop('disabled', false);
                showStep(4);
                if (res.data && res.data.suggest_date) {
                    showErrorWithSuggestions(res.data.message, res.data.suggestions);
                } else {
                    showError(res.data && res.data.message ? res.data.message : 'Error al procesar la reserva.');
                }
            }
        })
        .fail(function() {
            $('#acuario-loading').hide();
            $('#acuario-btn-submit').prop('disabled', false);
            showStep(4);
            showError('Error de conexión. Por favor intenta nuevamente.');
        });
    });

    function showSuccess(data) {
        $('.acuario-content__body').hide();
        $('#acuario-footer').hide();
        // Mark all sidebar steps as done
        $('.acuario-sidebar__step').addClass('acuario-sidebar__step--done')
            .removeClass('acuario-sidebar__step--active');
        var blocksHtml = '<p><strong>Bloques asignados:</strong></p>';
        (data.blocks || []).forEach(function(b) {
            blocksHtml += '<span class="acuario-block-pill">' +
                b.start.slice(0,5) + ' – ' + b.end.slice(0,5) +
                ' (' + b.capacity_used + ' personas)</span> ';
        });
        $('#acuario-success-ref').text(data.ref);
        $('#acuario-success-blocks').html(blocksHtml);
        $('#acuario-success').show();
    }

    // Init
    updateSidebar(1);
    updateFooter(1);

})(jQuery);
