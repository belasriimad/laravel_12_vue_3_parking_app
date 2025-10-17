<template>
  <div class="row my-4">
    <loading 
        v-model:active="data.spinner.isLoading"
        :is-full-page="data.spinner.fullPage"/>
    <PlaceListItem 
        v-for="place in data.places"
        :key="place.id"
        :place="place"
        @updated-place="updatePlaceInList"
    />
  </div>
</template>

<script setup>
    import { onMounted, reactive } from "vue"
    import PlaceListItem from "./PlaceListItem.vue"
    import { fetchPlacesApi } from "../../config/api"
    import { useToast } from "vue-toastification"
    import { useAuthStore } from "../../stores/useAuthStore"
    import Pusher from 'pusher-js'
    import Echo from 'laravel-echo'
    import Loading from 'vue-loading-overlay'

    //define the data object
    const data = reactive({
        places: [],
        spinner: {
            isLoading: false,
            fullpage: true
        }
    })

    //define the toast
    const toast = useToast()

    //define the store
    const authStore = useAuthStore()

    //fetch all the places
    const fetchPlaces = async () => {
        data.spinner.isLoading = true
        try {
            const resData = await fetchPlacesApi(authStore.token)
            data.places = resData.data
        } catch (error) {
            toast.error("Error while fetching places please try again later.", {
                timeout: 4000
            })
            console.log(error)
        }finally {
            data.spinner.isLoading = false
        }
    }

    //update place in places list
    const updatePlaceInList = (updatedPlace) => {
        const index = data.places.findIndex(p => p.id === updatedPlace.id)
        if(index !== -1) data.places[index] = updatedPlace
    }

    //listen to the broadcated event
    const listenToThePlaceEvent = () => {
        //setup laravel echo
        window.Pusher = Pusher
        const echo = new Echo({
            broadcaster: 'pusher',
            key: 'qnd1fu9arlxj9ela9lya',
            wsHost: 'localhost',
            wsPort: 8080,
            cluster: 'mt1',
            forceTLS: false,
            encrypted: false,
            disableStats: true,
            authEndpoint: 'http://127.0.0.1:8000/api/broadcast/auth',
            auth: {
                headers: {
                    "Authorization": `Bearer ${authStore.token}`
                }
            }
        })
        echo.private('places')
            .listen('.placeUpdated', (event) => {
                const updatedPlace = event.place
                updatePlaceInList(updatedPlace)
            })
    }

    //once the component is mounted we fetch the places
    onMounted(() => {
        fetchPlaces()
        listenToThePlaceEvent()
    })
</script>

<style scoped>
</style>