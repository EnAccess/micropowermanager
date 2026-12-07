import Client from "@/repositories/Client/AxiosClient.js"

const resource = `/api/dashboard/mini-grids`

export default {
  list() {
    return Client.get(`${resource}`)
  },

  // With a miniGridId only that site is recalculated, the others keep their cached data.
  update(from = null, to = null, miniGridId = null) {
    const params = {}
    if (from !== null && to !== null) {
      params.from = from
      params.to = to
    }
    if (miniGridId !== null) {
      params.mini_grid_id = miniGridId
    }
    return Client.put(`${resource}`, null, { params })
  },

  detail(id) {
    return Client.get(`${resource}/${id}`)
  },
}
