<template>
  <div class="page-container">
    <div class="md-layout md-gutter">
      <div class="md-layout-item md-size-50 md-small-size-100">
        <basic-details
          :shs="shs"
          @widget-loaded="handleWidgetLoaded"
          @updated="getSolarHomeSystem"
          @deleted="$router.push('/solar-home-systems')"
        />
      </div>

      <div
        class="md-layout-item md-size-50 md-small-size-100"
        v-if="hasPersonData"
      >
        <owner
          :person="shs.device.person"
          @widget-loaded="handleWidgetLoaded"
        />
      </div>
    </div>

    <div class="md-layout md-gutter" v-if="shs.device">
      <div class="md-layout-item md-size-50 md-small-size-100">
        <manufacturer-control
          :device-id="shs.device.id"
          :serial-number="shs.serialNumber"
          :manufacturer-name="shs.manufacturer?.name"
          :status="shs.device.manufacturerMappingStatus"
          :checked-at="shs.device.manufacturerMappingCheckedAt"
          @token-generated="reloadTransactions"
        />
      </div>
    </div>

    <div class="md-layout md-gutter" v-if="hasAddressData">
      <div class="md-layout-item md-size-100">
        <location
          :device="shs.device"
          :serialNumber="shs.serialNumber"
          :id="shs.id"
          @widget-loaded="handleWidgetLoaded"
        />
      </div>
    </div>

    <div class="md-layout md-gutter" v-if="transactions">
      <div class="md-layout-item md-size-100">
        <device-transactions :transactions="transactions" />
      </div>
    </div>
  </div>
</template>

<script>
import BasicDetails from "./BasicDetails.vue"
import Location from "./Location.vue"
import Owner from "./Owner.vue"

import { notify } from "@/mixins/notify.js"
import ManufacturerControl from "@/modules/Device/ManufacturerControl.vue"
import DeviceTransactions from "@/modules/Device/Transactions.vue"
import { SolarHomeSystemService } from "@/services/SolarHomeSystemService.js"
import { Transactions } from "@/services/TransactionService.js"
import { EventBus } from "@/shared/eventbus.js"

export default {
  name: "SolarHomeSystemDetail",
  mixins: [notify],
  components: {
    BasicDetails,
    Owner,
    Location,
    DeviceTransactions,
    ManufacturerControl,
  },
  data() {
    return {
      serialNumber: this.$route.params.id,
      solarHomeSystemService: new SolarHomeSystemService(),
      shs: {},
      transactions: null,
      loadedWidgets: {
        details: false,
        owner: false,
        location: false,
      },
    }
  },
  computed: {
    hasPersonData() {
      return this.shs.device && this.shs.device.person
    },
    hasAddressData() {
      return (
        this.shs.device &&
        this.shs.device.person &&
        this.shs.device.person.addresses
      )
    },
  },
  watch: {
    // The list is keyed on the device, which is only known once the SHS has loaded.
    "shs.device.id"(deviceId) {
      this.transactions =
        deviceId && this.$can("transactions")
          ? new Transactions(deviceId)
          : null
    },
  },
  created() {
    this.getSolarHomeSystem()
  },
  methods: {
    async getSolarHomeSystem() {
      try {
        const shsData = await this.solarHomeSystemService.getSolarHomeSystem(
          this.serialNumber,
        )
        if (shsData) {
          this.shs = shsData
        }
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    handleWidgetLoaded(widgetName) {
      this.loadedWidgets[widgetName] = true

      switch (widgetName) {
        case "details":
          EventBus.$emit("widgetContentLoaded", "shs-details", 1)
          break
        case "owner":
          EventBus.$emit("widgetContentLoaded", "shs-owner", 1)
          break
        case "location":
          EventBus.$emit("widgetContentLoaded", "shs-location", 1)
          break
      }
    },
    reloadTransactions() {
      EventBus.$emit("loadPage", this.transactions.paginator)
    },
  },
}
</script>

<style scoped lang="scss">
.page-container {
  padding: 16px;
}
</style>
