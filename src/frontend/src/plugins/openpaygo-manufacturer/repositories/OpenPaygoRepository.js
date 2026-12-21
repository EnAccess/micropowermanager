import Client from "@/repositories/Client/AxiosClient.js"

const resource = `/api/openpaygo-manufacturer`

export default {
  manufacturers() {
    return Client.get(`${resource}/manufacturers`)
  },
  registerDevice(payload) {
    return Client.post(`${resource}/devices`, payload)
  },
}
