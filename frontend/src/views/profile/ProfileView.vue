<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <h1>{{ t('profile.title') }}</h1>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <!-- Left Summary Card -->
          <div class="col-md-4">
            <div class="card card-primary card-outline">
              <div class="card-body box-profile">
                <div class="text-center">
                  <div
                    class="profile-user-img img-fluid img-circle bg-primary text-white d-inline-flex align-items-center justify-content-center font-weight-bold"
                    style="width: 88px; height: 88px; font-size: 1.8rem;"
                  >
                    {{ profile.name?.slice(0, 2).toUpperCase() }}
                  </div>
                </div>

                <h3 class="profile-username text-center mt-2">{{ profile.name }}</h3>
                <p class="text-muted text-center">{{ profile.role?.display_name }}</p>

                <ul class="list-group list-group-unbordered mb-3">
                  <li class="list-group-item">
                    <b>{{ t('profile.department') }}</b>
                    <span class="float-right">{{ profile.department || '—' }}</span>
                  </li>
                  <li class="list-group-item">
                    <b>{{ t('profile.submittedTickets') }}</b>
                    <span class="float-right badge badge-info">{{ profile.requested_tickets_count ?? 0 }}</span>
                  </li>
                  <li class="list-group-item">
                    <b>{{ t('profile.assignedTickets') }}</b>
                    <span class="float-right badge badge-primary">{{ profile.assigned_tickets_count ?? 0 }}</span>
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <!-- Right Settings & Password Cards -->
          <div class="col-md-8">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">{{ t('profile.accountInfo') }}</h3>
              </div>
              <form @submit.prevent="saveProfile">
                <div class="card-body">
                  <div v-if="profileSuccess" class="alert alert-success">{{ profileSuccess }}</div>
                  <div class="form-group">
                    <label>{{ t('profile.fullName') }}</label>
                    <input v-model="profileForm.name" type="text" class="form-control" required />
                  </div>
                  <div class="form-group">
                    <label>{{ t('profile.email') }}</label>
                    <input v-model="profileForm.email" type="email" class="form-control" required />
                  </div>
                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label>{{ t('profile.department') }}</label>
                      <input v-model="profileForm.department" type="text" class="form-control" />
                    </div>
                    <div class="col-md-6 form-group">
                      <label>{{ t('profile.phone') }}</label>
                      <input v-model="profileForm.phone" type="text" class="form-control" />
                    </div>
                  </div>
                </div>
                <div class="card-footer">
                  <button type="submit" class="btn btn-primary">{{ t('profile.updateProfile') }}</button>
                </div>
              </form>
            </div>

            <div class="card card-secondary">
              <div class="card-header">
                <h3 class="card-title">{{ t('profile.changePassword') }}</h3>
              </div>
              <form @submit.prevent="changePassword">
                <div class="card-body">
                  <div v-if="passwordMsg" class="alert alert-success">{{ passwordMsg }}</div>
                  <div v-if="passwordErr" class="alert alert-danger">{{ passwordErr }}</div>
                  <div class="form-group">
                    <label>{{ t('profile.currentPassword') }}</label>
                    <input v-model="passwordForm.current_password" type="password" class="form-control" required />
                  </div>
                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label>{{ t('profile.newPassword') }}</label>
                      <input v-model="passwordForm.password" type="password" class="form-control" required />
                    </div>
                    <div class="col-md-6 form-group">
                      <label>{{ t('profile.confirmPassword') }}</label>
                      <input v-model="passwordForm.password_confirmation" type="password" class="form-control" required />
                    </div>
                  </div>
                </div>
                <div class="card-footer">
                  <button type="submit" class="btn btn-secondary">{{ t('profile.changePasswordBtn') }}</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../../api/axios'
import { useAuth } from '../../stores/auth'
import { useI18n } from '../../i18n'

const { updateUser } = useAuth()
const { t } = useI18n()

const profile = ref({})
const profileSuccess = ref('')
const passwordMsg = ref('')
const passwordErr = ref('')

const profileForm = reactive({
  name: '',
  email: '',
  department: '',
  phone: '',
})

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})

async function saveProfile() {
  profileSuccess.value = ''
  const { data } = await api.put('/profile', profileForm)
  profile.value = { ...profile.value, ...data }
  updateUser(data)
  profileSuccess.value = t('profile.updatedSuccess')
}

async function changePassword() {
  passwordMsg.value = ''
  passwordErr.value = ''
  try {
    const { data } = await api.put('/profile/password', passwordForm)
    passwordMsg.value = data.message
    passwordForm.current_password = ''
    passwordForm.password = ''
    passwordForm.password_confirmation = ''
  } catch (err) {
    passwordErr.value = err.response?.data?.message || t('profile.passwordError')
  }
}

onMounted(async () => {
  const { data } = await api.get('/profile')
  profile.value = data
  Object.assign(profileForm, {
    name: data.name,
    email: data.email,
    department: data.department || '',
    phone: data.phone || '',
  })
})
</script>
