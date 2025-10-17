<template>
  <div class="row my-5">
     <loading 
        v-model:active="data.spinner.isLoading"
        :is-full-page="data.spinner.fullPage"/>
    <div class="col-md-6 mx-auto">
        <div class="card border-dark border-2 border shadow rounded-0">
            <div class="card-header border-dark border-2 bg-white text-center mt-2">
                <h4>
                    Login
                </h4>
            </div>
            <div class="card-body">
                <RenderFormValidationErrors 
                    :validationErrors="data.validationErrors"
                />
                <form @submit.prevent="loginUser">
                    <div class="mb-3">
                        <label for="email" class="form-label fw-bold">Email*</label>
                        <input type="email" 
                            class="form-control border border-dark border-3 rounded-0"
                            name="email"
                            id="email"
                            v-model="data.user.email"    
                        >
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">Password*</label>
                        <input type="password" 
                            class="form-control border border-dark border-3 rounded-0"
                            name="password"
                            id="password"
                            v-model="data.user.password"    
                        >
                    </div>
                    <div class="mb-3">
                        <button type="submit" class="btn btn-dark rounded-0">
                            Submit
                        </button>
                    </div>
                </form>
            </div>
            <div class="card-footer border-dark border-2 bg-white text-center mt-2">
                <span class="fw-bold">
                    New user create your account from 
                </span>
                <router-link to="/register" class="text-danger fw-bold">
                    here
                </router-link>
            </div>
        </div>
    </div>
  </div>
</template>

<script setup>
    import { onMounted, reactive } from "vue"
    import { useToast } from "vue-toastification"
    import { useRouter } from "vue-router"
    import RenderFormValidationErrors from "../../components/layout/RenderFormValidationErrors.vue"
    import { loginUserApi } from "../../config/api"
    import Loading from 'vue-loading-overlay'
    import { useAuthStore } from '../../stores/useAuthStore'

    //define the toast
    const toast = useToast()

    //define the store 
    const authStore = useAuthStore()

    //define the router
    const router = useRouter()

    //define the data object
    const data = reactive({
        user: {
            email: '',
            password: ''
        },
        validationErrors: null,
        spinner: {
            isLoading: false,
            fullpage: true
        }
    })

    //login users
    const loginUser = async () => {
        data.spinner.isLoading = true
        try {
            const resData = await loginUserApi(data.user)
            authStore.setCredentials({user: resData.user, token: resData.access_token})
            toast.success(resData.message, {
                timeout: 4000
            })
            router.push('/')
        } catch (error) {
            if(error?.response?.status === 422) {
                data.validationErrors = error.response.data.errors
            }
            console.log(error)
        }finally {
            data.spinner.isLoading = false
        }
    }

    //clear the validation errors
    onMounted(() => data.validationErrors = null)
</script>

<style scoped>
</style>