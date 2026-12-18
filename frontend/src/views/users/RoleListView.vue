<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>{{ t('roles.title') }}</h1></div>
          <div class="col-sm-6 text-right">
            <button class="btn btn-primary" @click="openForm()">
              <i class="fas fa-plus mr-1"></i> {{ t('roles.newRole') }}
            </button>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div v-if="showForm" class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">{{ editingId ? t('roles.editRole') : t('roles.createRole') }}</h3>
          </div>
          <form @submit.prevent="saveRole">
            <div class="card-body">
              <div class="row">
                <div class="col-md-6 form-group">
                  <label>{{ t('roles.systemKeyLabel') }} *</label>
                  <input v-model="form.name" type="text" class="form-control" required />
                </div>
                <div class="col-md-6 form-group">
                  <label>{{ t('roles.displayName') }} *</label>
                  <input v-model="form.display_name" type="text" class="form-control" required />
                </div>
              </div>
              <div class="form-group">
                <label>{{ t('roles.permissionsLabel') }}</label>
                <input
                  v-model="permissionsInput"
                  type="text"
                  class="form-control"
                  placeholder="tickets.view, tickets.update, comments.create"
                />
              </div>
            </div>
            <div class="card-footer">
              <button type="submit" class="btn btn-primary">{{ t('roles.saveRole') }}</button>
              <button type="button" class="btn btn-default ml-2" @click="showForm = false">{{ t('common.cancel') }}</button>
            </div>
          </form>
        </div>

        <div class="card">
          <div class="card-body table-responsive p-0">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>{{ t('roles.displayName') }}</th>
                  <th>{{ t('roles.systemKey') }}</th>
                  <th>{{ t('roles.permissions') }}</th>
                  <th>{{ t('roles.assignedUsers') }}</th>
                  <th class="text-right">{{ t('common.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="role in roles" :key="role.id">
                  <td class="font-weight-bold">{{ role.display_name }}</td>
                  <td><code>{{ role.name }}</code></td>
                  <td>
                    <span
                      v-for="perm in role.permissions || []"
                      :key="perm"
                      class="badge badge-secondary mr-1"
                    >
                      {{ perm }}
                    </span>
                  </td>
                  <td>{{ role.users_count }}</td>
                  <td class="text-right">
                    <button class="btn btn-xs btn-warning mr-1" :title="t('common.edit')" @click="openForm(role)">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button
                      v-if="!['admin', 'technician', 'requester'].includes(role.name)"
                      class="btn btn-xs btn-danger"
                      :title="t('common.delete')"
                      @click="deleteRole(role)"
                    >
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

const roles = ref([])
const showForm = ref(false)
const editingId = ref(null)
const permissionsInput = ref('')

const form = reactive({
  name: '',
  display_name: '',
})

function openForm(role = null) {
  if (role) {
    editingId.value = role.id
    form.name = role.name
    form.display_name = role.display_name
    permissionsInput.value = (role.permissions || []).join(', ')
  } else {
    editingId.value = null
    form.name = ''
    form.display_name = ''
    permissionsInput.value = 'tickets.view, comments.create'
  }
  showForm.value = true
}

async function fetchRoles() {
  const { data } = await api.get('/roles')
  roles.value = data
}

async function saveRole() {
  const payload = {
    ...form,
    permissions: permissionsInput.value
      .split(',')
      .map((p) => p.trim())
      .filter(Boolean),
  }
  if (editingId.value) {
    await api.put(`/roles/${editingId.value}`, payload)
  } else {
    await api.post('/roles', payload)
  }
  showForm.value = false
  fetchRoles()
}

async function deleteRole(role) {
  if (!confirm(`${t('roles.confirmDelete')} ${role.display_name}?`)) return
  try {
    await api.delete(`/roles/${role.id}`)
    fetchRoles()
  } catch (err) {
    alert(err.response?.data?.message || 'Cannot delete role.')
  }
}

onMounted(fetchRoles)
</script>