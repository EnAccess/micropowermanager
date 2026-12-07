import Client from "@/repositories/Client/AxiosClient.js"

const resource = "/api/whatsapp-messaging/contacts"

export default {
  list(params) {
    return Client.get(resource, { params })
  },
  stats() {
    return Client.get(`${resource}/stats`)
  },
  bulk(data) {
    return Client.post(`${resource}/bulk`, data)
  },
  show(personId) {
    return Client.get(`${resource}/${personId}`)
  },
  optIn(personId, data) {
    return Client.post(`${resource}/${personId}/opt-in`, data)
  },
  optOut(personId, data) {
    return Client.post(`${resource}/${personId}/opt-out`, data)
  },
}
