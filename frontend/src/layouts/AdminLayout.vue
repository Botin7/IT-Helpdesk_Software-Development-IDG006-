<template>
  <div class="wrapper">
    <AppNavbar />
    <AppSidebar />

    <div class="content-wrapper">
      <router-view />
    </div>

    <AppFooter />
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import AppNavbar from '../components/AppNavbar.vue'
import AppSidebar from '../components/AppSidebar.vue'
import AppFooter from '../components/AppFooter.vue'

onMounted(() => {
  document.body.classList.remove('login-page')
  document.body.classList.add('sidebar-mini', 'layout-fixed')
})
</script>