<template>
    <ul class="nav nav-underline mt-4 justify-content-center">
        <li class="nav-item">
            <router-link class="nav-link" aria-current="page" to="/">
                <i class="bi bi-house-door"></i> Home
            </router-link>
        </li>
        <li class="nav-item">
            <router-link class="nav-link" to="/profile">
                <i class="bi bi-person"></i> {{ authStore.user?.name }}
            </router-link>
        </li>
        <li class="nav-item">
            <button class="nav-link" 
                @click="logoutUser"
            >
                <i class="bi bi-person-fill-down"></i> Logout
            </button>
        </li>
    </ul>
</template>

<script setup>
    import { onMounted } from "vue"
    import { useRouter } from "vue-router"
    import { useToast } from "vue-toastification"
    import { getLoggedInUserApi, logoutUserApi } from "../../config/api"
    import { useAuthStore } from "../../stores/useAuthStore"


    //define the store 
    const authStore = useAuthStore()

    //define the router
    const router = useRouter()
    
    //define the toast
    const toast = useToast()

    //get the logged in user
    const fetchCurrentUser = async () => {
        try {
            const resData = await getLoggedInUserApi(authStore.token)
            authStore.setCredentials({user: resData.user, token: resData.access_token})
        } catch (error) {
            if(error?.response?.status === 401) {
                authStore.logout()
                router.push('/login')
            }
            console.log(error)
        }
    }

    //logout the user
    const logoutUser = async () => {
        try {
            const resData = await logoutUserApi(authStore.token)
            authStore.logout()
            toast.success(resData.message, {
                timeout: 4000
            })
            router.push('/login')
        } catch (error) {
            console.log(error)
        }
    }

    //fetch the currently logged in user once the component is mounted
    onMounted(() => fetchCurrentUser())
</script>

<style scoped>
</style>