import { createRouter, createWebHistory } from 'vue-router'
import { useAuth } from '../stores/auth'
import AdminLayout from '../layouts/AdminLayout.vue'
import LoginView from '../views/auth/LoginView.vue'
import DashboardView from '../views/Dashboard.vue'
import TicketListView from '../views/tickets/TicketListView.vue'
import TicketCreateView from '../views/tickets/TicketCreateView.vue'
import TicketDetailView from '../views/tickets/TicketDetailView.vue'
import TicketEditView from '../views/tickets/TicketEditView.vue'
import UserListView from '../views/users/UserListView.vue'
import TechnicianListView from '../views/users/TechnicianListView.vue'
import RoleListView from '../views/users/RoleListView.vue'
import CategoryListView from '../views/categories/CategoryListView.vue'
import ProfileView from '../views/profile/ProfileView.vue'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guest: true },
  },
  {
    path: '/',
    component: AdminLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'dashboard', component: DashboardView, meta: { roles: ['admin'] } },
      { path: 'tickets', name: 'tickets.index', component: TicketListView },
      { path: 'tickets/create', name: 'tickets.create', component: TicketCreateView },
      { path: 'tickets/:id', name: 'tickets.show', component: TicketDetailView },
      { path: 'tickets/:id/edit', name: 'tickets.edit', component: TicketEditView },
      { path: 'users', name: 'users.index', component: UserListView, meta: { roles: ['admin'] } },
      { path: 'technicians', name: 'technicians.index', component: TechnicianListView, meta: { roles: ['admin'] } },
      { path: 'roles', name: 'roles.index', component: RoleListView, meta: { roles: ['admin'] } },
      { path: 'categories', name: 'categories.index', component: CategoryListView, meta: { roles: ['admin'] } },
      { path: 'profile', name: 'profile', component: ProfileView },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to) => {
  const { isAuthenticated, roleName } = useAuth()
  const homeRoute = roleName.value === 'admin' ? { name: 'dashboard' } : { name: 'tickets.index' }

  if (to.meta.requiresAuth && !isAuthenticated.value) {
    return { name: 'login' }
  }

  if (to.meta.guest && isAuthenticated.value) {
    return homeRoute
  }

  if (to.meta.roles && !to.meta.roles.includes(roleName.value)) {
    return homeRoute
  }
})

export default router