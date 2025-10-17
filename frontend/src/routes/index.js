import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/useAuthStore'

const Home = () => import('../pages/Home.vue')
const Register = () => import('../pages/auth/Register.vue')
const Login = () => import('../pages/auth/Login.vue')
const Profile = () => import('../pages/user/Profile.vue')
const Success = () => import('../pages/payments/Success.vue')

function checkIfUserIsLoggedIn() {
    //define the store
    const { isLoggedIn } = useAuthStore()
    if(isLoggedIn) return ('/')
}

function checkIfUserIsNotLoggedIn() {
    //define the store
    const { isLoggedIn } = useAuthStore()
    if(!isLoggedIn) return ('/login')
}

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/',
            name: 'home',
            component: Home,
            beforeEnter: [checkIfUserIsNotLoggedIn]
        },
        {
            path: '/profile',
            name: 'profile',
            component: Profile,
            beforeEnter: [checkIfUserIsNotLoggedIn]
        },
        {
            path: '/pay/success',
            name: 'success',
            component: Success,
            beforeEnter: [checkIfUserIsNotLoggedIn]
        },
        {
            path: '/register',
            name: 'register',
            component: Register,
            beforeEnter: [checkIfUserIsLoggedIn]
        },
        {
            path: '/login',
            name: 'login',
            component: Login,
            beforeEnter: [checkIfUserIsLoggedIn]
        }
    ],
    linkActiveClass: 'active'
})

export default router

