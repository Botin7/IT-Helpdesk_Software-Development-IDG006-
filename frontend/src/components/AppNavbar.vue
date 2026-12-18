<template>
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button">
          <i class="fas fa-bars"></i>
        </a>
      </li>

      <!-- ONLY VISIBLE TO ADMIN -->
      <li v-if="isAdmin" class="nav-item d-none d-sm-inline-block">
        <router-link to="/" class="nav-link">{{ t('nav.dashboard') }}</router-link>
      </li>

      <li class="nav-item d-none d-sm-inline-block">
        <router-link to="/tickets" class="nav-link">{{ t('nav.tickets') }}</router-link>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <router-link to="/tickets/create" class="nav-link text-primary font-weight-bold">
          <i class="fas fa-plus-circle mr-1"></i> {{ t('nav.newTicket') }}
        </router-link>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto align-items-center">
      <!-- Language Switcher Dropdown -->
      <li class="nav-item dropdown mr-2">
        <a
          class="nav-link btn btn-sm btn-outline-secondary px-2 py-1 d-flex align-items-center"
          data-toggle="dropdown"
          href="#"
          role="button"
          title="Change Language / ប្តូរភាសា"
        >
          <FlagIcon :code="locale" />
          <span class="font-weight-bold">{{ isKhmer ? 'ភាសាខ្មែរ' : 'English' }}</span>
          <i class="fas fa-caret-down ml-2"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
          <button
            type="button"
            class="dropdown-item d-flex justify-content-between align-items-center"
            :class="{ active: locale === 'en' }"
            @click="setLocale('en')"
          >
            <span class="d-flex align-items-center">
              <FlagIcon code="en" /> English
            </span>
            <i v-if="locale === 'en'" class="fas fa-check text-xs ml-3"></i>
          </button>
          <button
            type="button"
            class="dropdown-item d-flex justify-content-between align-items-center"
            :class="{ active: locale === 'km' }"
            @click="setLocale('km')"
          >
            <span class="d-flex align-items-center">
              <FlagIcon code="km" /> ភាសាខ្មែរ (Khmer)
            </span>
            <i v-if="locale === 'km'" class="fas fa-check text-xs ml-3"></i>
          </button>
        </div>
      </li>
      <NotificationBell />

      <!-- User Profile Dropdown -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="far fa-user-circle mr-1"></i>
          <span>{{ state.user?.name }}</span>
          <span class="badge badge-info ml-2 text-uppercase">{{ state.user?.role?.name }}</span>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
          <span class="dropdown-item dropdown-header">{{ state.user?.email }}</span>
          <div class="dropdown-divider"></div>
          <router-link to="/profile" class="dropdown-item">
            <i class="fas fa-user-cog mr-2"></i> {{ t('nav.myProfile') }}
          </router-link>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item text-danger" @click.prevent="handleLogout">
            <i class="fas fa-sign-out-alt mr-2"></i> {{ t('nav.signOut') }}
          </a>
        </div>
      </li>
    </ul>
  </nav>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuth } from '../stores/auth'
import { useI18n } from '../i18n'
import FlagIcon from './FlagIcon.vue'
import NotificationBell from './NotificationBell.vue'

const router = useRouter()
const { state, isAdmin, logout } = useAuth()
const { locale, isKhmer, setLocale, t } = useI18n()

async function handleLogout() {
  await logout()
  router.push('/login')
}
</script>