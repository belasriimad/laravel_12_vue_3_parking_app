<template>
  <div class="row mt-5">
    <div class="col-md-6 mx-auto">
        <div :class="alertClass" class="alert">
            {{ data.message }}
        </div>
    </div>
  </div>
</template>

<script setup>
    import { computed, onMounted, reactive } from "vue"
    import { useRoute } from "vue-router"
    import { checkPaymentApi } from "../../config/api"
    import { useAuthStore } from "../../stores/useAuthStore"


    //define the store
    const authStore = useAuthStore()

    //define the route
    const route = useRoute()

    //define the data object
    const data = reactive({
        status: 'processing',
        message: 'Processing...'
    })

    //check if the payment is done successfully
    const paymentCheck = async () => {
        try {
            const sessionId = route.query.session_id
            const reservationId = route.query.reservation

            const resData = await checkPaymentApi({
                session_id: sessionId,
                reservation_id: reservationId
            }, authStore.token)

            if(resData.error) {
                data.status = 'error'
                data.message = resData.error
            }else {
                data.status = 'success'
                data.message = resData.message
            }
        } catch (error) {
            data.status = 'error'
            data.message = 'Error verifying the payment try again later.'
            console.log(error)
        }
    }

    //compute the alert class
    const alertClass = computed(() => {
        if(data.status === 'success') return 'alert-success' 
        if(data.status === 'error') return 'alert-danger' 
        return 'alert-info'
    })

    //call the function when the component is mounted
    onMounted(() => paymentCheck())

</script>

<style scoped>
</style>