<template>
  <div class="city-autocomplete">
    <md-field
      md-clearable
      :class="{ 'md-invalid': !!error }"
      @md-clear="focusInput"
    >
      <label :for="inputName">{{ label || $tc("words.city") }}</label>
      <md-menu
        md-direction="bottom-start"
        md-full-width
        :md-offset-y="4"
        :md-active.sync="optionsVisible"
      >
        <!-- Chrome keys its form history on the input's name and only hides it for
             autocomplete="off"; a name without address words also keeps it from
             being classified as an address field. -->
        <md-input
          ref="input"
          :id="inputName"
          :name="inputName"
          v-model="searchTerm"
          autocomplete="off"
          @click="openOptions"
          @input.native="openOptions"
          @blur="closeOptions"
        />
        <md-menu-content class="md-select-menu">
          <md-menu-item
            v-for="city in options"
            :key="city.id"
            @mousedown.native.prevent
            @click="onSelected(city)"
          >
            {{ city.name }}
          </md-menu-item>
          <template v-if="!options.length && !loading">
            <md-menu-item v-if="searchTerm" disabled>
              {{ $tc("phrases.noRecords") }}
            </md-menu-item>
            <md-menu-item
              v-else
              class="register-village-item"
              @mousedown.native.prevent
              @click="$router.push({ name: 'villages' })"
            >
              <md-icon>location_on</md-icon>
              <span class="md-list-item-text register-village">
                {{ $tc("phrases.noVillagesYet") }}
              </span>
              <md-icon>open_in_new</md-icon>
            </md-menu-item>
          </template>
          <md-menu-item
            v-if="page < lastPage"
            :disabled="appending"
            @mousedown.native.prevent
            @click="loadMore"
          >
            <span class="load-more">
              {{ $tc("phrases.loadMore") }}{{ appending ? "…" : "" }}
            </span>
          </md-menu-item>
        </md-menu-content>
      </md-menu>
      <span class="md-error">{{ error }}</span>
    </md-field>
    <md-progress-bar md-mode="indeterminate" v-if="loading && !appending" />
  </div>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import { CityService } from "@/services/CityService.js"

const debounce = require("debounce")

export default {
  name: "CityAutocomplete",
  mixins: [notify],
  props: {
    value: {
      type: Number,
      default: null,
    },
    label: {
      type: String,
      default: null,
    },
    name: {
      type: String,
      default: "city",
    },
    error: {
      type: String,
      default: null,
    },
    exclude: {
      type: Number,
      default: null,
    },
  },
  data() {
    return {
      cityService: new CityService(),
      cities: [],
      searchTerm: "",
      selectedId: null,
      selectedName: "",
      page: 1,
      lastPage: 1,
      loadingPage: null,
      optionsVisible: false,
    }
  },
  created() {
    // Per instance: a debounced function shared through `methods` would let two
    // pickers on the same page cancel each other's search.
    this.searchAfterTyping = debounce(() => this.loadFirstPage(), 300)
  },
  async mounted() {
    await this.loadFirstPage()
    await this.showSelected(this.value)
  },
  computed: {
    // The name prop is the vee-validate field key, so the input gets its own
    // name, free of address words and unique per instance.
    inputName() {
      return `lookup-${this._uid}`
    },
    options() {
      return this.cities.filter((city) => city.id !== this.exclude)
    },
    loading() {
      return this.loadingPage !== null
    },
    appending() {
      return this.loadingPage > 1
    },
  },
  watch: {
    value(cityId) {
      this.showSelected(cityId)
    },
    searchTerm(term) {
      // The field's clear button empties the input directly, which has to reset
      // the selection and bring the unfiltered list back.
      if (term === "") {
        if (this.selectedId !== null) {
          this.selectedId = null
          this.selectedName = ""
          this.$emit("input", null)
          this.$emit("select", null)
        }
        this.loadFirstPage()

        return
      }

      // Selecting a village writes its name into the input; that is not a search.
      if (term === this.selectedName) return

      this.searchAfterTyping()
    },
  },
  methods: {
    // Like md-select, open on click rather than focus: focus fires on mousedown,
    // and a list shifted up over the field to fit the window would then catch
    // the mouseup and close again.
    openOptions() {
      this.optionsVisible = true
    },
    // Clearing the field leaves it ready to type the next search.
    focusInput() {
      if (this.$refs.input) this.$refs.input.$el.focus()
    },
    closeOptions() {
      this.optionsVisible = false
    },
    async loadFirstPage() {
      this.page = 1
      await this.loadPage(1)
    },
    async loadMore() {
      await this.loadPage(this.page + 1)
    },
    async loadPage(page) {
      this.loadingPage = page
      try {
        const { cities, lastPage } = await this.cityService.getCities({
          page,
          term: this.searchTerm,
        })
        this.cities = page === 1 ? cities : [...this.cities, ...cities]
        this.page = page
        this.lastPage = lastPage
      } catch (e) {
        this.alertNotify("error", e.message)
      }
      this.loadingPage = null
    },

    async showSelected(cityId) {
      if (cityId === this.selectedId) return

      if (!cityId) {
        this.selectedId = null
        this.selectedName = ""
        this.searchTerm = ""
        return
      }

      try {
        const city = await this.cityService.getCity(cityId)
        this.selectedId = city.id
        this.selectedName = city.name
        this.searchTerm = city.name
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    onSelected(city) {
      this.selectedId = city.id
      this.selectedName = city.name
      this.searchTerm = city.name
      this.optionsVisible = false
      this.$emit("input", city.id)
      this.$emit("select", city)
    },
  },
}
</script>

<style lang="scss" scoped>
.md-menu {
  width: 100%;
  display: flex;
}

.load-more {
  font-weight: 500;
}

.register-village {
  white-space: normal;
}
</style>
