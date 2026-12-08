import Client, { baseUrl } from "@/repositories/Client/AxiosClient.js"

const resource = `${baseUrl}/api/textbee-sms-gateway/credential`

export default {
  get() {
    return Client.get(`${resource}`)
  },
  update(credentials) {
    return Client.put(`${resource}`, credentials)
  },
  devices(apiKey) {
    return Client.post(`${resource}/devices`, { api_key: apiKey })
  },
}
