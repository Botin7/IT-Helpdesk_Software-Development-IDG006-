<template>
  <div class="login-page" style="min-height: 100vh;">
    <div class="login-box">
      <div class="card card-outline card-primary">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span class="h2 mb-0"><b>IT</b> Helpdesk</span>
          <button
            type="button"
            class="btn btn-sm btn-outline-primary ml-auto d-flex align-items-center"
            @click="toggleLocale"
          >
            <FlagIcon :code="isKhmer ? 'en' : 'km'" />
            <span>{{ isKhmer ? 'English' : 'ភាសាខ្មែរ' }}</span>
          </button>
        </div>
        <div class="card-body">
          <p class="login-box-msg">{{ t('auth.subtitle') }}</p>

          <div v-if="errorMessage" class="alert alert-danger py-2">
            {{ errorMessage }}
          </div>

          <form @submit.prevent="handleLogin">
            <div class="input-group mb-3">
              <input
                v-model="form.email"
                type="email"
                class="form-control"
                :placeholder="t('auth.email')"
                required
              />
              <div class="input-group-append">
                <div class="input-group-text">
                  <span class="fas fa-envelope"></span>
                </div>
              </div>
            </div>

            <div class="input-group mb-3">
              <input
                v-model="form.password"
                type="password"
                class="form-control"
                :placeholder="t('auth.password')"
                required
              />
              <div class="input-group-append">
                <div class="input-group-text">
                  <span class="fas fa-lock"></span>
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" :disabled="loading">
              <span v-if="loading" class="spinner-border spinner-border-sm mr-1"></span>
              {{ t('auth.signIn') }}
            </button>
          </form>

          <hr />
          <p class="text-muted text-xs mb-2 text-center">{{ t('auth.demoHint') }}</p>
          <div class="btn-group btn-group-sm w-100">
            <button type="button" class="btn btn-outline-secondary" @click="fillDemo('admin@helpdesk.local')">Admin</button>
            <button type="button" class="btn btn-outline-secondary" @click="fillDemo('tech@helpdesk.local')">Technician</button>
            <button type="button" class="btn btn-outline-secondary" @click="fillDemo('user@helpdesk.local')">Requester</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../../stores/auth'
import { useI18n } from '../../i18n'
import FlagIcon from '../../components/FlagIcon.vue'

const router = useRouter()
const { login } = useAuth()
const { isKhmer, toggleLocale, t } = useI18n()

const form = reactive({
  email: 'admin@helpdesk.local',
  password: 'password',
})
const loading = ref(false)
const errorMessage = ref('')

function fillDemo(email) {
  form.email = email
  form.password = 'password'
}

async function handleLogin() {
  loading.value = true
  errorMessage.value = ''
  try {
    const user = await login(form)
    router.push(user.role?.name === 'admin' ? '/' : '/tickets')
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Unable to sign in. Check API connection.'
  } finally {
    loading.value = false
  }
}
</script>