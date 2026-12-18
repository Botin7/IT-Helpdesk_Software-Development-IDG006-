<template>
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
<!-- Brand Logo -->
    <router-link :to="isAdmin ? '/' : '/tickets'" class="brand-link">
      <span class="brand-image img-circle elevation-3 bg-primary d-inline-flex align-items-center justify-content-center" style="width: 33px; height: 33px; margin-left: 0.8rem;">
        <i class="fas fa-headset text-white"></i>
      </span>
      <span class="brand-text font-weight-light ml-2">{{ t('brand') }}</span>
    </router-link>

    <!-- Sidebar -->
    <div class="sidebar">
      <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
        <div class="image">
          <div
            class="img-circle elevation-2 bg-info text-white d-flex align-items-center justify-content-center font-weight-bold"
            style="width: 34px; height: 34px;"
          >
            {{ initials }}
          </div>
        </div>
        <div class="info">
          <router-link to="/profile" class="d-block">{{ state.user?.name }}</router-link>
          <small class="text-muted">{{ state.user?.role?.display_name }}</small>
        </div>
      </div>

      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <li v-if="isAdmin" class="nav-item">
            <router-link to="/" class="nav-link" exact-active-class="active">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>{{ t('sidebar.dashboard') }}</p>
            </router-link>
          </li>

          <li class="nav-header">{{ t('sidebar.ticketManagement') }}</li>
          <li class="nav-item">
            <router-link to="/tickets" class="nav-link" active-class="active">
              <i class="nav-icon fas fa-ticket-alt"></i>
              <p>{{ t('sidebar.ticketList') }}</p>
            </router-link>
          </li>
          <li class="nav-item">
            <router-link to="/tickets/create" class="nav-link" exact-active-class="active">
              <i class="nav-icon fas fa-plus-square"></i>
              <p>{{ t('sidebar.createTicket') }}</p>
            </router-link>
          </li>

          <template v-if="isAdmin">
            <li class="nav-header">{{ t('sidebar.userManagement') }}</li>
            <li class="nav-item">
              <router-link to="/users" class="nav-link" active-class="active">
                <i class="nav-icon fas fa-users"></i>
                <p>{{ t('sidebar.users') }}</p>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/technicians" class="nav-link" active-class="active">
                <i class="nav-icon fas fa-user-shield"></i>
                <p>{{ t('sidebar.technicians') }}</p>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link to="/roles" class="nav-link" active-class="active">
                <i class="nav-icon fas fa-user-tag"></i>
                <p>{{ t('sidebar.roles') }}</p>
              </router-link>
            </li>

            <li class="nav-header">{{ t('sidebar.configuration') }}</li>
            <li class="nav-item">
              <router-link to="/categories" class="nav-link" active-class="active">
                <i class="nav-icon fas fa-tags"></i>
                <p>{{ t('sidebar.categories') }}</p>
              </router-link>
            </li>
          </template>

          <li class="nav-header">{{ t('sidebar.account') }}</li>
          <li class="nav-item">
            <router-link to="/profile" class="nav-link" active-class="active">
              <i class="nav-icon fas fa-id-card"></i>
              <p>{{ t('sidebar.myProfile') }}</p>
            </router-link>
          </li>
          <li class="nav-item">
            <a href="#" class="nav-link text-danger" @click.prevent="handleLogout">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p>{{ t('sidebar.logout') }}</p>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </aside>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'
import { useI18n } from '../i18n'

const router = useRouter()
const { state, isAdmin, logout } = useAuth()
const { t } = useI18n()


const initials = computed(() => {
  const name = state.user?.name || 'U'
  return name
    .split(' ')
    .map((n) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2)
})

async function handleLogout() {
  await logout()
  router.push('/login')
}
</script>