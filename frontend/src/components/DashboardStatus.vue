<template>
  <div class="sia-dashboard">
    <header class="sia-header">
      <div class="badge">SIA - Educación Continua</div>
      <h1>Panel de Control de Arquitectura</h1>
      <p class="subtitle">Conectado a Laravel 11 API (PHP 8.4) & PostgreSQL 17.11</p>
    </header>

    <div class="sia-card">
      <div class="status-row">
        <span class="status-indicator active"></span>
        <strong>Servidor API:</strong>
        <span class="status-value">{{ apiStatus || 'Verificando conexión...' }}</span>
      </div>
      <div class="status-row">
        <span class="status-indicator active"></span>
        <strong>Motor de Base de Datos:</strong>
        <span class="status-value">PostgreSQL 17.11 (sia_educacion_continua)</span>
      </div>
    </div>

    <section class="catalog-section">
      <div class="section-title">
        <h2>Catálogos Semilla Cargados</h2>
        <button class="btn-refresh" @click="catalogosStore.cargarCatalogos" :disabled="catalogosStore.cargando">
          {{ catalogosStore.cargando ? 'Consultando...' : 'Recargar Catálogos' }}
        </button>
      </div>

      <div v-if="catalogosStore.error" class="error-box">
        ⚠️ {{ catalogosStore.error }}
      </div>

      <div class="grid-catalogs">
        <article class="cat-card">
          <h3>Roles ({{ catalogosStore.roles.length }})</h3>
          <ul>
            <li v-for="r in catalogosStore.roles" :key="r.rol_id">
              <span class="id-tag">#{{ r.rol_id }}</span> {{ r.nombre }}
            </li>
          </ul>
        </article>

        <article class="cat-card">
          <h3>Tipos de Aspirante ({{ catalogosStore.tiposAspirantes.length }})</h3>
          <ul>
            <li v-for="t in catalogosStore.tiposAspirantes" :key="t.tipo_aspirante_id">
              <span class="id-tag">#{{ t.tipo_aspirante_id }}</span> {{ t.nombre }}
            </li>
          </ul>
        </article>

        <article class="cat-card">
          <h3>Tipos de Documento ({{ catalogosStore.tiposDocumento.length }})</h3>
          <ul>
            <li v-for="d in catalogosStore.tiposDocumento" :key="d.tipo_documento_id">
              <span class="id-tag">#{{ d.tipo_documento_id }}</span> {{ d.nombre }}
            </li>
          </ul>
        </article>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useCatalogosStore } from '../stores/catalogos'
import apiClient from '../services/api'

const catalogosStore = useCatalogosStore()
const apiStatus = ref('')

async function checkApiHealth() {
  try {
    const res = await apiClient.get('/health')
    apiStatus.value = `${res.data.sistema} [BD: ${res.data.database}]`
  } catch (err) {
    apiStatus.value = 'Sin conexión directa con el backend API'
  }
}

onMounted(() => {
  checkApiHealth()
  catalogosStore.cargarCatalogos()
})
</script>

<style scoped>
.sia-dashboard {
  max-width: 960px;
  margin: 0 auto;
  padding: 2.5rem 1.5rem;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  color: #1f2937;
}

.sia-header {
  text-align: center;
  margin-bottom: 2rem;
}

.badge {
  display: inline-block;
  padding: 0.35rem 0.85rem;
  background-color: #e0e7ff;
  color: #3730a3;
  font-size: 0.75rem;
  font-weight: 700;
  border-radius: 9999px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 0.5rem;
}

.sia-header h1 {
  font-size: 2rem;
  font-weight: 800;
  color: #111827;
  margin: 0.25rem 0;
}

.subtitle {
  color: #6b7280;
  font-size: 0.95rem;
}

.sia-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 1.25rem 1.75rem;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  margin-bottom: 2rem;
}

.status-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.5rem 0;
  font-size: 0.95rem;
}

.status-indicator {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #9ca3af;
}

.status-indicator.active {
  background: #10b981;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}

.status-value {
  color: #047857;
  font-family: monospace;
  font-size: 0.9rem;
}

.section-title {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.section-title h2 {
  font-size: 1.25rem;
  color: #1f2937;
  margin: 0;
}

.btn-refresh {
  background: #2563eb;
  color: white;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.85rem;
  transition: background 0.2s;
}

.btn-refresh:hover:not(:disabled) {
  background: #1d4ed8;
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error-box {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  margin-bottom: 1rem;
  font-size: 0.9rem;
}

.grid-catalogs {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.25rem;
}

.cat-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 1.25rem;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
}

.cat-card h3 {
  font-size: 1rem;
  font-weight: 700;
  color: #374151;
  margin-top: 0;
  margin-bottom: 0.75rem;
  border-bottom: 1px solid #f3f4f6;
  padding-bottom: 0.5rem;
}

.cat-card ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.cat-card li {
  padding: 0.4rem 0;
  font-size: 0.88rem;
  color: #4b5563;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.id-tag {
  background: #f3f4f6;
  color: #6b7280;
  font-size: 0.75rem;
  font-weight: 600;
  padding: 0.15rem 0.4rem;
  border-radius: 4px;
}
</style>
