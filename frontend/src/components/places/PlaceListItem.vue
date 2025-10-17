<template>
  <div class="col-md-4">
    <div class="card custom-card mb-4">
        <div class="card-body">
            <h5 class="card-title">
                {{ place.place_number }}
                <span :class="`
                    badge 
                    ${place.status === 'available' ? 'bg-success' : 'bg-danger'}
                    float-end
                `">
                    {{ place.status }}
                </span>
            </h5>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="card-text mb-1">
                        <strong>Sector:</strong> {{ place.sector.name }}
                        {{ place.sector.description }}
                    </p>
                    <p class="card-text mb-1">
                        <strong>Price:</strong> ${{ place.sector.price }} / hour
                    </p>
                </div>
                <div>
                    <i class="bi bi-p-circle h1"
                        v-if="place.status === 'available'"
                    ></i>
                    <i class="bi bi-sign-no-parking h1"
                        v-else
                    ></i>
                </div>
            </div>
            <div class="d-flex justify-content-between mt-3">
                <button class="btn btn-sm btn-dark"
                    v-if="place.status === 'available'"
                    @click="reservePlace(place.id)"
                >
                    Reserve
                </button>
                <template v-else-if="place.status === 'reserved' && findReservationByUser(place, 'reserved')">
                    <button class="btn btn-sm btn-primary"
                        @click="startParking(place)"
                    >
                        Park here
                    </button>
                    <button class="btn btn-sm btn-warning"
                        @click="cancelReservation(place)"
                    >
                        Cancel
                    </button>
                </template>
                <button class="btn btn-sm btn-danger"
                    v-else-if="place.status === 'occupied' && findReservationByUser(place, 'parked')"
                    @click="endParking(place)"
                >
                    End parking
                </button>
            </div>
        </div>
    </div>
  </div>
</template>

<script setup>
    import { useToast } from "vue-toastification"
    import { cancelReservationApi, endParkingApi, handlePlaceRequest, reservePlaceApi, startParkingApi } from "../../config/api"
    import { useAuthStore } from "../../stores/useAuthStore"

    //define the props
    const props = defineProps({
        place: {
            type: Object,
            required: true
        }
    })

    //define the toast
    const toast = useToast()

    //define the store
    const authStore = useAuthStore()

    //define the event 
    const emit = defineEmits(['updated-place'])

    //reserve a place 
    const reservePlace = async (placeId) => {
        const resData = await handlePlaceRequest(() => reservePlaceApi(placeId, authStore.token))
        if(resData) {
            emit('updated-place', resData.place)
            toast.success(resData.message, {
                timeout: 4000
            })
        }
    }

    //cancel a reservation
    const cancelReservation = async (place) => {
        const reservation = findReservationByUser(place, 'reserved')
        const resData = await handlePlaceRequest(() => cancelReservationApi(reservation.id, authStore.token))
        if(resData) {
            emit('updated-place', resData.place)
            toast.success(resData.message, {
                timeout: 4000
            })
        }
    }

    //start the parking
    const startParking = async (place) => {
        const reservation = findReservationByUser(place, 'reserved')
        const resData = await handlePlaceRequest(() => startParkingApi(reservation.id, authStore.token))
        if(resData) {
            emit('updated-place', resData.place)
            toast.success(resData.message, {
                timeout: 4000
            })
        }
    }

    //end the parking
    const endParking = async (place) => {
        const reservation = findReservationByUser(place, 'parked')
        const resData = await handlePlaceRequest(() => endParkingApi(reservation.id, authStore.token))
        if(resData) {
            emit('updated-place', resData.place)
            toast.success(resData.message, {
                timeout: 4000
            })
        }
    }

    //find the reservation owned by a user
    const findReservationByUser = (place, status) => {
        return place.reservations.find(r => r.user_id === authStore.user?.id && r.status === status)
    }
</script>

<style scoped>
</style>