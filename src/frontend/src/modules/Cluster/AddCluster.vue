<template>
  <widget :title="$tc('phrases.newCluster')" color="primary">
    <div class="cluster-form">
      <form class="details" novalidate @submit.prevent="saveCluster">
        <section>
          <div class="md-subheading">{{ $tc("words.boundary") }}</div>
          <p class="hint">{{ boundaryDescription }}</p>
          <md-button
            v-if="previousBoundary && !isOutlining"
            class="md-dense md-primary inline-button"
            @click="undo"
          >
            {{ $tc("words.undo") }}
          </md-button>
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
            v-if="placeName && !name"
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
          :disabled="isSaving || isOutlining"
        >
          {{ $tc("phrases.createCluster") }}
        </md-button>
      </form>

      <div class="map" @keyup.esc="cancelOutline">
        <cluster-map
          ref="map"
          :mapping-service="mappingService"
          polygon
          edit
          remove
          @boundaryClicked="onBoundaryClicked"
          @outlineDrawn="openOutline({ geometry: $event, placeName: null })"
          @outlineEdited="onOutlineEdited"
          @outlineDeleted="onOutlineDeleted"
          @drawChanged="drawState = $event"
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
          <span class="hint" role="status">
            <strong v-if="isOutlining">{{ outlineLabel }}:</strong>
            {{ mapHint }}
          </span>
          <template v-if="isOutlining">
            <md-button
              class="md-dense md-raised md-primary"
              :disabled="isDrawing && drawState.cornerCount < 3"
              @click="useOutline"
            >
              {{ useLabel }}
            </md-button>
            <md-button class="md-dense" @click="cancelOutline">
              {{ $tc("words.cancel") }}
            </md-button>
          </template>
          <md-button v-else class="md-dense md-raised" @click="startDrawing">
            {{ $tc("phrases.drawBoundary") }}
          </md-button>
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
      // The open outline, in the same form, with `isBoundary` set while the
      // boundary itself is edited. `boundary` changes when it is used.
      outline: null,
      drawState: { mode: "simple_select", cornerCount: 0 },
      searchTerm: "",
      places: null,
      placeName: null,
      isOutlineMissing: false,
      isSearching: false,
      nextSearchAt: 0,
      isSubmitted: false,
      isSaving: false,
    }
  },
  computed: {
    isDrawing() {
      return this.drawState.mode === "draw_polygon"
    },
    isOutlining() {
      return this.isDrawing || this.outline !== null
    },
    isEditingBoundary() {
      return Boolean(this.outline?.isBoundary)
    },
    useLabel() {
      if (this.isEditingBoundary) return this.$tc("words.done")
      return this.boundary
        ? this.$tc("phrases.replaceWithOutline")
        : this.$tc("phrases.useOutline")
    },
    outlineLabel() {
      if (this.isEditingBoundary) return this.$tc("phrases.editingBoundary")
      const name = this.outline?.placeName
      return name
        ? this.$tc("phrases.outlineOf", 1, { name })
        : this.$tc("words.outline")
    },
    boundaryDescription() {
      if (!this.boundary) return this.$tc("phrases.boundaryHint")
      const { placeName, isEdited } = this.boundary
      if (!placeName) return this.$tc("phrases.drawnByHand")
      const source = this.$tc("phrases.outlineOf", 1, { name: placeName })
      return isEdited ? `${source} (${this.$tc("words.edited")})` : source
    },
    mapHint() {
      if (this.isDrawing) {
        return this.drawState.cornerCount < 3
          ? this.$tc("phrases.addCorners")
          : this.$tc("phrases.addCornersOrUse")
      }
      if (this.outline) {
        return this.drawState.mode === "direct_select"
          ? this.$tc("phrases.moveCorners")
          : this.$tc("phrases.showCorners")
      }
      if (this.isOutlineMissing) {
        return this.$tc("phrases.noOutlineFor", 1, { name: this.placeName })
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
    selectPlace({ bbox, geometry, properties: { name, display_name } }) {
      this.cancelOutline()
      this.places = null
      // Street addresses have no name of their own.
      this.placeName = name || display_name.split(",")[0]
      this.isOutlineMissing = !["Polygon", "MultiPolygon"].includes(
        geometry.type,
      )
      if (!this.isOutlineMissing) {
        this.openOutline({ geometry, placeName: this.placeName })
      }
      this.$refs.map.showArea(bbox)
    },
    startDrawing() {
      this.$refs.map.startDrawing()
    },
    onBoundaryClicked() {
      if (this.isOutlining) return
      this.openOutline({ ...this.boundary, isBoundary: true })
    },
    openOutline({ geometry, placeName, isEdited = false, isBoundary = false }) {
      this.outline = {
        geometry: Object.freeze(geometry),
        placeName,
        isEdited,
        isBoundary,
      }
      this.$refs.map.openOutline(geometry, { isBoundary })
    },
    onOutlineEdited(geometry) {
      this.outline = {
        ...this.outline,
        geometry: Object.freeze(geometry),
        isEdited: true,
      }
    },
    onOutlineDeleted() {
      if (this.isEditingBoundary) this.replaceBoundary(null)
      this.cancelOutline()
    },
    cancelOutline() {
      if (this.outline) this.placeName = this.boundary?.placeName
      this.closeOutline()
    },
    closeOutline() {
      this.outline = null
      this.isOutlineMissing = false
      this.$refs.map.closeOutline()
    },
    useOutline() {
      if (this.isDrawing) this.$refs.map.finishDrawing()
      const { geometry, placeName, isEdited } = this.outline
      if (geometry !== this.boundary?.geometry) {
        this.replaceBoundary({ geometry, placeName, isEdited })
      }
      this.closeOutline()
    },
    replaceBoundary(boundary) {
      this.previousBoundary = this.boundary
      this.boundary = boundary
      this.$refs.map.showBoundary(boundary?.geometry)
    },
    undo() {
      this.boundary = this.previousBoundary
      this.previousBoundary = null
      this.$refs.map.showBoundary(this.boundary.geometry)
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
