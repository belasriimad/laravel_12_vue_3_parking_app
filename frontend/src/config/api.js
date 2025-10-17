import axios from "axios"
import { useToast } from "vue-toastification"
import Swal from 'sweetalert2'

const API_BASE_URL = "http://127.0.0.1:8000/api"

const toast = useToast()

const getConfig = (token) => {
  const config = {
    headers: {
      "Content-type": "application/json",
      "Authorization": `Bearer ${token}`
    }
  }

  return config
}

export const handlePlaceRequest = async (requestFn) => {
  try {
    const res = await requestFn()
    if (res.data.error) {
      toast.error(res.data.error, {
        timeout: 4000,
      })
    }else if(res.data.paymentError && res.data.payment_url) {
      Swal.fire({
        title: res.data.paymentError,
        icon: "info",
        html: `
          You can pay it <b>from</b>,
          <a href=${res.data.payment_url} autofocus>here</a>
        `,
        showConfirmButton: false
      })
    } else {
      return res.data
    }
  } catch (error) {
    if(error?.response?.status === 404) {
        toast.error("Reservation not found.", {
            timeout: 4000
        })
    }else {
        toast.error("Something went wrong try again later.", {
            timeout: 4000
        })
    }
    console.log(error)
  }
}


export const getLoggedInUserApi = async (token) => {
    try {
      const res = await axios.get(`${API_BASE_URL}/user`, getConfig(token))
      return res.data  
    } catch (error) {
      throw error
    }
}

export const logoutUserApi = async (token) => {
    try {
      const res = await axios.post(`${API_BASE_URL}/user/logout`, {}, getConfig(token))
      return res.data  
    } catch (error) {
      throw error
    }
}

export const registerNewUserApi = async (user) => {
    try {
      const res = await axios.post(`${API_BASE_URL}/user/register`, user)
      return res.data  
    } catch (error) {
      throw error
    }
}

export const loginUserApi = async (user) => {
    try {
      const res = await axios.post(`${API_BASE_URL}/user/login`, user)
      return res.data  
    } catch (error) {
      throw error
    }
}

export const fetchPlacesApi = async (token) => {
    try {
        const res = await axios.get(`${API_BASE_URL}/places`, getConfig(token))
        return res.data
    } catch (error) {
        throw error
    }
}

export const checkPaymentApi = async (paymentData, token) => {
    try {
        const res = await axios.post(`${API_BASE_URL}/pay/check`,
        paymentData,  
        getConfig(token))
        return res.data
    } catch (error) {
        throw error
    }
}

export const reservePlaceApi = (placeId, token) => axios.post(`${API_BASE_URL}/book/reservation`,
    {
        place_id: placeId
    },
    getConfig(token)
)
export const cancelReservationApi = (reservation, token) => axios.put(`${API_BASE_URL}/cancel/${reservation}/reservation`, {}, getConfig(token))
export const startParkingApi = (reservation, token) => axios.put(`${API_BASE_URL}/start/${reservation}/parking`, {}, getConfig(token))
export const endParkingApi = (reservation, token) => axios.put(`${API_BASE_URL}/end/${reservation}/parking`, {}, getConfig(token))


