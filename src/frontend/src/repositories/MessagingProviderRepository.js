import Client, { baseUrl } from "@/repositories/Client/AxiosClient.js"

const resource = `${baseUrl}/api/settings`

export default {
  list() {
    return Client.get(`${resource}/messaging-providers`)
  },
}
