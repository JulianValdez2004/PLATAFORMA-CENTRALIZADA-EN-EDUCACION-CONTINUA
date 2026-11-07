import { createRouter, createWebHistory } from 'vue-router'
import CatalogoView from '../views/CatalogoView.vue'
import LoginView from '../views/LoginView.vue'
import RegistroView from '../views/RegistroView.vue'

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
    },
  },
  {
    path: '/registro',
    name: 'registro',
    component: RegistroView,
    meta: {
      title: 'Registro de Aspirante | SIA Educación Continua - Univalle Palmira',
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
  next()
})

export default router
