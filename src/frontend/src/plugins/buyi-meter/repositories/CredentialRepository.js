import Client from "@/repositories/Client/AxiosClient.js"

const resource = `/api/buyi-meter/credential`

export default {
  get() {
    return Client.get(`${resource}`)
  },
  put(credentials) {
    return Client.put(`${resource}`, credentials)
  },
}
