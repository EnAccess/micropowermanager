<template>
  <div class="country-select">
    <md-field
      md-clearable
      :class="{ 'md-invalid': !!error }"
      @md-clear="focusInput"
    >
      <label :for="inputName">{{ label || $tc("words.country") }}</label>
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
            v-for="country in options"
            :key="country.id"
            @mousedown.native.prevent
            @click="onSelected(country)"
          >
            {{ country.country_name }}
          </md-menu-item>
          <md-menu-item v-if="!options.length" disabled>
            {{ $tc("phrases.noRecords") }}
          </md-menu-item>
        </md-menu-content>
      </md-menu>
      <span class="md-error">{{ error }}</span>
    </md-field>
  </div>
</template>

<script>
import { mapGetters } from "vuex"

import { notify } from "@/mixins/notify.js"

export default {
  name: "CountrySelect",
  mixins: [notify],
  props: {
    value: {
      type: [Number, String],
      default: null,
    },
    // The country field the model holds: ids for relations, names where the
    // country is stored as text (main settings).
    valueKey: {
      type: String,
      default: "id",
      validator: (key) => ["id", "country_name"].includes(key),
    },
    label: {
      type: String,
      default: null,
    },
    error: {
      type: String,
      default: null,
    },
  },
  data() {
    return {
      searchTerm: "",
      optionsVisible: false,
    }
  },
  async mounted() {
    try {
      await this.$store.dispatch("country/setCountries")
    } catch (e) {
      this.alertNotify("error", e.message)
    }
  },
  computed: {
    // Free of address words and unique per instance, so Chrome neither
    // classifies the input as an address field nor matches saved form history.
    inputName() {
      return `lookup-${this._uid}`
    },
    ...mapGetters({
      countries: "country/getCountries",
    }),
    selectedCountry() {
      return (
        this.countries.find(
          (country) => country[this.valueKey] === this.value,
        ) ?? null
      )
    },
    options() {
      const term = this.searchTerm.trim().toLowerCase()
      // The input shows the selected country's name; reopening the list should
      // offer every country rather than only the one already chosen.
      if (!term || term === this.selectedCountry?.country_name.toLowerCase()) {
        return this.countries
      }

      return this.countries.filter((country) =>
        country.country_name.toLowerCase().includes(term),
      )
    },
  },
  watch: {
    selectedCountry: {
      immediate: true,
      handler(country) {
        this.searchTerm = country ? country.country_name : ""
      },
    },
    searchTerm(term) {
      // The field's clear button empties the input directly, which has to reset
      // the selection.
      if (term === "" && this.value !== null) {
        this.$emit("input", null)
        this.$emit("select", null)
      }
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
    // Typed text that was never picked from the list is not a country, so the
    // input falls back to the current selection.
    closeOptions() {
      this.optionsVisible = false
      this.searchTerm = this.selectedCountry
        ? this.selectedCountry.country_name
        : ""
    },
    onSelected(country) {
      this.searchTerm = country.country_name
      this.optionsVisible = false
      this.$emit("input", country[this.valueKey])
      this.$emit("select", country)
    },
  },
}
</script>

<style lang="scss" scoped>
.md-menu {
  width: 100%;
  display: flex;
}
</style>
