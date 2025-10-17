import { createApp } from 'vue'
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap-icons/font/bootstrap-icons.min.css'
import "vue-toastification/dist/index.css"
import 'vue-loading-overlay/dist/css/index.css'
import './style.css'
import App from './App.vue'
import router from './routes'
import Toast from "vue-toastification"
import { createPinia } from 'pinia'
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate'


const pinia = createPinia()
pinia.use(piniaPluginPersistedstate)

createApp(App)
    .use(Toast)
    .use(router)
    .use(pinia)
    .mount('#app')
