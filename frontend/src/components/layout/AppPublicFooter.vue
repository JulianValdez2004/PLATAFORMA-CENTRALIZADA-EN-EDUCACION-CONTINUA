<template>
  <footer class="official-footer">
    <div class="footer-container">
      <div class="footer-col brand-col">
        <div class="footer-brand" @click="irAlCatalogo" role="button" tabindex="0">
          <img :src="logoUnivalleUrl" alt="Universidad del Valle - Seccional Palmira" class="footer-logo" />
          <div>
            <h3>Universidad del Valle</h3>
            <span class="campus-white">{{ idiomaStore.t('footer_campus') }}</span>
          </div>
        </div>
        <p class="footer-subtext">
          {{ idiomaStore.t('footer_desc') }}
        </p>
      </div>

      <div class="footer-col">
        <h4>{{ idiomaStore.t('footer_sede_title') }}</h4>
        <address>
          {{ soporteStore.infoSoporte.direccion }}<br />
          PBX: {{ soporteStore.infoSoporte.telefono_pbx }}<br />
          {{ soporteStore.infoSoporte.correo_soporte }}
        </address>
      </div>

      <div class="footer-col">
        <h4>{{ idiomaStore.t('footer_areas_title') }}</h4>
        <p>{{ idiomaStore.t('footer_area_1') }}</p>
        <p>{{ idiomaStore.t('footer_area_2') }}</p>
        <p>{{ idiomaStore.t('footer_area_3') }}</p>
      </div>

      <div class="footer-col">
        <h4>{{ idiomaStore.t('footer_acceso_title') }}</h4>
        <router-link to="/login" class="footer-link">{{ idiomaStore.t('footer_portal_login') }}</router-link>
        <router-link to="/registro" class="footer-link">{{ idiomaStore.t('nav_registrarme') }}</router-link>
        <router-link to="/mis-inscripciones" class="footer-link">{{ idiomaStore.t('nav_mis_inscripciones') }}</router-link>
        <a
          :href="soporteStore.infoSoporte.url_politica_datos || 'https://www.univalle.edu.co/politica-de-tratamiento-de-la-informacion-personal'"
          target="_blank"
          rel="noopener noreferrer"
          class="footer-link"
        >
          Política de Tratamiento de la Información Personal
        </a>
        <span class="cert-status">{{ idiomaStore.t('footer_vigilada') }}</span>
      </div>
    </div>

    <div class="footer-bottom-line">
      <p>{{ idiomaStore.t('footer_copyright') }}</p>
    </div>
  </footer>
</template>

<script setup>
import { onMounted } from 'vue'
const logoUnivalleUrl = `${import.meta.env.BASE_URL}logo-univalle-seccional-palmira.png`
import { useRouter } from 'vue-router'
import { useSoporteStore } from '../../stores/soporte'
import { useIdiomaStore } from '../../stores/idioma'

const router = useRouter()
const soporteStore = useSoporteStore()
const idiomaStore = useIdiomaStore()

onMounted(() => {
  if (!soporteStore.infoSoporte.actualizado_en) {
    soporteStore.cargarConfiguracionSoporte()
  }
})

function irAlCatalogo() {
  router.push('/')
}
</script>

<style scoped>
.official-footer {
  background: #0f172a;
  color: #ffffff;
  padding: 3rem 0 1.5rem;
  margin-top: auto;
  border-top: 4px solid #c20e1a;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.footer-container {
  max-width: 1440px;
  margin: 0 auto;
  padding: 0 2rem;
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1fr;
  gap: 3rem;
}

.footer-brand {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1rem;
  cursor: pointer;
}

.footer-logo {
  height: 48px;
  filter: brightness(0) invert(1);
}

.footer-brand h3 {
  font-size: 1.2rem;
  font-weight: 700;
  line-height: 1.2;
  margin: 0;
  color: #ffffff;
}

/* Reemplazado color amarillo por blanco puro institucional */
.campus-white {
  font-size: 0.8rem;
  font-weight: 800;
  color: #ffffff !important;
  letter-spacing: 0.08em;
  display: block;
  margin-top: 2px;
}

.footer-subtext {
  font-size: 0.85rem;
  color: #94a3b8;
  line-height: 1.5;
  margin: 0;
}

.footer-col h4 {
  font-size: 0.95rem;
  font-weight: 700;
  margin: 0 0 1rem 0;
  color: #ffffff;
  border-bottom: 2px solid #c20e1a;
  padding-bottom: 0.35rem;
  display: inline-block;
}

.footer-col address,
.footer-col p {
  font-size: 0.85rem;
  color: #94a3b8;
  line-height: 1.6;
  font-style: normal;
  margin: 0 0 0.35rem 0;
}

.footer-link {
  display: block;
  font-size: 0.85rem;
  color: #94a3b8;
  text-decoration: none;
  margin-bottom: 0.5rem;
  transition: color 0.15s ease;
}

.footer-link:hover {
  color: #ffffff;
}

.cert-status {
  display: inline-block;
  margin-top: 0.5rem;
  font-size: 0.75rem;
  color: #64748b;
  font-style: italic;
}

.footer-bottom-line {
  max-width: 1440px;
  margin: 2.5rem auto 0;
  padding: 1.5rem 2rem 0;
  border-top: 1px solid #1e293b;
  text-align: center;
  font-size: 0.8rem;
  color: #64748b;
}

.footer-bottom-line p {
  margin: 0;
}

@media (max-width: 1024px) {
  .footer-container {
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
  }
}

@media (max-width: 640px) {
  .footer-container {
    grid-template-columns: 1fr;
    gap: 1.75rem;
  }
}
</style>
