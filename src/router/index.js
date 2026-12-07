import { createRouter, createWebHistory } from 'vue-router'

import EventDetails from '../views/EventDetails.vue'
import EventRegistration from '../views/EventRegistration.vue'
import AdminDashboard from '../views/AdminDashboard.vue'
import AdminEvents from '../views/AdminEvents.vue'
import EventForm from '../views/EventForm.vue'
import AdminLogin from '../views/AdminLogin.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),

  routes: [
    { path: '/events/:id', name: 'EventDetails', component: EventDetails },
    { path: '/events/:id/register', name: 'EventRegistration', component: EventRegistration },

    { path: '/admin/login', name: 'AdminLogin', component: AdminLogin },

    {
      path: '/admin',
      name: 'AdminDashboard',
      component: AdminDashboard,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/events',
      name: 'AdminEvents',
      component: AdminEvents,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/events/create',
      name: 'CreateEvent',
      component: EventForm,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/events/:id/edit',
      name: 'EditEvent',
      component: EventForm,
      meta: { requiresAuth: true },
    },
  ],
})

router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('racehub_token')

  if (to.meta.requiresAuth && !token) {
    next('/admin/login')
  } else if (to.path === '/admin/login' && token) {
    next('/admin')
  } else {
    next()
  }
})

export default router
