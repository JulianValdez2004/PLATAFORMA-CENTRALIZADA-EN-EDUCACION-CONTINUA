import { createRouter, createWebHistory } from 'vue-router'
import CatalogoView from '../views/CatalogoView.vue'
import LoginView from '../views/LoginView.vue'
import RegistroView from '../views/RegistroView.vue'
import AdminDashboardView from '../views/AdminDashboardView.vue'

const routes = [
  {
    path: '/',
    name: 'catalogo',
    component: CatalogoView,
    meta: {
      title: 'Oferta Académica | Educación Continua - Univalle Palmira',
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
    path: '/admin',
    name: 'admin-dashboard',
    component: AdminDashboardView,
    meta: {
      title: 'Panel de Administración | SIA Educación Continua - Univalle Palmira',
      requiresAuth: true,
      role: 'administrador',
    },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
]

const router = createRouter({
  history: createWebHistory(),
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

  // 1. Proteger ruta que requiere autenticación
  if (to.meta.requiresAuth) {
    if (!token) {
      return next({ name: 'login', query: { redirect: to.fullPath } })
    }
    // Proteger ruta de administrador contra roles no autorizados (ej. aspirante)
    if (to.meta.role === 'administrador' && !esAdmin) {
      return next({ name: 'catalogo' })
    }
  }

  // 2. Si ya hay sesión activa y se intenta acceder a login o registro, redirigir según rol
  if (to.meta.guestOnly && token) {
    if (esAdmin) {
      return next({ name: 'admin-dashboard' })
    }
    return next({ name: 'catalogo' })
  }

  next()
})

export default router
