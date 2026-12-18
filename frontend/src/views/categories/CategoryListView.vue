<template>
  <div>
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>{{ t('categories.title') }}</h1></div>
          <div class="col-sm-6 text-right">
            <button class="btn btn-primary" @click="openForm()">
              <i class="fas fa-plus mr-1"></i> {{ t('categories.addCategory') }}
            </button>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div v-if="showForm" class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">{{ editingId ? t('categories.editCategory') : t('categories.newCategory') }}</h3>
          </div>
          <form @submit.prevent="saveCategory">
            <div class="card-body">
              <div class="row">
                <div class="col-md-5 form-group">
                  <label>{{ t('categories.categoryName') }} *</label>
                  <input v-model="form.name" type="text" class="form-control" required />
                </div>
                <div class="col-md-2 form-group">
                  <label>{{ t('categories.badgeColor') }}</label>
                  <input v-model="form.color" type="color" class="form-control" />
                </div>
                <div class="col-md-5 form-group">
                  <label>{{ t('common.description') }}</label>
                  <input v-model="form.description" type="text" class="form-control" />
                </div>
              </div>
              <div class="custom-control custom-switch">
                <input id="catActiveSwitch" v-model="form.is_active" type="checkbox" class="custom-control-input" />
                <label class="custom-control-label" for="catActiveSwitch">{{ t('categories.activeCategory') }}</label>
              </div>
            </div>
            <div class="card-footer">
              <button type="submit" class="btn btn-primary">{{ t('categories.saveCategory') }}</button>
              <button type="button" class="btn btn-default ml-2" @click="showForm = false">{{ t('common.cancel') }}</button>
            </div>
          </form>
        </div>

        <div class="card">
          <div class="card-body table-responsive p-0">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>{{ t('categories.badge') }}</th>
                  <th>{{ t('categories.slug') }}</th>
                  <th>{{ t('common.description') }}</th>
                  <th>{{ t('categories.tickets') }}</th>
                  <th>{{ t('common.status') }}</th>
                  <th class="text-right">{{ t('common.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="cat in categories" :key="cat.id">
                  <td>
                    <span class="badge text-white px-2 py-1" :style="{ backgroundColor: cat.color }">
                      {{ cat.name }}
                    </span>
                  </td>
                  <td><code>{{ cat.slug }}</code></td>
                  <td>{{ cat.description || '—' }}</td>
                  <td>{{ cat.tickets_count }}</td>
                  <td>
                    <span :class="cat.is_active ? 'badge badge-success' : 'badge badge-secondary'">
                      {{ cat.is_active ? t('common.active') : t('common.disabled') }}
                    </span>
                  </td>
                  <td class="text-right">
                    <button class="btn btn-xs btn-warning mr-1" :title="t('common.edit')" @click="openForm(cat)">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-xs btn-danger" :title="t('common.delete')" @click="deleteCategory(cat)">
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

const categories = ref([])
const showForm = ref(false)
const editingId = ref(null)

const form = reactive({
  name: '',
  description: '',
  color: '#17a2b8',
  is_active: true,
})

function openForm(cat = null) {
  if (cat) {
    editingId.value = cat.id
    Object.assign(form, {
      name: cat.name,
      description: cat.description || '',
      color: cat.color || '#17a2b8',
      is_active: cat.is_active,
    })
  } else {
    editingId.value = null
    Object.assign(form, { name: '', description: '', color: '#17a2b8', is_active: true })
  }
  showForm.value = true
}

async function fetchCategories() {
  const { data } = await api.get('/categories')
  categories.value = data
}

async function saveCategory() {
  if (editingId.value) {
    await api.put(`/categories/${editingId.value}`, form)
  } else {
    await api.post('/categories', form)
  }
  showForm.value = false
  fetchCategories()
}

async function deleteCategory(cat) {
  if (!confirm(`${t('categories.confirmDelete')} ${cat.name}?`)) return
  try {
    await api.delete(`/categories/${cat.id}`)
    fetchCategories()
  } catch (err) {
    alert(err.response?.data?.message || 'Cannot delete category.')
  }
}

onMounted(fetchCategories)
</script>