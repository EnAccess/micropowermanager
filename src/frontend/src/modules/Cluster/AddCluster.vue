<template>
  <widget :title="$tc('phrases.newCluster')" color="primary">
    <div class="cluster-form">
      <form class="details" novalidate @submit.prevent="saveCluster">
        <section>
          <div class="md-subheading">{{ $tc("words.boundary") }}</div>
          <p class="hint">{{ boundaryDescription }}</p>
          <div v-if="!isDrawing">
            <md-button
              v-if="boundary"
              class="md-dense md-primary inline-button"
              @click="startDrawing"
            >
              {{ $tc("words.redraw") }}
            </md-button>
            <md-button
              v-if="previousBoundary"
              class="md-dense md-primary inline-button"
              @click="undo"
            >
              {{ $tc("words.undo") }}
            </md-button>
          </div>
          <p v-if="isSubmitted && !boundary" class="error" role="alert">
            {{ $tc("phrases.boundaryRequired") }}
          </p>
        </section>

        <section>
          <md-field :class="{ 'md-invalid': errors.has($tc('words.name')) }">
            <label for="clusterName">{{ $tc("words.name") }}</label>
            <md-input
              id="clusterName"
              v-model="name"
              :name="$tc('words.name')"
              v-validate="'required|min:3'"
            />
            <span class="md-error">{{ errors.first($tc("words.name")) }}</span>
          </md-field>
          <md-button
            v-if="place && !name"
            class="md-dense md-primary inline-button"
            @click="name = placeName"
          >
            {{ $tc("phrases.useName", 1, { name: placeName }) }}
          </md-button>
        </section>

        <md-field
          :class="{ 'md-invalid': errors.has($tc('phrases.clusterManager')) }"
        >
          <label for="clusterManager">
            {{ $tc("phrases.clusterManager") }}
          </label>
          <md-select
            id="clusterManager"
            v-model="managerId"
            :name="$tc('phrases.clusterManager')"
            v-validate="'required'"
          >
            <md-option v-for="user in users" :key="user.id" :value="user.id">
              {{ user.name }}
            </md-option>
          </md-select>
          <span class="md-error">
            {{ errors.first($tc("phrases.clusterManager")) }}
          </span>
        </md-field>

        <md-button
          type="submit"
          class="md-raised md-primary create-button"
          :disabled="isSaving || isDrawing"
        >
          {{ $tc("phrases.createCluster") }}
        </md-button>
      </form>

      <div class="map">
        <cluster-map
          ref="map"
          :mapping-service="mappingService"
          polygon
          edit
          remove
          @boundaryDrawn="onBoundaryDrawn"
          @boundaryEdited="onBoundaryEdited"
          @boundaryDeleted="replaceBoundary(null)"
          @drawingChanged="isDrawing = $event"
          @cornersChanged="cornerCount = $event"
        />

        <form class="overlay search" role="search" @submit.prevent="search">
          <div class="search-row">
            <input
              v-model="searchTerm"
              type="search"
              :placeholder="$tc('phrases.findPlace')"
              :aria-label="$tc('phrases.findPlace')"
              @input="places = null"
            />
            <md-button
              type="submit"
              class="md-icon-button md-dense"
              :aria-label="$tc('words.search')"
              :disabled="isSearching || !searchTerm.trim()"
            >
              <md-icon>search</md-icon>
            </md-button>
          </div>
          <md-progress-bar v-if="isSearching" md-mode="indeterminate" />
          <ul v-if="places && places.length" class="places">
            <li v-for="result in places" :key="result.properties.place_id">
              <button type="button" @click="selectPlace(result)">
                {{ result.properties.display_name }}
              </button>
            </li>
          </ul>
          <p v-else-if="places" class="hint" role="status">
            {{ $tc("phrases.noPlaceFound") }}
          </p>
        </form>

        <div class="overlay actions">
          <span class="hint" role="status">{{ mapHint }}</span>
          <template v-if="isDrawing">
            <md-button
              class="md-dense md-raised md-primary"
              :disabled="cornerCount < 3"
              @click="$refs.map.finishDrawing()"
            >
              {{ $tc("words.finish") }}
            </md-button>
            <md-button class="md-dense" @click="$refs.map.cancelDrawing()">
              {{ $tc("words.cancel") }}
            </md-button>
          </template>
          <template v-else>
            <md-button
              v-if="isPreviewing && placeHasOutline"
              class="md-dense md-raised md-primary"
              @click="useOutline"
            >
              {{
                boundary
                  ? $tc("phrases.replaceWithOutline")
                  : $tc("phrases.useOutline")
              }}
            </md-button>
            <md-button
              v-if="!boundary"
              class="md-dense md-raised"
              @click="startDrawing"
            >
              {{ $tc("phrases.drawBoundary") }}
            </md-button>
          </template>
        </div>
      </div>
    </div>
  </widget>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import ClusterMap from "@/modules/Map/ClusterMap.vue"
import { ClusterService } from "@/services/ClusterService.js"
import { MappingService } from "@/services/MappingService.js"
import { UserService } from "@/services/UserService.js"
import Widget from "@/shared/Widget.vue"

// Nominatim allows at most one request per second.
const SEARCH_INTERVAL_MS = 1000

export default {
  name: "AddCluster",
  mixins: [notify],
  components: { ClusterMap, Widget },
  data() {
    return {
      clusterService: new ClusterService(),
      mappingService: new MappingService(),
      userService: new UserService(),
      users: [],
      name: "",
      managerId: null,
      // { geometry, placeName, isEdited }; `placeName` is null when hand-drawn.
      boundary: null,
      previousBoundary: null,
      isDrawing: false,
      cornerCount: 0,
      searchTerm: "",
      places: null,
      place: null,
      isPreviewing: false,
      isSearching: false,
      nextSearchAt: 0,
      isSubmitted: false,
      isSaving: false,
    }
  },
  computed: {
    placeHasOutline() {
      return ["Polygon", "MultiPolygon"].includes(this.place?.geometry.type)
    },
    // Street addresses have no name of their own.
    placeName() {
      const { name, display_name } = this.place.properties
      return name || display_name.split(",")[0]
    },
    boundaryDescription() {
      if (!this.boundary) return this.$tc("phrases.boundaryHint")
      const { placeName, isEdited } = this.boundary
      const source = placeName
        ? this.$tc("phrases.outlineOf", 1, { name: placeName })
        : this.$tc("phrases.drawnByHand")
      return isEdited ? `${source} (${this.$tc("words.edited")})` : source
    },
    mapHint() {
      if (this.isDrawing) {
        return this.cornerCount < 3
          ? this.$tc("phrases.addCorners")
          : this.$tc("phrases.addCornersOrFinish")
      }
      if (this.isPreviewing) {
        const name = this.placeName
        return this.placeHasOutline
          ? this.$tc("phrases.previewOf", 1, { name })
          : this.$tc("phrases.noOutlineFor", 1, { name })
      }
      return this.boundary
        ? this.$tc("phrases.editBoundaryHint")
        : this.$tc("phrases.drawBoundaryHint")
    },
  },
  async mounted() {
    try {
      this.users = await this.userService.list()
    } catch (e) {
      this.alertNotify("error", e.message)
    }
  },
  methods: {
    async search() {
      if (this.isSearching || !this.searchTerm.trim()) return
      this.isSearching = true
      try {
        const waitTime = Math.max(0, this.nextSearchAt - Date.now())
        await new Promise((resolve) => setTimeout(resolve, waitTime))
        this.nextSearchAt = Date.now() + SEARCH_INTERVAL_MS
        const places = await this.mappingService.getSearchResult(
          this.searchTerm.trim(),
        )
        // Frozen, so Vue skips observing outlines with thousands of points.
        this.places = places.map(Object.freeze)
      } catch {
        this.alertNotify("error", this.$tc("phrases.placeSearchFailed"))
      } finally {
        this.isSearching = false
      }
    },
    selectPlace(place) {
      this.place = place
      this.places = null
      this.isPreviewing = true
      this.$refs.map.showPlace(place)
    },
    endPreview() {
      this.isPreviewing = false
      this.$refs.map.showPlace(null)
    },
    useOutline() {
      const { geometry } = this.place
      this.replaceBoundary({
        geometry: Object.freeze(geometry),
        placeName: this.placeName,
        isEdited: false,
      })
      this.$refs.map.setBoundary(geometry)
      this.endPreview()
    },
    startDrawing() {
      this.$refs.map.startDrawing()
    },
    onBoundaryDrawn(geometry) {
      this.replaceBoundary({
        geometry: Object.freeze(geometry),
        placeName: null,
        isEdited: false,
      })
      this.endPreview()
    },
    onBoundaryEdited(geometry) {
      this.boundary = {
        ...this.boundary,
        geometry: Object.freeze(geometry),
        isEdited: true,
      }
    },
    replaceBoundary(boundary) {
      this.previousBoundary = this.boundary
      this.boundary = boundary
    },
    undo() {
      this.boundary = this.previousBoundary
      this.previousBoundary = null
      this.$refs.map.setBoundary(this.boundary.geometry)
    },
    async saveCluster() {
      this.isSubmitted = true
      const isValid = await this.$validator.validateAll()
      if (!isValid || !this.boundary || this.isSaving) return
      this.isSaving = true
      try {
        await this.clusterService.createCluster({
          name: this.name.trim(),
          manager_id: this.managerId,
          geo_json: {
            type: "Feature",
            geometry: this.boundary.geometry,
            properties: {},
          },
        })
        this.alertNotify("success", this.$tc("phrases.clusterCreated"))
        await this.$router.replace("/clusters")
      } catch (e) {
        this.alertNotify("error", e.message)
      } finally {
        this.isSaving = false
      }
    },
  },
}
</script>

<style scoped lang="scss">
.cluster-form {
  display: grid;
  grid-template-columns: 300px minmax(0, 1fr);
}

.details {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 1.5rem;
}

.inline-button {
  min-width: 0;
  margin: 0 0.5rem 0 -8px;
  text-transform: none;
}

.create-button {
  margin: auto 0 0;
}

.hint {
  color: #666;
  margin: 0.25rem 0;
}

.error {
  color: #c62828;
  margin: 0.25rem 0;
}

.map {
  position: relative;
  height: 70vh;
  min-height: 500px;
}

.overlay {
  position: absolute;
  z-index: 1;
  padding: 0.25rem 0.75rem;
  border-radius: 4px;
  background: #fff;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.3);
}

.search {
  top: 10px;
  left: 10px;
  width: min(360px, calc(100% - 70px));
}

.search-row {
  display: flex;
  align-items: center;

  input {
    flex: 1;
    min-width: 0;
    border: 0;
    outline: 0;
    font-size: 1rem;
  }

  &:focus-within {
    box-shadow: 0 2px 0 $brand-primary;
  }
}

.places {
  max-height: 240px;
  margin: 0;
  padding: 0;
  overflow-y: auto;
  list-style: none;

  button {
    width: 100%;
    padding: 0.5rem 0;
    border: 0;
    background: none;
    font: inherit;
    text-align: left;
    cursor: pointer;

    &:hover,
    &:focus {
      background: #f0f0f0;
    }
  }
}

.actions {
  bottom: 36px;
  left: 10px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  max-width: calc(100% - 20px);
}

@media (max-width: 960px) {
  .cluster-form {
    grid-template-columns: minmax(0, 1fr);
  }

  // Clears the map credits, which wrap onto two lines here.
  .actions {
    bottom: 60px;
  }
}
</style>
