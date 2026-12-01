<template>
  <transition name="modal-fade">
    <div
      v-if="authStore.mostrarConfigAspirante"
      class="asp-modal-backdrop"
      @dblclick.self="cerrar"
      title="Doble clic fuera del recuadro para cerrar"
      role="dialog"
      aria-modal="true"
      aria-labelledby="asp-config-title"
    >
      <div class="asp-modal-card">
        <!-- Encabezado Institucional -->
        <header class="asp-modal-header">
          <div class="asp-header-left">
            <div class="asp-avatar">{{ iniciales }}</div>
            <div>
              <span class="asp-badge-tag">CUENTA DE ASPIRANTE</span>
              <h2 id="asp-config-title" class="asp-modal-title">Configuración del Perfil</h2>
              <p class="asp-modal-sub">{{ nombreCompleto }} • {{ documentoFormateado }}</p>
            </div>
          </div>
          <button type="button" class="asp-btn-close" @click="cerrar" aria-label="Cerrar configuración">
            &times;
          </button>
        </header>

        <!-- Pestañas -->
        <div class="asp-tabs" role="tablist">
          <button
            type="button"
            role="tab"
            :aria-selected="tabActiva === 'contacto'"
            :class="['asp-tab-btn', { active: tabActiva === 'contacto' }]"
            @click="tabActiva = 'contacto'; limpiarMensajes()"
          >
            Datos y Contacto
          </button>
          <button
            type="button"
            role="tab"
            :aria-selected="tabActiva === 'seguridad'"
            :class="['asp-tab-btn', { active: tabActiva === 'seguridad' }]"
            @click="tabActiva = 'seguridad'; limpiarMensajes()"
          >
            Cambiar Contraseña
          </button>
        </div>

        <div class="asp-modal-body">
          <!-- Alertas -->
          <div v-if="mensajeExito" class="asp-alert asp-alert-success" role="status">
            <span>{{ mensajeExito }}</span>
          </div>
          <div v-if="mensajeError" class="asp-alert asp-alert-error" role="alert">
            <span>{{ mensajeError }}</span>
          </div>

          <!-- PESTAÑA 1: DATOS SUSTANCIALES (SOLO LECTURA) + CONTACTO EDITABLE -->
          <div v-if="tabActiva === 'contacto'" class="asp-tab-content">
            <!-- Bloque Protegido -->
            <section class="asp-section-box asp-locked-box">
              <div class="asp-section-head">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="asp-icon-lock">
                  <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <h3>Datos de Identidad Protegidos</h3>
              </div>

              <div class="asp-readonly-grid">
                <div class="asp-ro-item">
                  <span class="asp-ro-label">Nombres y Apellidos</span>
                  <strong class="asp-ro-value">{{ nombreCompleto }}</strong>
                </div>
                <div class="asp-ro-item">
                  <span class="asp-ro-label">Número de Identificación</span>
                  <strong class="asp-ro-value">{{ documentoFormateado }}</strong>
                </div>
                <div class="asp-ro-item">
                  <span class="asp-ro-label">Usuario del Sistema</span>
                  <strong class="asp-ro-value">{{ authStore.user?.nombre_usuario || '—' }}</strong>
                </div>
                <div class="asp-ro-item">
                  <span class="asp-ro-label">Tipo de Aspirante</span>
                  <strong class="asp-ro-value">{{ tipoAspiranteNombre }}</strong>
                </div>
              </div>

              <div class="asp-support-notice">
                <p>
                  Los datos sustanciales (nombre completo e identificación) no pueden modificarse directamente.
                  Para solicitar una corrección, comunícate con Coordinación de Educación Continua:
                </p>
                <div class="asp-support-links">
                  <a
                    v-if="soporteStore.infoSoporte.correo_soporte"
                    :href="`mailto:${soporteStore.infoSoporte.correo_soporte}?subject=Solicitud%20de%20actualizaci%C3%B3n%20de%20datos%20-%20${encodeURIComponent(documentoFormateado)}`"
                    class="asp-support-chip"
                  >
                    Correo: {{ soporteStore.infoSoporte.correo_soporte }}
                  </a>
                  <a
                    v-if="whatsappUrl"
                    :href="whatsappUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="asp-support-chip asp-chip-whatsapp"
                  >
                    WhatsApp: {{ soporteStore.infoSoporte.whatsapp }}
                  </a>
                </div>
              </div>
            </section>

            <!-- Bloque Editable: Correo y Contacto -->
            <form @submit.prevent="guardarContacto" class="asp-form">
              <div class="asp-form-grid">
                <div class="asp-field asp-field-full">
                  <label for="asp-correo">Correo Electrónico</label>
                  <input
                    id="asp-correo"
                    v-model.trim="formContacto.correo"
                    type="email"
                    required
                    placeholder="correo@ejemplo.com"
                  />
                </div>

                <div class="asp-field">
                  <label for="asp-departamento">Departamento de Residencia</label>
                  <select
                    id="asp-departamento"
                    v-model="departamentoId"
                    :disabled="cargandoDepartamentos"
                    @change="onDepartamentoChange"
                  >
                    <option value="" disabled>
                      {{ cargandoDepartamentos ? 'Cargando departamentos...' : 'Selecciona un departamento...' }}
                    </option>
                    <option v-for="dep in departamentos" :key="dep.id" :value="dep.id">
                      {{ dep.name }}
                    </option>
                  </select>
                </div>

                <div class="asp-field">
                  <label for="asp-ciudad">Ciudad / Municipio</label>
                  <select
                    id="asp-ciudad"
                    v-model="ciudadSeleccionada"
                    :disabled="!departamentoId || cargandoCiudades"
                  >
                    <option value="" disabled>
                      {{ !departamentoId ? 'Selecciona un departamento primero...' : (cargandoCiudades ? 'Cargando ciudades...' : 'Selecciona una ciudad...') }}
                    </option>
                    <option v-for="city in ciudades" :key="city.id" :value="city.name">
                      {{ city.name }}
                    </option>
                  </select>
                </div>

                <div class="asp-field">
                  <label for="asp-telefono">Teléfono / Celular</label>
                  <input
                    id="asp-telefono"
                    v-model.trim="formContacto.telefono"
                    type="tel"
                    inputmode="numeric"
                    maxlength="20"
                    placeholder="Ej. 3151234567"
                  />
                </div>

                <div class="asp-field">
                  <label for="asp-direccion">Dirección de Residencia</label>
                  <input
                    id="asp-direccion"
                    v-model.trim="formContacto.direccion"
                    type="text"
                    maxlength="180"
                    placeholder="Ej. Calle 30 # 25-14"
                  />
                </div>
              </div>

              <div class="asp-form-actions">
                <button type="button" class="asp-btn-secondary" @click="cerrar">Cancelar</button>
                <button type="submit" class="asp-btn-primary" :disabled="guardando">
                  {{ guardando ? 'Guardando...' : 'Guardar Datos de Contacto' }}
                </button>
              </div>
            </form>
          </div>

          <!-- PESTAÑA 2: CAMBIO DE CONTRASEÑA -->
          <div v-else class="asp-tab-content">
            <form @submit.prevent="cambiarPassword" class="asp-form">
              <div class="asp-field">
                <label for="asp-pass-actual">Contraseña Actual</label>
                <input
                  id="asp-pass-actual"
                  v-model="formPassword.password_actual"
                  type="password"
                  required
                  autocomplete="current-password"
                  placeholder="Ingresa tu contraseña actual"
                />
              </div>

              <div class="asp-field">
                <label for="asp-pass-nueva">Nueva Contraseña (mínimo 8 caracteres)</label>
                <input
                  id="asp-pass-nueva"
                  v-model="formPassword.password_nuevo"
                  type="password"
                  required
                  minlength="8"
                  autocomplete="new-password"
                  placeholder="Ingresa tu nueva contraseña"
                />
              </div>

              <div class="asp-field">
                <label for="asp-pass-confirm">Confirmar Nueva Contraseña</label>
                <input
                  id="asp-pass-confirm"
                  v-model="formPassword.confirmacion"
                  type="password"
                  required
                  minlength="8"
                  autocomplete="new-password"
                  placeholder="Repite la nueva contraseña"
                />
              </div>

              <div class="asp-form-actions">
                <button type="button" class="asp-btn-secondary" @click="cerrar">Cancelar</button>
                <button type="submit" class="asp-btn-primary" :disabled="guardando">
                  {{ guardando ? 'Actualizando...' : 'Actualizar Contraseña' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { useAuthStore } from '../../stores/auth'
import { useSoporteStore } from '../../stores/soporte'
import { obtenerDepartamentosColombia, obtenerCiudadesPorDepartamento } from '../../services/colombiaApi'

const authStore = useAuthStore()
const soporteStore = useSoporteStore()

const tabActiva = ref('contacto')
const guardando = ref(false)
const mensajeExito = ref('')
const mensajeError = ref('')

const departamentos = ref([])
const ciudades = ref([])
const cargandoDepartamentos = ref(false)
const cargandoCiudades = ref(false)
const departamentoId = ref('')
const ciudadSeleccionada = ref('')

const formContacto = reactive({
  correo: '',
  telefono: '',
  ciudad: '',
  direccion: '',
})

const formPassword = reactive({
  password_actual: '',
  password_nuevo: '',
  confirmacion: '',
})

const nombreCompleto = computed(() => {
  const asp = authStore.user?.aspirante
  if (asp && (asp.nombres || asp.apellidos)) {
    return `${asp.nombres || ''} ${asp.apellidos || ''}`.trim()
  }
  return authStore.user?.nombres_apellidos || authStore.user?.nombre_usuario || 'Aspirante'
})

const iniciales = computed(() => {
  const partes = nombreCompleto.value.split(/\s+/).filter(Boolean)
  if (partes.length >= 2) return (partes[0][0] + partes[1][0]).toUpperCase()
  return nombreCompleto.value.slice(0, 2).toUpperCase()
})

const documentoFormateado = computed(() => {
  const asp = authStore.user?.aspirante
  if (!asp?.numero_documento) return 'Sin documento registrado'
  const tipo = asp.tipo_documento?.codigo || asp.tipo_documento?.nombre || 'Doc.'
  return `${tipo} ${asp.numero_documento}`
})

const tipoAspiranteNombre = computed(() => {
  return authStore.user?.aspirante?.tipo_aspirante?.nombre || 'Aspirante Educación Continua'
})

const whatsappUrl = computed(() => {
  const raw = String(soporteStore.infoSoporte?.whatsapp || '').replace(/\D/g, '')
  if (!raw) return ''
  const msg = encodeURIComponent(`Hola, solicito actualización de datos sustanciales para mi cuenta (${documentoFormateado.value}).`)
  return `https://wa.me/${raw}?text=${msg}`
})

function limpiarMensajes() {
  mensajeExito.value = ''
  mensajeError.value = ''
}

async function onDepartamentoChange() {
  ciudadSeleccionada.value = ''
  ciudades.value = []
  if (!departamentoId.value) return
  cargandoCiudades.value = true
  try {
    ciudades.value = await obtenerCiudadesPorDepartamento(departamentoId.value)
  } catch {
    ciudades.value = []
  } finally {
    cargandoCiudades.value = false
  }
}

async function sincronizarUbicacionDesdeTexto(ciudadTexto) {
  if (!departamentos.value.length) {
    cargandoDepartamentos.value = true
    try {
      departamentos.value = await obtenerDepartamentosColombia()
    } catch {
      departamentos.value = []
    } finally {
      cargandoDepartamentos.value = false
    }
  }

  const raw = String(ciudadTexto || '').trim()
  if (!raw) {
    departamentoId.value = ''
    ciudadSeleccionada.value = ''
    ciudades.value = []
    return
  }

  const partes = raw.split(',').map((p) => p.trim()).filter(Boolean)
  if (partes.length >= 2) {
    const depNombre = partes[0].toLowerCase()
    const cityNombre = partes.slice(1).join(', ')
    const depMatch = departamentos.value.find((d) => d.name.toLowerCase() === depNombre)
    if (depMatch) {
      departamentoId.value = depMatch.id
      await onDepartamentoChange()
      const cityMatch = ciudades.value.find((c) => c.name.toLowerCase() === cityNombre.toLowerCase())
      ciudadSeleccionada.value = cityMatch ? cityMatch.name : cityNombre
      return
    }
  }

  departamentoId.value = ''
  ciudadSeleccionada.value = ''
  ciudades.value = []
}

async function cargarFormularioDesdeStore() {
  const u = authStore.user || {}
  const asp = u.aspirante || {}
  formContacto.correo = u.correo || u.email || ''
  formContacto.telefono = asp.telefono || ''
  formContacto.ciudad = asp.ciudad || ''
  formContacto.direccion = asp.direccion || ''
  await sincronizarUbicacionDesdeTexto(asp.ciudad)
}

watch(
  () => authStore.mostrarConfigAspirante,
  async (abierto) => {
    if (abierto) {
      tabActiva.value = 'contacto'
      limpiarMensajes()
      await cargarFormularioDesdeStore()
      if (!soporteStore.infoSoporte.actualizado_en) {
        soporteStore.cargarConfiguracionSoporte()
      }
      await authStore.refrescarUsuario()
      await cargarFormularioDesdeStore()
    }
  }
)

function cerrar() {
  limpiarMensajes()
  formPassword.password_actual = ''
  formPassword.password_nuevo = ''
  formPassword.confirmacion = ''
  authStore.cerrarConfigAspirante()
}

async function guardarContacto() {
  limpiarMensajes()
  if (!formContacto.correo) {
    mensajeError.value = 'El correo electrónico es obligatorio.'
    return
  }

  const depObj = departamentos.value.find((d) => String(d.id) === String(departamentoId.value))
  const ciudadCompuesta = depObj && ciudadSeleccionada.value
    ? `${depObj.name}, ${ciudadSeleccionada.value}`
    : formContacto.ciudad

  guardando.value = true
  try {
    const res = await authStore.actualizarPerfil({
      correo: formContacto.correo,
      telefono: formContacto.telefono || null,
      ciudad: ciudadCompuesta || null,
      direccion: formContacto.direccion || null,
    })
    formContacto.ciudad = ciudadCompuesta || ''
    mensajeExito.value = res?.mensaje || 'Datos de contacto actualizados correctamente.'
  } catch (err) {
    mensajeError.value =
      err.response?.data?.error ||
      Object.values(err.response?.data?.errors || {})?.[0]?.[0] ||
      'No fue posible guardar los cambios.'
  } finally {
    guardando.value = false
  }
}

async function cambiarPassword() {
  limpiarMensajes()
  if (formPassword.password_nuevo.length < 8) {
    mensajeError.value = 'La nueva contraseña debe tener al menos 8 caracteres.'
    return
  }
  if (formPassword.password_nuevo !== formPassword.confirmacion) {
    mensajeError.value = 'La confirmación de la nueva contraseña no coincide.'
    return
  }

  guardando.value = true
  try {
    const res = await authStore.actualizarPerfil({
      password_actual: formPassword.password_actual,
      password_nuevo: formPassword.password_nuevo,
    })
    mensajeExito.value = res?.mensaje || 'Contraseña actualizada exitosamente.'
    formPassword.password_actual = ''
    formPassword.password_nuevo = ''
    formPassword.confirmacion = ''
  } catch (err) {
    mensajeError.value =
      err.response?.data?.error ||
      Object.values(err.response?.data?.errors || {})?.[0]?.[0] ||
      'No fue posible actualizar la contraseña.'
  } finally {
    guardando.value = false
  }
}
</script>

<style scoped>
.asp-modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.35);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  z-index: 2000;
}

.asp-modal-card {
  background: #ffffff;
  border-radius: 16px;
  width: 100%;
  max-width: 620px;
  max-height: 92vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: 0 24px 48px -12px rgba(11, 28, 48, 0.25);
  border: 1px solid #e2e8f0;
}

.asp-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem;
  background: linear-gradient(135deg, #0b1c30 0%, #162c47 100%);
  color: #ffffff;
}

.asp-header-left {
  display: flex;
  align-items: center;
  gap: 0.9rem;
}

.asp-avatar {
  width: 46px;
  height: 46px;
  border-radius: 50%;
  background: #c20e1a;
  color: #ffffff;
  font-weight: 700;
  font-size: 1rem;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.asp-badge-tag {
  display: inline-block;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #fca5a5;
  text-transform: uppercase;
}

.asp-modal-title {
  margin: 0.1rem 0 0;
  font-size: 1.15rem;
  font-weight: 700;
}

.asp-modal-sub {
  margin: 0.15rem 0 0;
  font-size: 0.82rem;
  color: #cbd5e1;
}

.asp-btn-close {
  background: rgba(255, 255, 255, 0.12);
  border: none;
  color: #ffffff;
  width: 34px;
  height: 34px;
  border-radius: 8px;
  font-size: 1.4rem;
  line-height: 1;
  cursor: pointer;
}
.asp-btn-close:hover {
  background: rgba(255, 255, 255, 0.22);
}

.asp-tabs {
  display: flex;
  border-bottom: 1px solid #e2e8f0;
  background: #f8fafc;
  padding: 0 1.5rem;
  gap: 1.25rem;
}

.asp-tab-btn {
  background: none;
  border: none;
  padding: 0.85rem 0.25rem;
  font-size: 0.9rem;
  font-weight: 600;
  color: #64748b;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  transition: all 0.18s ease;
}

.asp-tab-btn.active {
  color: #c20e1a;
  border-bottom-color: #c20e1a;
}

.asp-modal-body {
  padding: 1.25rem 1.5rem 1.5rem;
  overflow-y: auto;
}

.asp-alert {
  padding: 0.75rem 1rem;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 500;
  margin-bottom: 1rem;
}
.asp-alert-success {
  background: #dcfce7;
  color: #166534;
  border: 1px solid #bbf7d0;
}
.asp-alert-error {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.asp-locked-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1rem 1.1rem;
  margin-bottom: 1.25rem;
}

.asp-section-head {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
  color: #0b1c30;
}
.asp-section-head h3 {
  margin: 0;
  font-size: 0.92rem;
  font-weight: 700;
}
.asp-icon-lock {
  width: 17px;
  height: 17px;
  color: #c20e1a;
}

.asp-readonly-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.75rem 1rem;
}

.asp-ro-item {
  display: flex;
  flex-direction: column;
}
.asp-ro-label {
  font-size: 0.74rem;
  color: #64748b;
}
.asp-ro-value {
  font-size: 0.88rem;
  color: #0b1c30;
}

.asp-support-notice {
  margin-top: 0.85rem;
  padding-top: 0.75rem;
  border-top: 1px dashed #cbd5e1;
}
.asp-support-notice p {
  margin: 0 0 0.5rem;
  font-size: 0.78rem;
  color: #475569;
  line-height: 1.4;
}

.asp-support-links {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.asp-support-chip {
  display: inline-flex;
  align-items: center;
  padding: 0.32rem 0.65rem;
  border-radius: 6px;
  font-size: 0.76rem;
  font-weight: 600;
  text-decoration: none;
  background: #eff6ff;
  color: #1e40af;
  border: 1px solid #bfdbfe;
}
.asp-chip-whatsapp {
  background: #dcfce7;
  color: #166534;
  border-color: #bbf7d0;
}

.asp-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.asp-form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.85rem;
}

.asp-field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.asp-field-full {
  grid-column: 1 / -1;
}
.asp-field label {
  font-size: 0.82rem;
  font-weight: 600;
  color: #334155;
}
.asp-field input,
.asp-field select {
  width: 100%;
  box-sizing: border-box;
  min-width: 0;
  padding: 0.6rem 0.8rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 0.9rem;
  color: #0f172a;
  background-color: #ffffff;
  transition: border-color 0.15s ease;
}
.asp-field input:focus,
.asp-field select:focus {
  outline: none;
  border-color: #c20e1a;
}
.asp-field select:disabled {
  background-color: #f1f5f9;
  color: #64748b;
  cursor: not-allowed;
}

.asp-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  margin-top: 0.35rem;
}

.asp-btn-secondary {
  padding: 0.6rem 1rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #475569;
  font-weight: 600;
  font-size: 0.88rem;
  cursor: pointer;
}
.asp-btn-primary {
  padding: 0.6rem 1.2rem;
  border-radius: 8px;
  border: none;
  background: #c20e1a;
  color: #ffffff;
  font-weight: 600;
  font-size: 0.88rem;
  cursor: pointer;
}
.asp-btn-primary:hover:not(:disabled) {
  background: #9b1d1c;
}
.asp-btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

@media (max-width: 560px) {
  .asp-modal-backdrop {
    padding: 0.65rem;
  }
  .asp-modal-header {
    padding: 1rem 1.1rem;
  }
  .asp-modal-title {
    font-size: 1.02rem;
  }
  .asp-tabs {
    padding: 0 1rem;
    gap: 0.85rem;
    overflow-x: auto;
  }
  .asp-tab-btn {
    white-space: nowrap;
    font-size: 0.84rem;
  }
  .asp-modal-body {
    padding: 1rem 1.1rem 1.25rem;
  }
  .asp-readonly-grid,
  .asp-form-grid {
    grid-template-columns: 1fr;
  }
  .asp-support-chip {
    width: 100%;
    justify-content: center;
  }
  .asp-form-actions {
    flex-direction: column-reverse;
    align-items: stretch;
  }
  .asp-form-actions > button {
    width: 100%;
    text-align: center;
  }
}
</style>
