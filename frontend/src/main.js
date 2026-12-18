import { createApp } from 'vue'
import './plugins/jquery'

// AdminLTE 3, Bootstrap 4 & FontAwesome Styles
import 'bootstrap/dist/css/bootstrap.min.css'
import '@fortawesome/fontawesome-free/css/all.min.css'
import 'admin-lte/dist/css/adminlte.min.css'

// Bootstrap 4 & AdminLTE 3 Scripts
import 'bootstrap/dist/js/bootstrap.bundle.min.js'
import 'admin-lte/dist/js/adminlte.min.js'

import App from './App.vue'
import router from './router'

createApp(App).use(router).mount('#app')