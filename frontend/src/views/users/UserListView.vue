<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>{{ t('users.title') }}</h1></div>
          <div class="col-sm-6 text-right">
            <button class="btn btn-primary" @click="openForm()">
              <i class="fas fa-user-plus mr-1"></i> {{ t('users.addUser') }}
            </button>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <!-- Create / Edit Form Card -->
        <div v-if="showForm" class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">{{ editingId ? t('users.editUser') : t('users.newUser') }}</h3>
          </div>
          <form @submit.prevent="saveUser">
            <div class="card-body">
              <div v-if="formError" class="alert alert-danger">{{ formError }}</div>
              <div class="row">
                <div class="col-md-4 form-group">
                  <label>{{ t('users.fullName') }} *</label>
                  <input v-model="form.name" type="text" class="form-control" required />
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ t('users.email') }} *</label>
                  <input v-model="form.email" type="email" class="form-control" required />
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ t('users.role') }} *</label>
                  <select v-model="form.role_id" class="form-control" required>
                    <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.display_name }}</option>
                  </select>
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ t('users.department') }}</label>
                  <input v-model="form.department" type="text" class="form-control" />
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ t('users.phone') }}</label>
                  <input v-model="form.phone" type="text" class="form-control" />
                </div>
                <div class="col-md-4 form-group">
                  <label>{{ t('users.password') }} {{ editingId ? t('users.passwordHint') : '*' }}</label>
                  <input v-model="form.password" type="password" class="form-control" :required="!editingId" />
                </div>
              </div>
              <div class="custom-control custom-switch">
                <input id="userActiveSwitch" v-model="form.is_active" type="checkbox" class="custom-control-input" />
                <label class="custom-control-label" for="userActiveSwitch">{{ t('users.activeAccount') }}</label>
              </div>
            </div>
            <div class="card-footer">
              <button type="submit" class="btn btn-primary">{{ t('users.saveUser') }}</button>
              <button type="button" class="btn btn-default ml-2" @click="showForm = false">{{ t('common.cancel') }}</button>
            </div>
          </form>
        </div>

        <!-- Users Table -->
        <div class="card">
          <div class="card-header">
            <div class="row">
              <div class="col-md-4">
                <input
                  v-model="search"
                  type="text"
                  class="form-control form-control-sm"
                  :placeholder="t('users.searchPlaceholder')"
                  @input="fetchUsers"
                />
              </div>
            </div>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>{{ t('users.name') }}</th>
                  <th>{{ t('users.email') }}</th>
                  <th>{{ t('users.role') }}</th>
                  <th>{{ t('users.department') }}</th>
                  <th>{{ t('users.ticketsCount') }}</th>
                  <th>{{ t('common.status') }}</th>
                  <th class="text-right">{{ t('common.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="user in users" :key="user.id">
                  <td class="font-weight-bold">{{ user.name }}</td>
                  <td>{{ user.email }}</td>
                  <td><span class="badge badge-info">{{ user.role?.display_name }}</span></td>
                  <td>{{ user.department || '—' }}</td>
                  <td>{{ user.requested_tickets_count }}</td>
                  <td>
                    <span :class="user.is_active ? 'badge badge-success' : 'badge badge-danger'">
                      {{ user.is_active ? t('common.active') : t('common.inactive') }}
                    </span>
                  </td>
                  <td class="text-right">
                    <button class="btn btn-xs btn-warning mr-1" :title="t('common.edit')" @click="openForm(user)">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-xs btn-danger" :title="t('common.delete')" @click="removeUser(user)">
                      <i class="fas fa-trash"></i>
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '../../api/axios'
import { useI18n } from '../../i18n'

const { t } = useI18n()

const users = ref([])
const roles = ref([])
const search = ref('')
const showForm = ref(false)
const editingId = ref(null)
const formError = ref('')

const form = reactive({
  name: '',
  email: '',
  password: '',
  role_id: '',
  department: '',
  phone: '',
  is_active: true,
})

function openForm(user = null) {
  formError.value = ''
  if (user) {
    editingId.value = user.id
    Object.assign(form, {
      name: user.name,
      email: user.email,
      password: '',
      role_id: user.role_id,
      department: user.department || '',
      phone: user.phone || '',
      is_active: user.is_active,
    })
  } else {
    editingId.value = null
    Object.assign(form, {
      name: '',
      email: '',
      password: '',
      role_id: roles.value[0]?.id || '',
      department: '',
      phone: '',
      is_active: true,
    })
  }
  showForm.value = true
}

async function fetchUsers() {
  const { data } = await api.get('/users', { params: { search: search.value } })
  users.value = data
}

async function saveUser() {
  formError.value = ''
  try {
    if (editingId.value) {
      await api.put(`/users/${editingId.value}`, form)
    } else {
      await api.post('/users', form)
    }
    showForm.value = false
    fetchUsers()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Validation error.'
  }
}

async function removeUser(user) {
  if (!confirm(`${t('users.confirmDelete')} ${user.name}?`)) return
  try {
    await api.delete(`/users/${user.id}`)
    fetchUsers()
  } catch (err) {
    alert(err.response?.data?.message || 'Cannot delete user.')
  }
}

onMounted(async () => {
  const [rolesRes] = await Promise.all([api.get('/roles'), fetchUsers()])
  roles.value = rolesRes.data
})
</script>