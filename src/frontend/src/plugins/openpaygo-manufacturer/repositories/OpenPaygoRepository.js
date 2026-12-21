import Client from "@/repositories/Client/AxiosClient.js"

const resource = `/api/openpaygo-manufacturer`

export default {
  registerDevice(payload) {
    return Client.post(`${resource}/devices`, payload)
  },
}
