<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="acuario-booking-wrap" id="acuario-booking-form">
<div class="acuario-layout">

    <!-- ── Sidebar de pasos ── -->
    <aside class="acuario-sidebar" id="acuario-sidebar">
        <div class="acuario-sidebar__step acuario-sidebar__step--active" data-step="1">
            <div class="acuario-sidebar__num">1</div>
            <div class="acuario-sidebar__label">Tipo de visita</div>
        </div>
        <div class="acuario-sidebar__step" data-step="2">
            <div class="acuario-sidebar__num">2</div>
            <div class="acuario-sidebar__label">Fecha y hora</div>
        </div>
        <div class="acuario-sidebar__step" data-step="3">
            <div class="acuario-sidebar__num">3</div>
            <div class="acuario-sidebar__label">Tu información</div>
        </div>
        <div class="acuario-sidebar__step" data-step="4">
            <div class="acuario-sidebar__num">4</div>
            <div class="acuario-sidebar__label">Confirmar reserva</div>
        </div>
    </aside>

    <!-- ── Contenido principal ── -->
    <div class="acuario-content">

        <!-- PASO 1: Tipo de visita -->
        <div class="acuario-content__body acuario-step" id="acuario-step-1">
            <h2 class="acuario-step-title">Selección de la visita</h2>
            <p class="acuario-step-subtitle">Elige el tipo de visita que deseas reservar</p>

            <div class="acuario-type-grid">

                <!-- Individual -->
                <label class="acuario-type-card">
                    <input type="radio" name="booking_type" value="individual">
                    <div class="acuario-type-card__inner">
                        <div class="acuario-type-card__scene">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 130" preserveAspectRatio="xMidYMid slice">
                                <defs>
                                    <linearGradient id="acuario-g-ind" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#b2ebf2"/>
                                        <stop offset="100%" stop-color="#4dd0e1"/>
                                    </linearGradient>
                                </defs>
                                <rect width="200" height="130" fill="url(#acuario-g-ind)"/>
                                <!-- Rayos de luz -->
                                <path d="M80 0 L50 130" stroke="#fff" stroke-width="12" opacity="0.07"/>
                                <path d="M130 0 L95 130" stroke="#fff" stroke-width="18" opacity="0.05"/>
                                <path d="M170 0 L145 130" stroke="#fff" stroke-width="10" opacity="0.06"/>
                                <!-- Fondo marino -->
                                <path d="M0 108 Q50 98 100 108 Q150 118 200 108 L200 130 L0 130Z" fill="#26a69a" opacity="0.45"/>
                                <!-- Alga izquierda -->
                                <path d="M22 118 Q15 103 22 88 Q29 73 22 58" stroke="#43a047" stroke-width="3.5" stroke-linecap="round" fill="none"/>
                                <path d="M28 120 Q35 107 28 94" stroke="#66bb6a" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                                <!-- Coral derecha -->
                                <path d="M178 116 L178 98 M178 98 L172 86 M178 98 L185 83 M178 98 L186 95" stroke="#ff7043" stroke-width="3" stroke-linecap="round" fill="none"/>
                                <!-- Pez clownfish -->
                                <ellipse cx="105" cy="65" rx="30" ry="18" fill="#ff7043"/>
                                <path d="M75 65 L61 50 L61 80Z" fill="#e64a19"/>
                                <!-- Rayas blancas -->
                                <path d="M100 47 Q102 65 100 83" stroke="#fff" stroke-width="5.5" stroke-linecap="round" fill="none"/>
                                <path d="M118 49 Q120 65 118 81" stroke="#fff" stroke-width="4" stroke-linecap="round" fill="none"/>
                                <!-- Aleta dorsal -->
                                <path d="M93 47 Q102 35 115 46" stroke="#e64a19" stroke-width="4" stroke-linecap="round" fill="none"/>
                                <!-- Aleta ventral -->
                                <path d="M93 83 Q102 94 115 84" stroke="#e64a19" stroke-width="3.5" stroke-linecap="round" fill="none"/>
                                <!-- Ojo -->
                                <circle cx="128" cy="59" r="5.5" fill="#fff"/>
                                <circle cx="129" cy="59" r="2.8" fill="#1a1a2e"/>
                                <circle cx="130" cy="58" r="1.1" fill="#fff"/>
                                <!-- Burbujas -->
                                <circle cx="148" cy="38" r="4.5" fill="none" stroke="#fff" stroke-width="1.8" opacity="0.65"/>
                                <circle cx="158" cy="24" r="3" fill="none" stroke="#fff" stroke-width="1.5" opacity="0.55"/>
                                <circle cx="143" cy="16" r="2" fill="none" stroke="#fff" stroke-width="1.5" opacity="0.45"/>
                            </svg>
                        </div>
                        <div class="acuario-type-card__text">
                            <strong>Individual</strong>
                            <span>1 persona</span>
                        </div>
                    </div>
                </label>

                <!-- Familiar -->
                <label class="acuario-type-card">
                    <input type="radio" name="booking_type" value="familiar">
                    <div class="acuario-type-card__inner">
                        <div class="acuario-type-card__scene">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 130" preserveAspectRatio="xMidYMid slice">
                                <defs>
                                    <linearGradient id="acuario-g-fam" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#80deea"/>
                                        <stop offset="100%" stop-color="#26c6da"/>
                                    </linearGradient>
                                </defs>
                                <rect width="200" height="130" fill="url(#acuario-g-fam)"/>
                                <path d="M70 0 L42 130" stroke="#fff" stroke-width="14" opacity="0.07"/>
                                <path d="M115 0 L82 130" stroke="#fff" stroke-width="10" opacity="0.05"/>
                                <!-- Fondo -->
                                <path d="M0 110 Q50 100 100 110 Q150 120 200 110 L200 130 L0 130Z" fill="#00897b" opacity="0.4"/>
                                <!-- Plantas -->
                                <path d="M18 118 Q11 103 18 88 Q25 73 18 58" stroke="#43a047" stroke-width="3.5" stroke-linecap="round" fill="none"/>
                                <path d="M178 116 Q171 103 178 90 Q185 77 178 64" stroke="#43a047" stroke-width="3" stroke-linecap="round" fill="none"/>
                                <!-- Pez grande (adulto) -->
                                <ellipse cx="100" cy="50" rx="30" ry="17" fill="#0d9488"/>
                                <path d="M70 50 L55 38 L55 62Z" fill="#0a7a71"/>
                                <path d="M83 33 Q97 22 114 32" stroke="#0a7a71" stroke-width="3.5" stroke-linecap="round" fill="none"/>
                                <circle cx="122" cy="44" r="5" fill="#fff"/>
                                <circle cx="123" cy="44" r="2.4" fill="#1a1a2e"/>
                                <circle cx="124" cy="43" r="0.9" fill="#fff"/>
                                <!-- Pez mediano -->
                                <ellipse cx="72" cy="88" rx="21" ry="12" fill="#26c6da"/>
                                <path d="M51 88 L40 79 L40 97Z" fill="#1ab3c6"/>
                                <circle cx="89" cy="83" r="3.8" fill="#fff"/>
                                <circle cx="90" cy="83" r="1.8" fill="#1a1a2e"/>
                                <!-- Pez pequeño -->
                                <ellipse cx="140" cy="94" rx="15" ry="9" fill="#ff8a65"/>
                                <path d="M125 94 L116 87 L116 101Z" fill="#f07043"/>
                                <circle cx="152" cy="91" r="3" fill="#fff"/>
                                <circle cx="153" cy="91" r="1.4" fill="#1a1a2e"/>
                                <!-- Burbujas -->
                                <circle cx="162" cy="30" r="4.5" fill="none" stroke="#fff" stroke-width="1.8" opacity="0.6"/>
                                <circle cx="170" cy="17" r="3" fill="none" stroke="#fff" stroke-width="1.5" opacity="0.5"/>
                                <circle cx="155" cy="10" r="2" fill="none" stroke="#fff" stroke-width="1.5" opacity="0.45"/>
                            </svg>
                        </div>
                        <div class="acuario-type-card__text">
                            <strong>Familiar</strong>
                            <span>Hasta 10 personas</span>
                        </div>
                    </div>
                </label>

                <!-- Grupal -->
                <label class="acuario-type-card">
                    <input type="radio" name="booking_type" value="grupal">
                    <div class="acuario-type-card__inner">
                        <div class="acuario-type-card__scene">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 130" preserveAspectRatio="xMidYMid slice">
                                <defs>
                                    <linearGradient id="acuario-g-grp" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#4dd0e1"/>
                                        <stop offset="100%" stop-color="#00acc1"/>
                                    </linearGradient>
                                </defs>
                                <rect width="200" height="130" fill="url(#acuario-g-grp)"/>
                                <path d="M55 0 L28 130" stroke="#fff" stroke-width="10" opacity="0.07"/>
                                <path d="M100 0 L68 130" stroke="#fff" stroke-width="16" opacity="0.05"/>
                                <path d="M155 0 L128 130" stroke="#fff" stroke-width="10" opacity="0.06"/>
                                <!-- Fondo -->
                                <path d="M0 112 Q50 102 100 112 Q150 122 200 112 L200 130 L0 130Z" fill="#00796b" opacity="0.4"/>
                                <!-- Cardumen fila 1 (arriba, derecha) -->
                                <ellipse cx="158" cy="24" rx="13" ry="7.5" fill="#0d9488" opacity="0.95"/>
                                <path d="M145 24 L137 18 L137 30Z" fill="#0d9488"/>
                                <circle cx="167" cy="21" r="2.4" fill="#fff"/><circle cx="167.5" cy="21" r="1.1" fill="#1a1a2e"/>
                                <ellipse cx="130" cy="33" rx="12" ry="7" fill="#0d9488" opacity="0.85"/>
                                <path d="M118 33 L111 27 L111 39Z" fill="#0d9488" opacity="0.85"/>
                                <circle cx="139" cy="30" r="2.2" fill="#fff"/><circle cx="139.5" cy="30" r="1" fill="#1a1a2e"/>
                                <ellipse cx="174" cy="39" rx="11" ry="6.5" fill="#26c6da" opacity="0.9"/>
                                <path d="M163 39 L157 34 L157 44Z" fill="#26c6da" opacity="0.9"/>
                                <circle cx="182" cy="37" r="2" fill="#fff"/><circle cx="182.5" cy="37" r="0.9" fill="#1a1a2e"/>
                                <!-- Fila 2 (medio) -->
                                <ellipse cx="90" cy="53" rx="15" ry="8.5" fill="#0d9488"/>
                                <path d="M75 53 L67 46 L67 60Z" fill="#0d9488"/>
                                <circle cx="102" cy="49" r="2.6" fill="#fff"/><circle cx="102.5" cy="49" r="1.2" fill="#1a1a2e"/>
                                <ellipse cx="122" cy="62" rx="14" ry="8" fill="#26c6da" opacity="0.9"/>
                                <path d="M108 62 L101 56 L101 68Z" fill="#26c6da" opacity="0.9"/>
                                <circle cx="133" cy="59" r="2.4" fill="#fff"/><circle cx="133.5" cy="59" r="1.1" fill="#1a1a2e"/>
                                <ellipse cx="156" cy="67" rx="13" ry="7.5" fill="#0d9488" opacity="0.8"/>
                                <path d="M143 67 L136 61 L136 73Z" fill="#0d9488" opacity="0.8"/>
                                <circle cx="166" cy="64" r="2.2" fill="#fff"/><circle cx="166.5" cy="64" r="1" fill="#1a1a2e"/>
                                <!-- Fila 3 (abajo) -->
                                <ellipse cx="75" cy="85" rx="14" ry="8" fill="#0f766e" opacity="0.85"/>
                                <path d="M61 85 L53 79 L53 91Z" fill="#0f766e" opacity="0.85"/>
                                <circle cx="86" cy="82" r="2.4" fill="#fff"/><circle cx="86.5" cy="82" r="1.1" fill="#1a1a2e"/>
                                <ellipse cx="108" cy="91" rx="13" ry="7.5" fill="#26c6da" opacity="0.75"/>
                                <path d="M95 91 L88 85 L88 97Z" fill="#26c6da" opacity="0.75"/>
                                <circle cx="118" cy="88" r="2.2" fill="#fff"/><circle cx="118.5" cy="88" r="1" fill="#1a1a2e"/>
                                <ellipse cx="140" cy="97" rx="12" ry="7" fill="#0d9488" opacity="0.7"/>
                                <path d="M128 97 L121 91 L121 103Z" fill="#0d9488" opacity="0.7"/>
                                <circle cx="149" cy="94" r="2" fill="#fff"/><circle cx="149.5" cy="94" r="0.9" fill="#1a1a2e"/>
                                <!-- Burbujas izquierda -->
                                <circle cx="38" cy="28" r="5" fill="none" stroke="#fff" stroke-width="1.8" opacity="0.55"/>
                                <circle cx="48" cy="14" r="3" fill="none" stroke="#fff" stroke-width="1.5" opacity="0.45"/>
                                <circle cx="32" cy="10" r="2" fill="none" stroke="#fff" stroke-width="1.5" opacity="0.4"/>
                            </svg>
                        </div>
                        <div class="acuario-type-card__text">
                            <strong>Grupal</strong>
                            <span>Colegios, empresas y más</span>
                        </div>
                    </div>
                </label>

            </div>

            <div class="acuario-institution-box" id="acuario-institution-wrap" style="display:none;">
                <p>Datos de la institución</p>
                <div class="acuario-field">
                    <label for="acuario-institution">Nombre de la institución / empresa</label>
                    <input type="text" id="acuario-institution" placeholder="Ej: Colegio San Pedro, Empresa XYZ">
                </div>
            </div>
        </div>

        <!-- PASO 2: Fecha y personas -->
        <div class="acuario-content__body acuario-step" id="acuario-step-2" style="display:none;">
            <h2 class="acuario-step-title">Fecha y hora</h2>
            <p class="acuario-step-subtitle">Selecciona el día y horario de tu visita</p>

            <p class="acuario-info">El acuario opera <strong>lunes a viernes</strong>, de <strong>9:00 a 17:00 hrs</strong>. Cada bloque horario admite un máximo de 100 personas.</p>

            <div class="acuario-field--people">
                <label for="acuario-num-people">Número de personas:</label>
                <input type="number" id="acuario-num-people" min="1" max="500" value="1">
            </div>

            <div class="acuario-calendar">
                <div class="acuario-cal__header">
                    <button class="acuario-cal__nav" id="acuario-cal-prev">&#8249;</button>
                    <span class="acuario-cal__month-label" id="acuario-cal-label"></span>
                    <button class="acuario-cal__nav" id="acuario-cal-next">&#8250;</button>
                </div>
                <div class="acuario-cal__weekdays">
                    <span>Lu</span><span>Ma</span><span>Mi</span><span>Ju</span><span>Vi</span>
                    <span class="acuario-cal__weekend">Sa</span><span class="acuario-cal__weekend">Do</span>
                </div>
                <div class="acuario-cal__grid" id="acuario-cal-grid"></div>
                <div class="acuario-cal__loading" id="acuario-cal-loading" style="display:none;">
                    <div class="acuario-spinner--sm"></div> Cargando disponibilidad...
                </div>
                <div class="acuario-cal__legend">
                    <span class="acuario-cal__legend-item acuario-cal__legend-item--available">Disponible</span>
                    <span class="acuario-cal__legend-item acuario-cal__legend-item--limited">Cupo limitado</span>
                    <span class="acuario-cal__legend-item acuario-cal__legend-item--full">Sin cupo</span>
                    <span class="acuario-cal__legend-item acuario-cal__legend-item--closed">Cerrado</span>
                </div>
            </div>

            <input type="hidden" id="acuario-date">

            <div id="acuario-blocks-wrap" style="display:none;">
                <p class="acuario-blocks-title" id="acuario-blocks-title"></p>
                <div class="acuario-block-notice" id="acuario-block-notice" style="display:none;"></div>
                <div class="acuario-blocks-grid" id="acuario-blocks-grid"></div>
            </div>
        </div>

        <!-- PASO 3: Datos de contacto -->
        <div class="acuario-content__body acuario-step" id="acuario-step-3" style="display:none;">
            <h2 class="acuario-step-title">Tu información</h2>
            <p class="acuario-step-subtitle">Ingresa los datos del responsable de la reserva</p>

            <div class="acuario-fields-row">
                <div class="acuario-field">
                    <label for="acuario-name">Nombre completo *</label>
                    <input type="text" id="acuario-name" placeholder="Juan Pérez">
                </div>
                <div class="acuario-field">
                    <label for="acuario-email">Email *</label>
                    <input type="email" id="acuario-email" placeholder="juan@ejemplo.com">
                </div>
            </div>
            <div class="acuario-fields-row">
                <div class="acuario-field">
                    <label for="acuario-phone">Teléfono *</label>
                    <input type="tel" id="acuario-phone" placeholder="+56 9 1234 5678">
                </div>
                <div class="acuario-field">
                    <label for="acuario-notes">Notas adicionales</label>
                    <textarea id="acuario-notes" rows="3" placeholder="Necesidades especiales, accesibilidad, etc."></textarea>
                </div>
            </div>
        </div>

        <!-- PASO 4: Resumen -->
        <div class="acuario-content__body acuario-step" id="acuario-step-4" style="display:none;">
            <h2 class="acuario-step-title">Confirma tu reserva</h2>
            <p class="acuario-step-subtitle">Revisa los datos antes de confirmar</p>
            <div class="acuario-summary" id="acuario-summary"></div>
        </div>

        <!-- ÉXITO -->
        <div class="acuario-content__body acuario-step acuario-success" id="acuario-success" style="display:none;">
            <div class="acuario-success__icon">✓</div>
            <h2>¡Reserva confirmada!</h2>
            <p>Te enviamos un email de confirmación con todos los detalles.</p>
            <div class="acuario-success__ref" id="acuario-success-ref"></div>
            <div class="acuario-success__blocks" id="acuario-success-blocks"></div>
        </div>

        <!-- LOADING -->
        <div class="acuario-content__body acuario-loading" id="acuario-loading" style="display:none;">
            <div class="acuario-spinner"></div>
            <p>Procesando...</p>
        </div>

        <!-- Footer con botones de navegación -->
        <div class="acuario-content__footer" id="acuario-footer">
            <button class="acuario-btn acuario-btn--ghost" id="acuario-btn-back" style="display:none;">← Volver</button>
            <div style="margin-left:auto;">
                <div class="acuario-error-box" id="acuario-error-box" style="display:none; margin-bottom:10px;">
                    <p id="acuario-error-msg"></p>
                    <div id="acuario-suggestions"></div>
                </div>
                <button class="acuario-btn acuario-btn--primary" id="acuario-btn-next" disabled>Continuar →</button>
                <button class="acuario-btn acuario-btn--submit" id="acuario-btn-submit" style="display:none;">✓ Confirmar reserva</button>
            </div>
        </div>

    </div><!-- /.acuario-content -->
</div><!-- /.acuario-layout -->
</div><!-- /.acuario-booking-wrap -->
