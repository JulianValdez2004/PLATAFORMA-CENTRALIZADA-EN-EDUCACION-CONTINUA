<template>
  <div class="configuracion-section">
    <!-- ============================================================== -->
    <!-- CASO 1: VISTA EXCLUSIVA DE CONFIGURACIÓN PARA MONITOR           -->
    <!-- ============================================================== -->
    <template v-if="authStore.isMonitor">
      <!-- ENCABEZADO DE SECCIÓN MONITOR -->
      <header class="section-header">
        <div class="header-titles">
          <div class="badge-monitor-pill">PANEL OPERATIVO DE MONITOR</div>
          <h1 class="page-title">Mi Configuración y Perfil</h1>
          <p class="page-subtitle">
            Gestione sus datos de contacto institucional, credenciales de seguridad y consulte los módulos operativos autorizados por la administración.
          </p>
        </div>

        <div v-if="tabActiva !== 'credenciales'" class="header-actions">
          <button
            type="button"
            class="btn-primary-action"
            :disabled="guardandoMonitor"
            @click="guardarPerfilMonitor"
            id="btn-guardar-perfil-monitor"
          >
            <span v-if="guardandoMonitor" class="spinner-micro"></span>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
              <polyline points="17 21 17 13 7 13 7 21" />
              <polyline points="7 3 7 8 15 8" />
            </svg>
            <span>{{ guardandoMonitor ? 'Guardando cambios...' : 'Guardar Datos de Perfil' }}</span>
          </button>
        </div>
      </header>

      <!-- ALERTAS Y NOTIFICACIONES MONITOR -->
      <transition name="fade">
        <div v-if="mensajeExitoMonitor" class="alert-box alert-success" role="alert">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
            <polyline points="20 6 9 17 4 12" />
          </svg>
          <span>{{ mensajeExitoMonitor }}</span>
        </div>
      </transition>

      <transition name="fade">
        <div v-if="mensajeErrorMonitor" class="alert-box alert-error" role="alert">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
          </svg>
          <span>{{ mensajeErrorMonitor }}</span>
        </div>
      </transition>

      <!-- PESTAÑAS DEL MONITOR -->
      <div class="config-tabs">
        <button
          type="button"
          class="tab-btn"
          :class="{ active: tabMonitor === 'perfil' }"
          @click="tabMonitor = 'perfil'"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
          <span>Datos Personales y Seguridad</span>
        </button>

        <button
          type="button"
          class="tab-btn"
          :class="{ active: tabMonitor === 'permisos' }"
          @click="tabMonitor = 'permisos'"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect width="18" height="18" x="3" y="3" rx="2" />
            <path d="m9 12 2 2 4-4" />
          </svg>
          <span>Módulos y Permisos Asignados</span>
        </button>
      </div>

      <!-- TAB 1 MONITOR: PERFIL Y SEGURIDAD -->
      <div v-if="tabMonitor === 'perfil'" class="config-grid">
        <!-- FORMULARIO DE ACTUALIZACIÓN -->
        <div class="config-card form-card">
          <div class="card-header">
            <div class="card-title-group">
              <h2 class="card-title">Información de Contacto y Seguridad</h2>
              <p class="card-subtitle">
                Mantenga actualizado su número telefónico de contacto y actualice su clave de acceso institucional.
              </p>
            </div>
          </div>

          <form @submit.prevent="guardarPerfilMonitor" class="config-form">
            <!-- Bloque 1: Teléfono -->
            <div class="form-section-header">
              <span class="sub-heading">Contacto Institucional</span>
            </div>

            <div class="form-group">
              <label class="form-label" for="monitor-tel">
                Número de Teléfono / Celular: <span class="required">*</span>
              </label>
              <input
                id="monitor-tel"
                v-model="formMonitor.telefono"
                type="tel"
                inputmode="numeric"
                class="form-input"
                placeholder="Ej: 3186660002 (Solo números)"
                maxlength="15"
                required
              />
              <span class="field-hint">Utilizado para coordinaciones operativas de Educación Continua Palmira.</span>
            </div>

            <div class="divider-line"></div>

            <!-- Bloque 2: Cambio de Contraseña -->
            <div class="form-section-header">
              <span class="sub-heading">Cambio de Contraseña (Opcional)</span>
              <p class="section-hint-text">Complete estos campos únicamente si desea cambiar su clave de acceso actual.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="monitor-pass-act">
                Contraseña Actual:
              </label>
              <div class="password-input-wrap">
                <input
                  id="monitor-pass-act"
                  v-model="formMonitor.password_actual"
                  :type="verPassMonitor.actual ? 'text' : 'password'"
                  autocomplete="current-password"
                  class="form-input has-eye-btn"
                  placeholder="Ingrese su contraseña actual para verificar su identidad"
                />
                <button
                  type="button"
                  class="btn-toggle-eye"
                  @click="verPassMonitor.actual = !verPassMonitor.actual"
                  :title="verPassMonitor.actual ? 'Ocultar contraseña' : 'Ver contraseña'"
                >
                  <svg v-if="verPassMonitor.actual" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                    <line x1="1" y1="1" x2="23" y2="23" />
                  </svg>
                  <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                </button>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-6">
                <label class="form-label" for="monitor-pass-new">
                  Nueva Contraseña:
                </label>
                <div class="password-input-wrap">
                  <input
                    id="monitor-pass-new"
                    v-model="formMonitor.password_nuevo"
                    :type="verPassMonitor.nueva ? 'text' : 'password'"
                    autocomplete="new-password"
                    class="form-input has-eye-btn"
                    placeholder="Ej: Univalle2026*"
                  />
                  <button
                    type="button"
                    class="btn-toggle-eye"
                    @click="verPassMonitor.nueva = !verPassMonitor.nueva"
                    :title="verPassMonitor.nueva ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="verPassMonitor.nueva" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
                <div v-if="formMonitor.password_nuevo" class="pass-rules-list">
                  <span
                    v-for="regla in evaluarReglasPassword(formMonitor.password_nuevo)"
                    :key="regla.key"
                    :class="['pass-rule-item', regla.ok ? 'ok' : 'err']"
                  >
                    {{ regla.ok ? '✓' : '✕' }} {{ regla.label }}
                  </span>
                </div>
                <span v-else class="field-hint">Mínimo 8 caracteres, 1 mayúscula, 1 número y 1 carácter especial (ej. @, #, *, !).</span>
              </div>

              <div class="form-group col-6">
                <label class="form-label" for="monitor-pass-conf">
                  Repetir Nueva Contraseña:
                </label>
                <div class="password-input-wrap">
                  <input
                    id="monitor-pass-conf"
                    v-model="formMonitor.password_confirmacion"
                    :type="verPassMonitor.conf ? 'text' : 'password'"
                    autocomplete="new-password"
                    class="form-input has-eye-btn"
                    placeholder="Repita la nueva contraseña"
                  />
                  <button
                    type="button"
                    class="btn-toggle-eye"
                    @click="verPassMonitor.conf = !verPassMonitor.conf"
                    :title="verPassMonitor.conf ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="verPassMonitor.conf" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
                <span v-if="estadoPassMonitor === 'coincide'" class="match-hint match-ok">✓ Las contraseñas coinciden</span>
                <span v-else-if="estadoPassMonitor === 'no_coincide'" class="match-hint match-err">✕ Las contraseñas no coinciden</span>
              </div>
            </div>

            <div class="form-actions-footer">
              <button
                type="submit"
                class="btn-primary-action"
                :disabled="guardandoMonitor"
              >
                <span v-if="guardandoMonitor" class="spinner-micro"></span>
                <span>{{ guardandoMonitor ? 'Guardando...' : 'Actualizar mis datos' }}</span>
              </button>
            </div>
          </form>
        </div>

        <!-- TARJETA RESUMEN DEL MONITOR -->
        <div class="config-card preview-card">
          <div class="card-header">
            <h2 class="card-title">Ficha de Identidad Institucional</h2>
          </div>

          <div class="monitor-profile-summary">
            <div class="monitor-avatar-box">
              <div class="monitor-avatar-circle">
                {{ obtenerIniciales(nombreMonitor) }}
              </div>
              <div class="monitor-identity-text">
                <strong class="monitor-full-name">{{ nombreMonitor }}</strong>
                <span class="monitor-role-tag">MONITOR DE APOYO OPERATIVO</span>
                <span class="monitor-email-tag">{{ correoMonitor }}</span>
              </div>
            </div>

            <div class="monitor-academic-details">
              <div class="detail-row">
                <span class="detail-lbl">Estado de cuenta:</span>
                <span class="status-badge-active">Activo en Plataforma</span>
              </div>

              <div class="detail-row">
                <span class="detail-lbl">Condición institucional:</span>
                <strong class="detail-val">{{ esEstudianteMonitor ? 'Estudiante Regular Univalle' : 'Apoyo Externo' }}</strong>
              </div>

              <template v-if="esEstudianteMonitor">
                <div class="detail-row">
                  <span class="detail-lbl">Carrera / Programa:</span>
                  <strong class="detail-val">{{ carreraMonitor }}</strong>
                </div>

                <div class="detail-row">
                  <span class="detail-lbl">Código estudiantil:</span>
                  <strong class="detail-val">{{ codigoEstudianteMonitor }}</strong>
                </div>

                <div class="detail-row">
                  <span class="detail-lbl">Semestre actual:</span>
                  <strong class="detail-val">{{ semestreMonitor }}° Semestre</strong>
                </div>
              </template>

              <div class="detail-row">
                <span class="detail-lbl">Sede:</span>
                <strong class="detail-val">Seccional Palmira</strong>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 2 MONITOR: PERMISOS ASIGNADOS -->
      <div v-else-if="tabMonitor === 'permisos'" class="permisos-monitor-view">
        <div class="config-card">
          <div class="card-header">
            <div class="card-title-group">
              <h2 class="card-title">Matriz de Acceso a Módulos Asignados</h2>
              <p class="card-subtitle">
                Los siguientes módulos operativos han sido configurados para su cuenta por la Coordinación de Educación Continua.
              </p>
            </div>
          </div>

          <div class="monitor-modules-grid">
            <div
              v-for="mod in catalogoModulos"
              :key="mod.id"
              class="module-card-status"
              :class="{ 'module-enabled': tieneAccesoModulo(mod.id), 'module-disabled': !tieneAccesoModulo(mod.id) }"
            >
              <div class="mod-status-icon">
                <svg v-if="tieneAccesoModulo(mod.id)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <polyline points="20 6 9 17 4 12" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
              </div>

              <div class="mod-status-content">
                <div class="mod-header-line">
                  <strong class="mod-title">{{ mod.nombre }}</strong>
                  <span
                    class="mod-badge"
                    :class="tieneAccesoModulo(mod.id) ? 'badge-green' : 'badge-gray'"
                  >
                    {{ tieneAccesoModulo(mod.id) ? 'Habilitado' : 'Restringido' }}
                  </span>
                </div>
                <p class="mod-desc">{{ mod.descripcion }}</p>
              </div>
            </div>
          </div>

          <div class="permissions-notice-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="notice-icon">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="16" x2="12" y2="12" />
              <line x1="12" y1="8" x2="12.01" y2="8" />
            </svg>
            <p class="notice-text">
              La asignación y modificación de permisos sobre los módulos es gestionada exclusivamente por los usuarios con rol de <strong>Administrador</strong>. Si requiere acceso a un módulo restringido para el cumplimiento de sus actividades, solicítelo a la Coordinación del programa.
            </p>
          </div>
        </div>
      </div>
    </template>

    <!-- ============================================================== -->
    <!-- CASO 2: VISTA INSTITUCIONAL DE ADMINISTRADOR                    -->
    <!-- ============================================================== -->
    <template v-else>
      <!-- ENCABEZADO DE SECCIÓN ADMIN -->
      <header class="section-header">
        <div class="header-titles">
          <h1 class="page-title">Configuración del Sistema</h1>
          <p class="page-subtitle">
            Administre los canales de ayuda y soporte institucional, enlaces de contacto y parámetros globales de la plataforma.
          </p>
        </div>

        <div v-if="tabActiva !== 'credenciales'" class="header-actions">
          <button
            type="button"
            class="btn-primary-action"
            :disabled="guardando"
            @click="guardarCambios"
            id="btn-guardar-configuracion"
          >
            <span v-if="guardando" class="spinner-micro"></span>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
              <polyline points="17 21 17 13 7 13 7 21" />
              <polyline points="7 3 7 8 15 8" />
            </svg>
            <span>{{ guardando ? 'Guardando cambios...' : 'Guardar Configuración' }}</span>
          </button>
        </div>
      </header>

      <!-- ALERTAS Y NOTIFICACIONES ADMIN -->
      <transition name="fade">
        <div v-if="mensajeExito" class="alert-box alert-success" role="alert">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
            <polyline points="20 6 9 17 4 12" />
          </svg>
          <span>{{ mensajeExito }}</span>
        </div>
      </transition>

      <transition name="fade">
        <div v-if="mensajeError" class="alert-box alert-error" role="alert">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="alert-icon">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
          </svg>
          <span>{{ mensajeError }}</span>
        </div>
      </transition>

      <!-- PESTAÑAS DE CONFIGURACIÓN ADMIN -->
      <div class="config-tabs">
        <button
          type="button"
          class="tab-btn"
          :class="{ active: tabActiva === 'soporte' }"
          @click="tabActiva = 'soporte'"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10" />
            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
            <line x1="12" y1="17" x2="12.01" y2="17" />
          </svg>
          <span>Canales de Ayuda y Soporte</span>
        </button>

        <button
          type="button"
          class="tab-btn"
          :class="{ active: tabActiva === 'sistema' }"
          @click="tabActiva = 'sistema'"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect width="20" height="14" x="2" y="3" rx="2" />
            <line x1="8" y1="21" x2="16" y2="21" />
            <line x1="12" y1="17" x2="12" y2="21" />
          </svg>
          <span>Parámetros de la Sede Palmira</span>
        </button>

        <button
          type="button"
          class="tab-btn"
          :class="{ active: tabActiva === 'credenciales' }"
          @click="tabActiva = 'credenciales'"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
          </svg>
          <span>Mis Credenciales</span>
        </button>
      </div>

      <!-- CONTENIDO: TAB 1 SOPORTE INSTITUCIONAL -->
      <div v-if="tabActiva === 'soporte'" class="config-grid">
        <!-- FORMULARIO EDITABLE -->
        <div class="config-card form-card">
          <div class="card-header">
            <div class="card-title-group">
              <h2 class="card-title">Información de Contacto y Atención</h2>
              <p class="card-subtitle">
                Los cambios guardados aquí se reflejarán inmediatamente en la ventana de ayuda de todos los aspirantes y usuarios.
              </p>
            </div>
          </div>

          <form @submit.prevent="guardarCambios" class="config-form">
            <!-- Título del Modal -->
            <div class="form-group">
              <label class="form-label" for="conf-titulo">
                Título de la Ventana: <span class="required">*</span>
              </label>
              <input
                id="conf-titulo"
                v-model="form.titulo"
                type="text"
                class="form-input"
                placeholder="Ej: Ayuda y Soporte Institucional"
                required
              />
            </div>

            <!-- Descripción Institucional -->
            <div class="form-group">
              <label class="form-label" for="conf-desc">
                Descripción o Mensaje de Bienvenida: <span class="required">*</span>
              </label>
              <textarea
                id="conf-desc"
                v-model="form.descripcion"
                class="form-textarea"
                rows="3"
                placeholder="Mensaje introductorio para el aspirante..."
                required
              ></textarea>
            </div>

            <div class="form-row">
              <!-- Dirección Física -->
              <div class="form-group col-6">
                <label class="form-label" for="conf-dir">
                  Dirección Física de Atención: <span class="required">*</span>
                </label>
                <input
                  id="conf-dir"
                  v-model="form.direccion"
                  type="text"
                  class="form-input"
                  placeholder="Carrera 31 # 44-53, Palmira..."
                  required
                />
              </div>

              <!-- Horario de Atención -->
              <div class="form-group col-6">
                <label class="form-label" for="conf-horario">
                  Horario de Atención: <span class="required">*</span>
                </label>
                <input
                  id="conf-horario"
                  v-model="form.horario_atencion"
                  type="text"
                  class="form-input"
                  placeholder="Lunes a Viernes de 8:00 a.m. a 12:00 m..."
                  required
                />
              </div>
            </div>

            <div class="form-row">
              <!-- Correo Institucional -->
              <div class="form-group col-6">
                <label class="form-label" for="conf-email">
                  Correo Electrónico de Soporte: <span class="required">*</span>
                </label>
                <input
                  id="conf-email"
                  v-model="form.correo_soporte"
                  type="email"
                  class="form-input"
                  placeholder="educacioncontinua.palmira@correounivalle.edu.co"
                  required
                />
              </div>

              <!-- Teléfono PBX -->
              <div class="form-group col-6">
                <label class="form-label" for="conf-pbx">
                  Teléfono PBX y Extensiones: <span class="required">*</span>
                </label>
                <input
                  id="conf-pbx"
                  v-model="form.telefono_pbx"
                  type="text"
                  class="form-input"
                  placeholder="+57 (602) 271 8000 Ext. 3100"
                  required
                />
              </div>
            </div>

            <div class="form-row">
              <!-- WhatsApp -->
              <div class="form-group col-6">
                <label class="form-label" for="conf-ws">
                  Línea de WhatsApp: <span class="required">*</span>
                </label>
                <input
                  id="conf-ws"
                  v-model="form.whatsapp"
                  type="text"
                  class="form-input"
                  placeholder="+57 315 777 0001"
                  required
                />
              </div>

              <div class="form-group col-6">
                <label class="form-label" for="conf-politica">
                  Política de Tratamiento de la Información Personal (URL):
                </label>
                <input
                  id="conf-politica"
                  v-model="form.url_politica_datos"
                  type="url"
                  class="form-input"
                  placeholder="https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal"
                />
              </div>
            </div>

            <div class="form-actions-footer">
              <button
                type="button"
                class="btn-secondary-action"
                @click="restablecerPredeterminados"
              >
                Restablecer Predeterminados
              </button>

              <button
                type="submit"
                class="btn-primary-action"
                :disabled="guardando"
              >
                <span v-if="guardando" class="spinner-micro"></span>
                <span>{{ guardando ? 'Guardando...' : 'Guardar Cambios' }}</span>
              </button>
            </div>
          </form>
        </div>

        <!-- VISTA PREVIA EN VIVO -->
        <div class="config-card preview-card">
          <div class="card-header">
            <h2 class="card-title">Vista Previa del Modal de Soporte</h2>
          </div>

          <div class="preview-modal-mockup">
            <div class="mockup-header">
              <div class="mockup-icon-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10" />
                  <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                  <line x1="12" y1="17" x2="12.01" y2="17" />
                </svg>
              </div>
              <h3 class="mockup-title">{{ form.titulo || 'Ayuda y Soporte Institucional' }}</h3>
              <p class="mockup-desc">{{ form.descripcion || 'Mensaje de orientación institucional.' }}</p>
            </div>

            <div class="mockup-channels-list">
              <div class="mockup-item">
                <span class="mockup-label">Atención Presencial:</span>
                <span class="mockup-val">{{ form.direccion || 'Carrera 31 # 44-53, Palmira' }}</span>
              </div>
              <div class="mockup-item">
                <span class="mockup-label">Correo Oficial:</span>
                <span class="mockup-val text-red">{{ form.correo_soporte || 'educacioncontinua.palmira@correounivalle.edu.co' }}</span>
              </div>
              <div class="mockup-item">
                <span class="mockup-label">Teléfono PBX:</span>
                <span class="mockup-val text-red">{{ form.telefono_pbx || '+57 (602) 271 8000' }}</span>
              </div>
              <div class="mockup-item">
                <span class="mockup-label">WhatsApp:</span>
                <span class="mockup-val text-green">{{ form.whatsapp || '+57 315 777 0001' }}</span>
              </div>
              <div class="mockup-item">
                <span class="mockup-label">Horario:</span>
                <span class="mockup-val">{{ form.horario_atencion || 'Lunes a Viernes 8:00 a.m. a 6:00 p.m.' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- CONTENIDO: TAB 2 PARÁMETROS GENERALES -->
      <div v-else-if="tabActiva === 'sistema'" class="config-grid">
        <div class="config-card form-card">
          <div class="card-header">
            <h2 class="card-title">Parámetros Operativos de la Sede Palmira</h2>
            <p class="card-subtitle">
              Configuración de entorno y políticas de Educación Continua.
            </p>
          </div>

          <div class="sistema-info-list">
            <div class="sistema-row">
              <div class="sistema-col">
                <strong>Nombre Institucional:</strong>
                <p>Universidad del Valle - Sede Palmira</p>
              </div>
              <div class="sistema-col">
                <strong>Dependencia:</strong>
                <p>Coordinación de Extensión y Educación Continua</p>
              </div>
            </div>

            <div class="sistema-row">
              <div class="sistema-col">
                <strong>Periodo Activo Predeterminado:</strong>
                <p>Último Periodo Académico Creado</p>
              </div>
              <div class="sistema-col">
                <strong>Almacenamiento en la Nube:</strong>
                <p>Servidor Debian, Universidad del Valle - Seccional Palmira (Carpeta raíz configurada)</p>
              </div>
            </div>

            <div class="sistema-row">
              <div class="sistema-col">
                <strong>Políticas de Descuentos:</strong>
                <p>Liquidación porcentual según rol institucional (Estudiante, Egresado, Docente)</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3 ADMIN: CAMBIO DE CREDENCIALES DEL ADMINISTRADOR -->
      <div v-else-if="tabActiva === 'credenciales'" class="config-grid">
        <div class="config-card form-card">
          <div class="card-header">
            <div class="card-title-group">
              <h2 class="card-title">Credenciales de Acceso del Administrador</h2>
              <p class="card-subtitle">
                Actualice su correo de acceso, teléfono de contacto o contraseña institucional siguiendo las políticas de seguridad.
              </p>
            </div>
          </div>

          <form @submit.prevent="guardarCredencialesAdmin" class="config-form">
            <div class="form-row">
              <div class="form-group col-6">
                <label class="form-label" for="admin-cred-correo">Correo de Acceso <span class="required">*</span></label>
                <input
                  id="admin-cred-correo"
                  v-model="formAdminCred.correo"
                  type="email"
                  class="form-input"
                  placeholder="ejemplo@correounivalle.edu.co"
                  required
                />
              </div>

              <div class="form-group col-6">
                <label class="form-label" for="admin-cred-tel">Teléfono de Contacto</label>
                <input
                  id="admin-cred-tel"
                  :value="formAdminCred.telefono"
                  @input="formAdminCred.telefono = $event.target.value.replace(/\D/g, '')"
                  type="tel"
                  inputmode="numeric"
                  maxlength="15"
                  class="form-input"
                  placeholder="Ej: 3157891234"
                />
              </div>
            </div>

            <div class="divider-line"></div>

            <div class="form-section-header">
              <span class="sub-heading">Cambio de Contraseña (Opcional)</span>
              <p class="section-hint-text">Complete estos campos únicamente si desea cambiar su clave de acceso actual.</p>
            </div>

            <div class="form-group">
              <label class="form-label" for="admin-pass-act">Contraseña Actual:</label>
              <div class="password-input-wrap">
                <input
                  id="admin-pass-act"
                  v-model="formAdminCred.password_actual"
                  :type="verPassAdmin.actual ? 'text' : 'password'"
                  autocomplete="current-password"
                  class="form-input has-eye-btn"
                  placeholder="Ingrese su contraseña actual para verificar su identidad"
                />
                <button
                  type="button"
                  class="btn-toggle-eye"
                  @click="verPassAdmin.actual = !verPassAdmin.actual"
                  :title="verPassAdmin.actual ? 'Ocultar contraseña' : 'Ver contraseña'"
                >
                  <svg v-if="verPassAdmin.actual" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                    <line x1="1" y1="1" x2="23" y2="23" />
                  </svg>
                  <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                    <circle cx="12" cy="12" r="3" />
                  </svg>
                </button>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-6">
                <label class="form-label" for="admin-pass-new">Nueva Contraseña:</label>
                <div class="password-input-wrap">
                  <input
                    id="admin-pass-new"
                    v-model="formAdminCred.password_nuevo"
                    :type="verPassAdmin.nueva ? 'text' : 'password'"
                    autocomplete="new-password"
                    class="form-input has-eye-btn"
                    placeholder="Ej: Univalle2026*"
                  />
                  <button
                    type="button"
                    class="btn-toggle-eye"
                    @click="verPassAdmin.nueva = !verPassAdmin.nueva"
                    :title="verPassAdmin.nueva ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="verPassAdmin.nueva" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
                <div v-if="formAdminCred.password_nuevo" class="pass-rules-list">
                  <span
                    v-for="regla in evaluarReglasPassword(formAdminCred.password_nuevo)"
                    :key="regla.key"
                    :class="['pass-rule-item', regla.ok ? 'ok' : 'err']"
                  >
                    {{ regla.ok ? '✓' : '✕' }} {{ regla.label }}
                  </span>
                </div>
                <span v-else class="field-hint">Mínimo 8 caracteres, 1 mayúscula, 1 número y 1 carácter especial (ej. @, #, *, !).</span>
              </div>

              <div class="form-group col-6">
                <label class="form-label" for="admin-pass-conf">Repetir Nueva Contraseña:</label>
                <div class="password-input-wrap">
                  <input
                    id="admin-pass-conf"
                    v-model="formAdminCred.password_confirmacion"
                    :type="verPassAdmin.conf ? 'text' : 'password'"
                    autocomplete="new-password"
                    class="form-input has-eye-btn"
                    placeholder="Repita la nueva contraseña"
                  />
                  <button
                    type="button"
                    class="btn-toggle-eye"
                    @click="verPassAdmin.conf = !verPassAdmin.conf"
                    :title="verPassAdmin.conf ? 'Ocultar contraseña' : 'Ver contraseña'"
                  >
                    <svg v-if="verPassAdmin.conf" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                    <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  </button>
                </div>
                <span v-if="estadoPassAdmin === 'coincide'" class="match-hint match-ok">✓ Las contraseñas coinciden</span>
                <span v-else-if="estadoPassAdmin === 'no_coincide'" class="match-hint match-err">✕ Las contraseñas no coinciden</span>
              </div>
            </div>

            <div class="form-actions-footer">
              <button
                type="submit"
                class="btn-primary-action"
                :disabled="guardandoCredenciales"
              >
                <span v-if="guardandoCredenciales" class="spinner-micro"></span>
                <span>{{ guardandoCredenciales ? 'Actualizando...' : 'Actualizar Credenciales' }}</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useSoporteStore } from '../../stores/soporte'
import { useAuthStore } from '../../stores/auth'
import apiClient from '../../services/api'

const soporteStore = useSoporteStore()
const authStore = useAuthStore()

// --- ESTADOS DE PESTAÑAS ---
const tabActiva = ref('soporte') // para admin
const tabMonitor = ref('perfil') // para monitor: 'perfil' | 'permisos'

const guardando = ref(false)
const mensajeExito = ref('')
const mensajeError = ref('')

// Formulario de Configuración de Soporte (Admin)
const form = reactive({
  titulo: '',
  descripcion: '',
  direccion: '',
  correo_soporte: '',
  telefono_pbx: '',
  horario_atencion: '',
  whatsapp: '',
  enlace_preguntas_frecuentes: '',
  url_politica_datos: '',
})

// --- ESTADOS Y FORMULARIO EXCLUSIVO DE MONITOR ---
const formMonitor = reactive({
  telefono: '',
  password_actual: '',
  password_nuevo: '',
  password_confirmacion: '',
})

const guardandoMonitor = ref(false)
const mensajeExitoMonitor = ref('')
const mensajeErrorMonitor = ref('')

// Credenciales de Administrador
const formAdminCred = reactive({
  correo: '',
  telefono: '',
  password_actual: '',
  password_nuevo: '',
  password_confirmacion: '',
})
const guardandoCredenciales = ref(false)
const verPassMonitor = reactive({
  actual: false,
  nueva: false,
  conf: false,
})
const verPassAdmin = reactive({
  actual: false,
  nueva: false,
  conf: false,
})
const regexPassSegura = /^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/

function evaluarReglasPassword(pass) {
  const val = pass || ''
  return [
    { key: 'len', label: 'Mínimo 8 caracteres', ok: val.length >= 8 },
    { key: 'upper', label: '1 letra mayúscula', ok: /[A-Z]/.test(val) },
    { key: 'num', label: '1 número', ok: /\d/.test(val) },
    { key: 'spec', label: '1 carácter especial', ok: /[^A-Za-z0-9]/.test(val) },
  ]
}

const estadoPassMonitor = computed(() => {
  if (!formMonitor.password_nuevo && !formMonitor.password_confirmacion) return ''
  if (!formMonitor.password_confirmacion) return 'pendiente'
  return formMonitor.password_nuevo === formMonitor.password_confirmacion ? 'coincide' : 'no_coincide'
})

const estadoPassAdmin = computed(() => {
  if (!formAdminCred.password_nuevo && !formAdminCred.password_confirmacion) return ''
  if (!formAdminCred.password_confirmacion) return 'pendiente'
  return formAdminCred.password_nuevo === formAdminCred.password_confirmacion ? 'coincide' : 'no_coincide'
})

const usuarioActual = computed(() => {
  return authStore.user || JSON.parse(localStorage.getItem('sia_user') || '{}')
})

const monitorInfo = computed(() => {
  return usuarioActual.value.monitor || {}
})

const nombreMonitor = computed(() => {
  return usuarioActual.value.nombres_apellidos || `${monitorInfo.value.nombres || ''} ${monitorInfo.value.apellidos || ''}`.trim() || 'Monitor de Apoyo'
})

const correoMonitor = computed(() => {
  return usuarioActual.value.correo || 'monitor.palmira@correounivalle.edu.co'
})

const esEstudianteMonitor = computed(() => {
  return Boolean(monitorInfo.value.es_estudiante)
})

const carreraMonitor = computed(() => {
  return monitorInfo.value.carrera || 'Programa Académico Univalle'
})

const codigoEstudianteMonitor = computed(() => {
  return monitorInfo.value.codigo_estudiante || 'No registrado'
})

const semestreMonitor = computed(() => {
  return monitorInfo.value.semestre_actual || 1
})

const permisosActivosMonitor = computed(() => {
  if (Array.isArray(monitorInfo.value.permisos) && monitorInfo.value.permisos.length > 0) {
    return monitorInfo.value.permisos
  }
  return authStore.monitorPermisos || ['resumen', 'inscripciones', 'aspirantes']
})

const catalogoModulos = [
  { id: 'resumen', nombre: 'Panel Resumen', descripcion: 'Visualización de métricas institucionales, recaudos e indicadores clave.' },
  { id: 'programas', nombre: 'Programas y Cursos', descripcion: 'Consulta de ofertas académicas, intensidades horarias y docentes asignados.' },
  { id: 'inscripciones', nombre: 'Inscripciones y Pagos', descripcion: 'Revisión y validación de comprobantes, soportes de descuento y cuotas.' },
  { id: 'aspirantes', nombre: 'Directorio de Aspirantes', descripcion: 'Consulta de fichas de aspirantes, hojas de vida y perfiles postulados.' },
  { id: 'docentes', nombre: 'Planta Docente', descripcion: 'Consulta de información de docentes y carga de módulos vinculados.' },
]

function tieneAccesoModulo(moduloId) {
  return permisosActivosMonitor.value.includes(moduloId)
}

function obtenerIniciales(nombre) {
  if (!nombre) return 'M'
  const partes = nombre.trim().split(/\s+/)
  if (partes.length >= 2) {
    return (partes[0][0] + partes[1][0]).toUpperCase()
  }
  return nombre.slice(0, 2).toUpperCase()
}

function sincronizarFormulario() {
  const d = soporteStore.infoSoporte
  form.titulo = d.titulo || 'Ayuda y Soporte Institucional'
  form.descripcion = d.descripcion || ''
  form.direccion = d.direccion || ''
  form.correo_soporte = d.correo_soporte || ''
  form.telefono_pbx = d.telefono_pbx || ''
  form.horario_atencion = d.horario_atencion || ''
  form.whatsapp = d.whatsapp || ''
  form.enlace_preguntas_frecuentes = d.enlace_preguntas_frecuentes || ''
  form.url_politica_datos = d.url_politica_datos || 'https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal'

  // Sincronizar datos de monitor y admin
  formMonitor.telefono = monitorInfo.value.numero_telefono || usuarioActual.value.telefono || ''
  formAdminCred.correo = usuarioActual.value.correo || ''
  formAdminCred.telefono = usuarioActual.value.administrador?.telefono || usuarioActual.value.telefono || ''
}

async function guardarCredencialesAdmin() {
  mensajeExito.value = ''
  mensajeError.value = ''

  if (!formAdminCred.correo.trim()) {
    mensajeError.value = 'El correo de acceso es obligatorio.'
    return
  }

  if (formAdminCred.password_nuevo) {
    if (!formAdminCred.password_actual) {
      mensajeError.value = 'Debe ingresar su contraseña actual para establecer una nueva contraseña.'
      return
    }
    if (!regexPassSegura.test(formAdminCred.password_nuevo)) {
      mensajeError.value = 'La nueva contraseña no cumple con el formato: mínimo 8 caracteres, al menos 1 letra mayúscula, 1 número y 1 carácter especial (ej. @, #, *, !).'
      return
    }
    if (formAdminCred.password_nuevo !== formAdminCred.password_confirmacion) {
      mensajeError.value = 'Las contraseñas no coinciden. Verifica que ambas sean iguales.'
      return
    }
  }

  guardandoCredenciales.value = true
  try {
    const payload = {
      correo: formAdminCred.correo.trim().toLowerCase(),
      telefono: formAdminCred.telefono.trim() || null,
    }
    if (formAdminCred.password_nuevo) {
      payload.password_actual = formAdminCred.password_actual
      payload.password_nuevo = formAdminCred.password_nuevo
    }

    const res = await apiClient.put('/auth/perfil', payload)
    if (res.data?.usuario && authStore.user) {
      authStore.user = res.data.usuario
      localStorage.setItem('sia_user', JSON.stringify(res.data.usuario))
    }
    formAdminCred.password_actual = ''
    formAdminCred.password_nuevo = ''
    formAdminCred.password_confirmacion = ''
    mensajeExito.value = res.data?.mensaje || 'Credenciales actualizadas exitosamente.'
    setTimeout(() => {
      mensajeExito.value = ''
    }, 5000)
  } catch (err) {
    if (err.response?.data?.errors) {
      const firstErr = Object.values(err.response.data.errors)[0]
      mensajeError.value = Array.isArray(firstErr) ? firstErr[0] : firstErr
    } else {
      mensajeError.value = err.response?.data?.error || err.response?.data?.message || 'Error al actualizar las credenciales.'
    }
  } finally {
    guardandoCredenciales.value = false
  }
}

function restablecerPredeterminados() {
  form.titulo = 'Ayuda y Soporte Institucional'
  form.descripcion = 'El Sistema Integrado de Educación Continua de la Universidad del Valle Seccional Palmira permite consultar la oferta académica, inscribirse en línea y gestionar certificaciones oficiales.'
  form.direccion = 'Carrera 31 # 44-53, Palmira, Valle del Cauca. Edificio Administrativo - Coordinación de Extensión.'
  form.correo_soporte = 'educacioncontinua.palmira@correounivalle.edu.co'
  form.telefono_pbx = '+57 (602) 271 8000 Ext. 3100 / 3105'
  form.horario_atencion = 'Lunes a Viernes de 8:00 a.m. a 12:00 m. y de 2:00 p.m. a 6:00 p.m.'
  form.whatsapp = '+57 315 777 0001'
  form.enlace_preguntas_frecuentes = 'https://palmira.univalle.edu.co/educacion-continua'
  form.url_politica_datos = 'https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal'
}

async function guardarCambios() {
  guardando.value = true
  mensajeExito.value = ''
  mensajeError.value = ''

  try {
    const res = await soporteStore.guardarConfiguracionSoporte({ ...form })
    if (res.exito) {
      mensajeExito.value = res.mensaje
      setTimeout(() => {
        mensajeExito.value = ''
      }, 5000)
    } else {
      mensajeError.value = res.mensaje
    }
  } catch (err) {
    mensajeError.value = 'Ocurrió un error inesperado al guardar la configuración.'
  } finally {
    guardando.value = false
  }
}

async function guardarPerfilMonitor() {
  mensajeExitoMonitor.value = ''
  mensajeErrorMonitor.value = ''

  // Validación de contraseñas si el usuario digitó una nueva
  if (formMonitor.password_nuevo) {
    if (!formMonitor.password_actual) {
      mensajeErrorMonitor.value = 'Debe ingresar su contraseña actual para poder cambiarla.'
      return
    }
    if (!regexPassSegura.test(formMonitor.password_nuevo)) {
      mensajeErrorMonitor.value = 'La nueva contraseña no cumple con el formato: mínimo 8 caracteres, al menos 1 letra mayúscula, 1 número y 1 carácter especial (ej. @, #, *, !).'
      return
    }
    if (formMonitor.password_nuevo !== formMonitor.password_confirmacion) {
      mensajeErrorMonitor.value = 'Las contraseñas no coinciden. Verifica que ambas sean iguales.'
      return
    }
  }

  guardandoMonitor.value = true
  try {
    const payload = {
      telefono: formMonitor.telefono.trim(),
    }
    if (formMonitor.password_nuevo) {
      payload.password_actual = formMonitor.password_actual
      payload.password_nuevo = formMonitor.password_nuevo
    }

    const res = await apiClient.put('/auth/perfil', payload)
    if (res.data && res.data.usuario) {
      authStore.user = res.data.usuario
      localStorage.setItem('sia_user', JSON.stringify(res.data.usuario))
      mensajeExitoMonitor.value = 'Datos de perfil y contacto actualizados exitosamente.'
      formMonitor.password_actual = ''
      formMonitor.password_nuevo = ''
      formMonitor.password_confirmacion = ''
      setTimeout(() => {
        mensajeExitoMonitor.value = ''
      }, 5000)
    }
  } catch (err) {
    console.error('Error actualizando perfil de monitor:', err)
    mensajeErrorMonitor.value = err.response?.data?.error || err.response?.data?.message || 'No fue posible actualizar los datos de perfil.'
  } finally {
    guardandoMonitor.value = false
  }
}

onMounted(async () => {
  if (!authStore.isMonitor) {
    await soporteStore.cargarConfiguracionSoporte()
  }
  sincronizarFormulario()
})
</script>

<style scoped>
.configuracion-section {
  display: flex;
  flex-direction: column;
  gap: 20px;
  width: 100%;
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.badge-monitor-pill {
  display: inline-block;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: 0.5px;
  padding: 3px 8px;
  background: #EBF3FA;
  color: #004D99;
  border-radius: 4px;
  margin-bottom: 6px;
}

.page-title {
  font-size: 22px;
  font-weight: 800;
  color: #0F172A;
  letter-spacing: -0.4px;
  line-height: 1.2;
  margin: 0;
}

.page-subtitle {
  font-size: 13.5px;
  color: #64748B;
  margin: 4px 0 0;
}

.btn-primary-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  background: #C20E1A;
  color: #FFFFFF;
  border: 1px solid #C20E1A;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 1px 2px rgba(194, 14, 26, 0.15);
}

.btn-primary-action svg {
  width: 16px;
  height: 16px;
}

.btn-primary-action:hover:not(:disabled) {
  background: #990B14;
  border-color: #990B14;
  transform: translateY(-1px);
  box-shadow: 0 4px 6px -1px rgba(194, 14, 26, 0.25);
}

.btn-primary-action:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.btn-secondary-action {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: #FFFFFF;
  color: #475569;
  border: 1px solid #CBD5E1;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}

.btn-secondary-action:hover {
  background: #F8FAFC;
  border-color: #94A3B8;
  color: #0F172A;
}

.alert-box {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 500;
}

.alert-success {
  background: #F0FDF4;
  border: 1px solid #BBF7D0;
  color: #166534;
}

.alert-error {
  background: #FEF2F2;
  border: 1px solid #FECACA;
  color: #991B1B;
}

.alert-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
}

.config-tabs {
  display: flex;
  gap: 8px;
  border-bottom: 1px solid #E2E8F0;
  padding-bottom: 2px;
}

.tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: transparent;
  border: none;
  border-bottom: 2px solid transparent;
  color: #64748B;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
  border-radius: 6px 6px 0 0;
}

.tab-btn svg {
  width: 16px;
  height: 16px;
}

.tab-btn:hover {
  color: #0F172A;
  background: #F8FAFC;
}

.tab-btn.active {
  color: #C20E1A;
  border-bottom-color: #C20E1A;
  background: #FFFFFF;
}

.config-grid {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 20px;
  align-items: start;
}

.config-card {
  background: #FFFFFF;
  border: 1px solid #E2E8F0;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  overflow: hidden;
}

.card-header {
  padding: 18px 20px;
  border-bottom: 1px solid #F1F5F9;
  background: #FAFAFA;
}

.card-title {
  font-size: 1.05rem;
  font-weight: 700;
  color: #0F172A;
  margin: 0;
}

.card-subtitle {
  font-size: 0.8125rem;
  color: #64748B;
  margin: 4px 0 0;
}

.config-form {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-row {
  display: flex;
  gap: 14px;
}

.col-6 {
  flex: 1;
}

.form-label {
  font-size: 0.8125rem;
  font-weight: 600;
  color: #334155;
}

.required {
  color: #DC2626;
}

.field-hint {
  font-size: 0.75rem;
  color: #64748B;
}

.form-input,
.form-textarea {
  width: 100%;
  padding: 9px 12px;
  border: 1px solid #CBD5E1;
  border-radius: 6px;
  font-size: 0.875rem;
  color: #0F172A;
  background: #FFFFFF;
  transition: all 0.15s ease;
  box-sizing: border-box;
}

.form-input:focus,
.form-textarea:focus {
  outline: none;
  border-color: #C20E1A;
  box-shadow: 0 0 0 3px rgba(194, 14, 26, 0.1);
}

.divider-line {
  height: 1px;
  background: #F1F5F9;
  margin: 8px 0;
}

.form-section-header {
  margin-top: 4px;
}

.sub-heading {
  font-size: 0.875rem;
  font-weight: 700;
  color: #0B1C30;
}

.section-hint-text {
  font-size: 0.75rem;
  color: #64748B;
  margin-top: 2px;
}

.form-actions-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 8px;
  padding-top: 14px;
  border-top: 1px solid #F1F5F9;
}

/* Ficha del Monitor */
.monitor-profile-summary {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.monitor-avatar-box {
  display: flex;
  align-items: center;
  gap: 14px;
  padding-bottom: 16px;
  border-bottom: 1px solid #F1F5F9;
}

.monitor-avatar-circle {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: #0B1C30;
  color: #FFFFFF;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
  font-weight: 800;
  flex-shrink: 0;
}

.monitor-identity-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.monitor-full-name {
  font-size: 1rem;
  font-weight: 700;
  color: #0F172A;
}

.monitor-role-tag {
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.4px;
  color: #004D99;
}

.monitor-email-tag {
  font-size: 0.8rem;
  color: #64748B;
}

.monitor-academic-details {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.detail-row {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.detail-lbl {
  font-size: 0.75rem;
  color: #64748B;
  text-transform: uppercase;
  font-weight: 600;
  letter-spacing: 0.3px;
}

.detail-val {
  font-size: 0.875rem;
  color: #0F172A;
}

.status-badge-active {
  display: inline-block;
  align-self: flex-start;
  font-size: 0.75rem;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 4px;
  background: #DCFCE7;
  color: #15803D;
}

/* Matriz de Módulos del Monitor */
.permisos-monitor-view {
  width: 100%;
}

.monitor-modules-grid {
  padding: 20px;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 14px;
}

.module-card-status {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px;
  border-radius: 10px;
  border: 1.5px solid #E2E8F0;
  background: #FFFFFF;
  transition: all 0.2s ease;
}

.module-card-status.module-enabled {
  border-color: #BBF7D0;
  background: #F0FDF4;
}

.module-card-status.module-disabled {
  border-color: #E2E8F0;
  background: #F8FAFC;
  opacity: 0.8;
}

.mod-status-icon {
  width: 28px;
  height: 28px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.module-enabled .mod-status-icon {
  background: #DCFCE7;
  color: #16A34A;
}

.module-disabled .mod-status-icon {
  background: #E2E8F0;
  color: #94A3B8;
}

.mod-status-icon svg {
  width: 16px;
  height: 16px;
}

.mod-status-content {
  display: flex;
  flex-direction: column;
  gap: 4px;
  flex: 1;
}

.mod-header-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.mod-title {
  font-size: 0.875rem;
  font-weight: 700;
  color: #0F172A;
}

.mod-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 4px;
  text-transform: uppercase;
}

.badge-green {
  background: #DCFCE7;
  color: #15803D;
}

.badge-gray {
  background: #E2E8F0;
  color: #64748B;
}

.mod-desc {
  font-size: 0.775rem;
  color: #64748B;
  margin: 0;
  line-height: 1.35;
}

.permissions-notice-box {
  margin: 0 20px 20px 20px;
  padding: 14px 16px;
  border-radius: 8px;
  background: #F1F5F9;
  border: 1px solid #E2E8F0;
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.notice-icon {
  width: 20px;
  height: 20px;
  color: #004D99;
  flex-shrink: 0;
  margin-top: 1px;
}

.notice-text {
  font-size: 0.8rem;
  color: #334155;
  margin: 0;
  line-height: 1.4;
}

/* Vista previa de Admin */
.preview-modal-mockup {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.mockup-header {
  text-align: center;
  padding-bottom: 12px;
  border-bottom: 1px solid #F1F5F9;
}

.mockup-icon-box {
  width: 42px;
  height: 42px;
  margin: 0 auto 8px;
  border-radius: 50%;
  background: #FEE2E2;
  color: #C20E1A;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mockup-icon-box svg {
  width: 20px;
  height: 20px;
}

.mockup-title {
  font-size: 1rem;
  font-weight: 700;
  color: #0B1C30;
  margin: 0;
}

.mockup-desc {
  font-size: 0.8rem;
  color: #64748B;
  margin: 4px 0 0;
  line-height: 1.35;
}

.mockup-channels-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mockup-item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 8px 10px;
  background: #F8FAFC;
  border-radius: 6px;
}

.mockup-label {
  font-size: 0.725rem;
  font-weight: 700;
  color: #64748B;
  text-transform: uppercase;
}

.mockup-val {
  font-size: 0.825rem;
  color: #0F172A;
  font-weight: 500;
  word-break: break-word;
}

.text-red {
  color: #C20E1A !important;
}

.text-green {
  color: #16A34A !important;
}

.sistema-info-list {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.sistema-row {
  display: flex;
  gap: 16px;
}

.sistema-col {
  flex: 1;
}

.sistema-col strong {
  font-size: 0.8rem;
  color: #64748B;
  text-transform: uppercase;
  font-weight: 700;
}

.sistema-col p {
  font-size: 0.875rem;
  color: #0F172A;
  margin: 4px 0 0;
  font-weight: 500;
}

.spinner-micro {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #FFFFFF;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  display: inline-block;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

@media (max-width: 1024px) {
  .config-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .form-row,
  .sistema-row {
    flex-direction: column;
    gap: 12px;
  }
}

.password-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}

.form-input.has-eye-btn {
  padding-right: 40px;
}

.btn-toggle-eye {
  position: absolute;
  right: 10px;
  background: transparent;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 4px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
}

.btn-toggle-eye:hover {
  color: #0b1c30;
}

.btn-toggle-eye svg {
  width: 17px;
  height: 17px;
}

.match-hint {
  display: block;
  margin-top: 4px;
  font-size: 0.76rem;
  font-weight: 700;
}

.match-hint.match-ok {
  color: #059669;
}

.match-hint.match-err {
  color: #dc2626;
}

.pass-rules-list {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
  margin-top: 6px;
}

.pass-rule-item {
  font-size: 0.74rem;
  font-weight: 600;
}

.pass-rule-item.ok {
  color: #059669;
}

.pass-rule-item.err {
  color: #dc2626;
}
</style>
