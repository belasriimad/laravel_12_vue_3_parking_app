<template>
  <div class="container">
    <Navbar v-if="authStore.isLoggedIn" />
    <router-view></router-view>
  </div>
</template>

<script setup>
  import Navbar from "./components/layout/Navbar.vue"
  import { useAuthStore } from "./stores/useAuthStore"

  //define the store 
  const authStore = useAuthStore()
</script>

<style scoped>
</style>
