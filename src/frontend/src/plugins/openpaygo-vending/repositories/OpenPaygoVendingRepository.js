import Client from "@/repositories/Client/AxiosClient.js"

const resource = `/api/openpaygo-vending`

export default {
  status() {
    return Client.get(`${resource}/status`)
  },
  importKeys(formData) {
    return Client.post(`${resource}/keys/import`, formData)
  },
  keyTemplate() {
    return Client.get(`${resource}/keys/template`, { responseType: "blob" })
  },
  registerDevice(payload) {
    return Client.post(`${resource}/devices`, payload)
  },
}
