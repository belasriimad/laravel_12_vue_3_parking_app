<template>
  <div class="row mt-4">
    <div class="col-md-4">
        <ul class="list-group">
            <li class="list-group-item border border-dark border-3 mb-1">
                <i class="bi bi-person"></i> {{ authStore.user?.name }}
            </li>
            <li class="list-group-item border border-dark border-3 mb-1">
                <i class="bi bi-envelope"></i> {{ authStore.user?.email }}
            </li>
        </ul>
    </div>
  </div>
</template>

<script setup>
    import { useAuthStore } from "../../stores/useAuthStore"

    //define the store 
    const authStore = useAuthStore()
</script>

<style scoped>
</style>