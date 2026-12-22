<template>
  <div>
    <widget
      :title="$tc('words.devices')"
      :paginator="service.paginator"
      :subscriber="subscriber"
      route_name="/openpaygo-vending/devices"
      color="primary"
    >
      <md-table md-card style="margin-left: 0">
        <md-table-row>
          <md-table-head>{{ $tc("phrases.serialNumber") }}</md-table-head>
          <md-table-head>{{ $tc("words.deviceType") }}</md-table-head>
          <md-table-head>{{ $tc("words.owner") }}</md-table-head>
          <md-table-head>{{ $tc("words.appliance") }}</md-table-head>
          <md-table-head>{{ $tc("words.manufacturer") }}</md-table-head>
          <md-table-head>{{ $tc("phrases.deviceMapping") }}</md-table-head>
          <md-table-head>
            {{ $tc("phrases.openPaygoStartingCode") }}
          </md-table-head>
          <md-table-head>
            {{ $tc("phrases.openPaygoTokenCount") }}
          </md-table-head>
          <md-table-head>
            {{ $tc("phrases.openPaygoTimeDivider") }}
          </md-table-head>
        </md-table-row>
        <md-table-row
          v-for="device in service.list"
          :key="device.id"
          :class="{ clickable: detailRoute(device) }"
          @click="openDevice(device)"
        >
          <md-table-cell>{{ device.serialNumber }}</md-table-cell>
          <md-table-cell>
            {{ $tc(`words.${device.deviceType}`) }}
          </md-table-cell>
          <md-table-cell>{{ device.owner }}</md-table-cell>
          <md-table-cell>{{ device.appliance }}</md-table-cell>
          <md-table-cell>{{ device.manufacturer }}</md-table-cell>
          <md-table-cell>
            <md-icon :class="isMapped(device) ? 'mapped' : 'not-mapped'">
              {{ isMapped(device) ? "vpn_key" : "vpn_key_off" }}
            </md-icon>
            {{ mappingStatusLabel(device.manufacturerMappingStatus) }}
          </md-table-cell>
          <md-table-cell>{{ device.startingCode ?? "—" }}</md-table-cell>
          <md-table-cell>{{ device.tokenCount ?? "—" }}</md-table-cell>
          <md-table-cell>{{ device.timeDivider ?? "—" }}</md-table-cell>
        </md-table-row>
      </md-table>
    </widget>
  </div>
</template>

<script>
import { OpenPaygoManagedDeviceService } from "../../services/OpenPaygoManagedDeviceService.js"

import { mappingStatus } from "@/mixins/mappingStatus.js"
import { EventBus } from "@/shared/eventbus.js"
import Widget from "@/shared/Widget.vue"

export default {
  name: "OpenPaygoDeviceList",
  components: { Widget },
  mixins: [mappingStatus],
  data() {
    return {
      service: new OpenPaygoManagedDeviceService(),
      subscriber: "openPaygoDeviceList",
    }
  },
  mounted() {
    EventBus.$on("pageLoaded", this.reloadList)
  },
  beforeDestroy() {
    EventBus.$off("pageLoaded", this.reloadList)
  },
  methods: {
    isMapped(device) {
      return device.manufacturerMappingStatus === "mapped"
    },
    // E-bikes have no detail page of their own.
    detailRoute(device) {
      if (device.deviceType === "solar_home_system") {
        return `/solar-home-systems/${device.unitId}`
      }
      if (device.deviceType === "meter") {
        return `/meters/${device.serialNumber}`
      }
      return null
    },
    openDevice(device) {
      const route = this.detailRoute(device)
      if (route) this.$router.push(route)
    },
    reloadList(subscriber, rows) {
      if (subscriber !== this.subscriber) {
        return
      }
      this.service.updateList(rows)
      EventBus.$emit(
        "widgetContentLoaded",
        this.subscriber,
        this.service.list.length,
      )
    },
  },
}
</script>

<style scoped lang="scss">
.clickable {
  cursor: pointer;
}

.mapped {
  color: #2e7d32;
}

.not-mapped {
  color: #b00020;
}
</style>
