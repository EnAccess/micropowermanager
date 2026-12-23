import axios from "axios"

// Nominatim is a third-party service, so it is called with plain axios rather
// than the authenticated MPM client: the user's API token must not be sent there.
const NOMINATIM_SEARCH = "https://nominatim.openstreetmap.org/search"

// Simplification tolerance for outlines in degrees (about 55 m). Without it, a
// country outline is several megabytes and too detailed to edit.
const OUTLINE_TOLERANCE = 0.0005

export default {
  get(name) {
    return axios.get(NOMINATIM_SEARCH, {
      params: {
        q: name,
        polygon_geojson: 1,
        polygon_threshold: OUTLINE_TOLERANCE,
        format: "geojson",
      },
    })
  },
  getCountry(country) {
    return axios.get(NOMINATIM_SEARCH, {
      params: { country, format: "json", limit: 1 },
      timeout: 3000,
    })
  },
}
