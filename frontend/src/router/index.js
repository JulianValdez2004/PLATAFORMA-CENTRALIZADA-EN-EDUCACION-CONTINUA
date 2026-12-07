import { createRouter, createWebHistory } from 'vue-router'
import CatalogoView from '../views/CatalogoView.vue'
import LoginView from '../views/LoginView.vue'
import RegistroView from '../views/RegistroView.vue'
import AdminDashboardView from '../views/AdminDashboardView.vue'
import AdminResumenSection from '../components/admin/AdminResumenSection.vue'
import AdminOfertasSection from '../components/admin/AdminOfertasSection.vue'
import AdminOfertaDetalleView from '../components/admin/AdminOfertaDetalleView.vue'
import AdminUsuariosSection from '../components/admin/AdminUsuariosSection.vue'
import AdminAspirantesSection from '../components/admin/AdminAspirantesSection.vue'
import AdminDocentesSection from '../components/admin/AdminDocentesSection.vue'
import AdminInscripcionesSection from '../components/admin/AdminInscripcionesSection.vue'
import AdminDevolucionesSection from '../components/admin/AdminDevolucionesSection.vue'
import AdminParametrosSection from '../components/admin/AdminParametrosSection.vue'
import AdminConfiguracionSection from '../components/admin/AdminConfiguracionSection.vue'
import AdminPlaceholderSection from '../components/admin/AdminPlaceholderSection.vue'
import InscripcionCursoView from '../views/InscripcionCursoView.vue'
import MisInscripcionesView from '../views/MisInscripcionesView.vue'

const routes = [
  {
    path: '/',
    name: 'catalogo',
    component: CatalogoView,
    meta: {
      title: 'Oferta Educación Continua | Educación Continua - Univalle Palmira',
    },
  },
  {
    path: '/mis-inscripciones',
    name: 'mis-inscripciones',
    component: MisInscripcionesView,
    meta: {
      title: 'Mis Inscripciones | SIA Educación Continua - Univalle Palmira',
      requiresAuth: true,
    },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: {
      title: 'Iniciar Sesión | SIA Educación Continua - Univalle Palmira',
      guestOnly: true,
    },
  },
  {
    path: '/registro',
    name: 'registro',
    component: RegistroView,
    meta: {
      title: 'Registro de Aspirante | SIA Educación Continua - Univalle Palmira',
      guestOnly: true,
    },
  },
  {
    path: '/inscripcion/:ofertaId',
    name: 'inscripcion-curso',
    component: InscripcionCursoView,
    meta: {
      title: 'Formulario de Inscripción | SIA Educación Continua - Univalle Palmira',
      requiresAuth: true,
    },
  },
  {
    path: '/admin',
    component: AdminDashboardView,
    meta: {
      requiresAuth: true,
      role: 'administrador',
    },
    children: [
      {
        path: '',
        name: 'admin-root',
        redirect: '/admin/resumen',
      },
      {
        path: 'resumen',
        name: 'admin-resumen',
        component: AdminResumenSection,
        meta: {
          title: 'Resumen Institucional | SIA Educación Continua - Univalle Palmira',
          seccion: 'resumen',
          breadcrumb: 'ADMINISTRACIÓN / RESUMEN',
          pageTitle: 'Panel de control',
        },
      },
      {
        path: 'programas',
        name: 'admin-programas',
        component: AdminOfertasSection,
        meta: {
          title: 'Ofertas y Programas Académicos | SIA Educación Continua - Univalle Palmira',
          seccion: 'programas',
          breadcrumb: 'GESTIÓN GENERAL / OFERTAS Y PROGRAMAS',
          pageTitle: 'Ofertas y Programas Académicos',
        },
      },
      {
        path: 'programas/:id',
        name: 'admin-programa-detalle',
        component: AdminOfertaDetalleView,
        meta: {
          title: 'Detalle de Oferta Educación Continua | SIA Educación Continua - Univalle Palmira',
          seccion: 'programas',
          breadcrumb: 'GESTIÓN GENERAL / OFERTAS Y PROGRAMAS / DETALLE',
          pageTitle: 'Detalle y Métricas del Programa',
        },
      },
      {
        path: 'usuarios',
        name: 'admin-usuarios',
        component: AdminUsuariosSection,
        meta: {
          title: 'Gestión de Usuarios y Roles | SIA Educación Continua - Univalle Palmira',
          seccion: 'usuarios',
          breadcrumb: 'ADMINISTRACIÓN / USUARIOS Y ROLES',
          pageTitle: 'Gestión de Usuarios y Roles',
        },
      },
      {
        path: 'aspirantes',
        name: 'admin-aspirantes',
        component: AdminAspirantesSection,
        meta: {
          title: 'Gestión de Aspirantes | SIA Educación Continua - Univalle Palmira',
          seccion: 'aspirantes',
          breadcrumb: 'GESTIÓN GENERAL / ASPIRANTES',
          pageTitle: 'Gestión de Aspirantes',
        },
      },
      {
        path: 'docentes',
        name: 'admin-docentes',
        component: AdminDocentesSection,
        meta: {
          title: 'Gestión de Docentes | SIA Educación Continua - Univalle Palmira',
          seccion: 'docentes',
          breadcrumb: 'GESTIÓN GENERAL / DOCENTES',
          pageTitle: 'Gestión de Docentes',
        },
      },
      {
        path: 'inscripciones',
        name: 'admin-inscripciones',
        component: AdminInscripcionesSection,
        meta: {
          title: 'Inscripciones y Documentos | SIA Educación Continua - Univalle Palmira',
          seccion: 'inscripciones',
          breadcrumb: 'GESTIÓN GENERAL / INSCRIPCIONES',
          pageTitle: 'Gestión de Inscripciones y Documentos',
        },
      },
      {
        path: 'devoluciones',
        name: 'admin-devoluciones',
        component: AdminDevolucionesSection,
        meta: {
          title: 'Devolución de Dinero | SIA Educación Continua - Univalle Palmira',
          seccion: 'devoluciones',
          breadcrumb: 'GESTIÓN GENERAL / DEVOLUCIÓN DE DINERO',
          pageTitle: 'Devolución de Dinero',
        },
      },
      {
        path: 'parametros',
        name: 'admin-parametros',
        component: AdminParametrosSection,
        meta: {
          title: 'Parámetros Académicos | SIA Educación Continua - Univalle Palmira',
          seccion: 'parametros',
          breadcrumb: 'ADMINISTRACIÓN / PARÁMETROS ACADÉMICOS',
          pageTitle: 'Parámetros Académicos',
        },
      },
      {
        path: 'reportes',
        name: 'admin-reportes',
        component: AdminPlaceholderSection,
        meta: {
          title: 'Reportes Institucionales | SIA Educación Continua - Univalle Palmira',
          seccion: 'reportes',
          breadcrumb: 'SISTEMA / REPORTES',
          pageTitle: 'Reportes Consolidados',
        },
      },
      {
        path: 'configuracion',
        name: 'admin-configuracion',
        component: AdminConfiguracionSection,
        meta: {
          title: 'Configuración del Sistema | SIA Educación Continua - Univalle Palmira',
          seccion: 'configuracion',
          breadcrumb: 'SISTEMA / CONFIGURACIÓN',
          pageTitle: 'Configuración del Sistema',
        },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior() {
    return { top: 0 }
  },
})

router.beforeEach((to, from, next) => {
  if (to.meta.title) {
    document.title = to.meta.title
  }

  const token = localStorage.getItem('sia_token')
  const user = JSON.parse(localStorage.getItem('sia_user') || 'null')
  const rol = (user?.perfil_activo || (typeof user?.rol === 'string' ? user?.rol : user?.rol?.nombre) || '').toLowerCase()
  const esAdmin = ['administrador', 'superadmin', 'coordinador_educacion_continua', 'analista_financiero'].includes(rol)
  const esMonitor = ['monitor', 'revisor_documental'].includes(rol)
  const esPersonalStaff = esAdmin || esMonitor

  // 1. Proteger rutas que requieren autenticación
  const requiereAuth = to.matched.some(record => record.meta.requiresAuth)
  const requiereRolAdmin = to.matched.some(record => record.meta.role === 'administrador')

  if (requiereAuth) {
    if (!token) {
      return next({ name: 'login', query: { redirect: to.fullPath } })
    }
    // Proteger ruta de panel administrativo contra roles no autorizados (ej. aspirante)
    if (requiereRolAdmin && !esPersonalStaff) {
      return next({ name: 'catalogo' })
    }

    // Si es monitor, validar que la sección solicitada esté autorizada en sus permisos
    if (esMonitor && to.path.startsWith('/admin')) {
      const seccion = to.meta.seccion || to.path.split('/')[2]
      if (seccion === 'configuracion') {
        return next()
      }
      const perms = Array.isArray(user?.monitor?.permisos) && user?.monitor?.permisos.length > 0
        ? user.monitor.permisos
        : ['resumen', 'inscripciones', 'aspirantes']
      const exclusivoAdmin = ['usuarios', 'parametros', 'reportes']

      if (seccion && (exclusivoAdmin.includes(seccion) || !perms.includes(seccion))) {
        const primeraPermitida = perms[0] || 'resumen'
        return next({ path: `/admin/${primeraPermitida}` })
      }
    }
  }

  // 2. Si ya hay sesión activa y se intenta acceder a login o registro, redirigir según rol
  if (to.meta.guestOnly && token) {
    if (esAdmin) {
      return next({ path: '/admin/resumen' })
    }
    if (esMonitor) {
      const perms = user?.monitor?.permisos || ['resumen']
      return next({ path: `/admin/${perms[0] || 'resumen'}` })
    }
    return next({ name: 'catalogo' })
  }

  next()
})

export default router
