<template>
  <div>
    <md-field :class="{ 'md-invalid': validationErrors.applianceId }">
      <label for="openpaygo-appliance">{{ $tc("words.appliance") }}</label>
      <md-select
        id="openpaygo-appliance"
        :value="applianceId"
        @input="selectAppliance"
      >
        <md-option
          v-for="appliance in appliances"
          :key="appliance.id"
          :value="appliance.id"
        >
          {{ appliance.name }}
        </md-option>
      </md-select>
      <span class="md-error">{{ validationErrors.applianceId }}</span>
    </md-field>
    <md-field :class="{ 'md-invalid': validationErrors.manufacturerId }">
      <label for="openpaygo-manufacturer">
        {{ $tc("words.manufacturer") }}
      </label>
      <md-select
        id="openpaygo-manufacturer"
        :value="manufacturerId"
        :disabled="!applianceId"
        @input="$emit('update:manufacturerId', $event)"
      >
        <md-option
          v-for="manufacturer in selectableManufacturers"
          :key="manufacturer.id"
          :value="manufacturer.id"
        >
          {{ manufacturer.name }}
        </md-option>
      </md-select>
      <span class="md-error">{{ validationErrors.manufacturerId }}</span>
    </md-field>
    <p v-if="applianceId && !selectableManufacturers.length">
      {{ $tc("phrases.openPaygoNoManufacturer") }}
    </p>
  </div>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import { ApplianceService } from "@/services/ApplianceService.js"
import { ManufacturerService } from "@/services/ManufacturerService.js"

const MANUFACTURER_TYPE_BY_APPLIANCE_TYPE_ID = { 1: "shs", 2: "e-bike" }

export default {
  name: "ApplianceManufacturerFields",
  mixins: [notify],
  props: {
    applianceId: { type: Number, default: null },
    manufacturerId: { type: Number, default: null },
    validationErrors: { type: Object, default: () => ({}) },
  },
  data() {
    return {
      appliances: [],
      manufacturers: [],
    }
  },
  computed: {
    selectableManufacturers() {
      return this.manufacturersFor(this.applianceId)
    },
  },
  mounted() {
    this.loadOptions()
  },
  methods: {
    async loadOptions() {
      try {
        const [appliances, manufacturers] = await Promise.all([
          new ApplianceService().getAppliances(),
          new ManufacturerService().getManufacturers(),
        ])
        this.appliances = appliances.filter(
          (appliance) =>
            appliance.appliance_type_id in
            MANUFACTURER_TYPE_BY_APPLIANCE_TYPE_ID,
        )
        this.manufacturers = manufacturers
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    manufacturersFor(applianceId) {
      const appliance = this.appliances.find(({ id }) => id === applianceId)
      const type =
        MANUFACTURER_TYPE_BY_APPLIANCE_TYPE_ID[appliance?.appliance_type_id]

      return this.manufacturers.filter(
        (manufacturer) => manufacturer.type === type,
      )
    },
    selectAppliance(applianceId) {
      this.$emit("update:applianceId", applianceId)
      const isStillSelectable = this.manufacturersFor(applianceId).some(
        ({ id }) => id === this.manufacturerId,
      )
      if (!isStillSelectable) this.$emit("update:manufacturerId", null)
    },
  },
}
</script>
