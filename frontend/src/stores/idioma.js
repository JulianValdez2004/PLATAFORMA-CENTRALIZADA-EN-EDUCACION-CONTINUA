import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

const STORAGE_KEY = 'sia_idioma'

const mensajes = {
  es: {
    // Header & Navigation
    nav_ofertas: 'Oferta Educación Continua',
    nav_mis_inscripciones: 'Mis Inscripciones',
    nav_ayuda: 'Ayuda y Soporte',
    nav_iniciar_sesion: 'INICIAR SESIÓN',
    nav_registrarme: 'REGISTRARME',
    nav_notificaciones: 'Notificaciones',
    nav_sin_notificaciones: 'No tienes notificaciones pendientes.',
    nav_marcar_todas: 'Marcar todas como leídas',
    nav_panel_admin: 'Panel administrativo',
    nav_panel_monitor: 'Panel operativo',
    nav_configuracion_perfil: 'Configuración de Perfil',
    nav_cerrar_sesion: 'Cerrar sesión',
    lang_label: 'ES',
    lang_tooltip: 'Idioma: Español (clic para cambiar a Inglés)',

    // Footer
    footer_campus: 'SECCIONAL PALMIRA',
    footer_desc: 'Plataforma Centralizada de Gestión Académica y Liquidación de Educación Continua.',
    footer_sede_title: 'Seccional Palmira',
    footer_areas_title: 'Educación Continua',
    footer_area_1: 'Cursos de Actualización',
    footer_area_2: 'Diplomados Profesionales',
    footer_area_3: 'Talleres y Certificaciones',
    footer_area_4: 'Programas Preicfes',
    footer_acceso_title: 'Acceso Rápido',
    footer_portal_login: 'Portal de Usuarios (Login)',
    footer_centro_soporte: 'Centro de Soporte',
    footer_vigilada: 'Vigilada Mineducación',
    footer_copyright: '© 2026 Universidad del Valle - Seccional Palmira. Todos los derechos reservados.',

    // Catálogo / Oferta Académica
    cat_quote: 'Educación para seguir creciendo',
    cat_todos: 'Todos',
    cat_cursos: 'Cursos',
    cat_diplomados: 'Diplomados',
    cat_talleres: 'Talleres',
    cat_preicfes: 'Preicfes',
    cat_explorar: 'EXPLORAR',
    cat_title: 'Explora nuestros cursos',
    cat_subtitle: 'Formación continua con respaldo institucional de la Universidad del Valle - Seccional Palmira.',
    cat_buscar_placeholder: 'Buscar programas, cursos, diplomados o docentes...',
    cat_limpiar_filtros: 'Limpiar filtros',
    cat_modalidad: 'Modalidad',
    cat_todas: 'Todas',
    cat_area: 'Área de conocimiento',
    cat_periodo: 'Periodo académico',
    cat_ver_detalle: 'Ver programa',
    cat_inscribirme: 'Inscribirme',
    cat_sin_resultados: 'No se encontraron programas académicos con los filtros aplicados.',
    cat_horas: 'horas',
    cat_inversion: 'Inversión',
    cat_cupos: 'Cupos disponibles',

    // Login
    login_title: 'Iniciar Sesión',
    login_subtitle: 'Accede con tu cuenta institucional o de aspirante',
    login_correo: 'Correo electrónico',
    login_password: 'Contraseña',
    login_olvide: '¿Olvidaste tu contraseña?',
    login_btn: 'Ingresar a la Plataforma',
    login_no_cuenta: '¿No tienes una cuenta de aspirante?',
    login_crear_cuenta: 'Crear cuenta de participante',

    // Mis Inscripciones
    ins_title: 'Mis Inscripciones',
    ins_subtitle: 'Consulta el estado de tus solicitudes, pagos y certificados.',
    ins_total: 'Total Inscripciones',
    ins_pendientes: 'En Revisión',
    ins_aprobadas: 'Inscrito',
    ins_devueltas: 'Por Corregir',
    ins_rechazadas: 'Rechazadas',
  },
  en: {
    // Header & Navigation
    nav_ofertas: 'Academic Offerings',
    nav_mis_inscripciones: 'My Enrollments',
    nav_ayuda: 'Help & Support',
    nav_iniciar_sesion: 'SIGN IN',
    nav_registrarme: 'REGISTER',
    nav_notificaciones: 'Notifications',
    nav_sin_notificaciones: 'You have no pending notifications.',
    nav_marcar_todas: 'Mark all as read',
    nav_panel_admin: 'Admin Dashboard',
    nav_panel_monitor: 'Operations Dashboard',
    nav_configuracion_perfil: 'Profile Settings',
    nav_cerrar_sesion: 'Sign out',
    lang_label: 'EN',
    lang_tooltip: 'Language: English (click to switch to Spanish)',

    // Footer
    footer_campus: 'PALMIRA CAMPUS',
    footer_desc: 'Centralized Academic Management and Billing Platform for Continuing Education.',
    footer_sede_title: 'Palmira Campus',
    footer_areas_title: 'Continuing Education',
    footer_area_1: 'Refresher Courses',
    footer_area_2: 'Professional Diplomas',
    footer_area_3: 'Workshops & Certifications',
    footer_area_4: 'Pre-ICFES Programs',
    footer_acceso_title: 'Quick Access',
    footer_portal_login: 'User Portal (Login)',
    footer_centro_soporte: 'Support Center',
    footer_vigilada: 'Supervised by Mineducación',
    footer_copyright: '© 2026 Universidad del Valle - Palmira Campus. All rights reserved.',

    // Catálogo / Oferta Académica
    cat_quote: 'Education to keep growing',
    cat_todos: 'All',
    cat_cursos: 'Courses',
    cat_diplomados: 'Diplomas',
    cat_talleres: 'Workshops',
    cat_preicfes: 'Preicfes',
    cat_explorar: 'EXPLORE',
    cat_title: 'Explore our courses',
    cat_subtitle: 'Continuing education backed by Universidad del Valle - Palmira Campus.',
    cat_buscar_placeholder: 'Search programs, courses, diplomas or instructors...',
    cat_limpiar_filtros: 'Clear filters',
    cat_modalidad: 'Modality',
    cat_todas: 'All',
    cat_area: 'Knowledge Area',
    cat_periodo: 'Academic Term',
    cat_ver_detalle: 'View Program',
    cat_inscribirme: 'Enroll Now',
    cat_sin_resultados: 'No academic programs matched the applied filters.',
    cat_horas: 'hours',
    cat_inversion: 'Tuition',
    cat_cupos: 'Available seats',

    // Login
    login_title: 'Sign In',
    login_subtitle: 'Access with your institutional or applicant account',
    login_correo: 'Email address',
    login_password: 'Password',
    login_olvide: 'Forgot your password?',
    login_btn: 'Sign In to Platform',
    login_no_cuenta: "Don't have an applicant account?",
    login_crear_cuenta: 'Create participant account',

    // Mis Inscripciones
    ins_title: 'My Enrollments',
    ins_subtitle: 'Check the status of your applications, payments, and certificates.',
    ins_total: 'Total Enrollments',
    ins_pendientes: 'Under Review',
    ins_aprobadas: 'Enrolled',
    ins_devueltas: 'Needs Correction',
    ins_rechazadas: 'Rejected',
  },
}

export const useIdiomaStore = defineStore('idioma', () => {
  const guardado = typeof window !== 'undefined' ? window.localStorage.getItem(STORAGE_KEY) : null
  const idioma = ref(guardado === 'en' ? 'en' : 'es')

  const esIngles = computed(() => idioma.value === 'en')

  function alternarIdioma() {
    idioma.value = idioma.value === 'es' ? 'en' : 'es'
    if (typeof window !== 'undefined') {
      window.localStorage.setItem(STORAGE_KEY, idioma.value)
    }
  }

  function t(clave) {
    return mensajes[idioma.value]?.[clave] ?? mensajes.es[clave] ?? clave
  }

  return {
    idioma,
    esIngles,
    alternarIdioma,
    t,
  }
})
