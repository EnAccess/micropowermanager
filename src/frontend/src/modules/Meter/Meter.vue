<template>
  <div class="page-container" id="widget-grid">
    <div class="md-layout">
      <div class="md-layout-item md-size-100 md-small-size-100">
        <div class="md-layout md-gutter md-size-100">
          <div class="md-layout-item md-layout-size-50 md-small-size-100">
            <meter-basic v-if="showDetails" :meter="meterDetailService.meter" />
          </div>
          <div class="md-layout-item md-layout-size-50 md-small-size-100">
            <meter-details
              v-if="showDetails"
              :meter="meterDetailService.meter"
              @updated="updateMeterDetails"
            />
          </div>
        </div>
      </div>
      <div
        class="md-layout-item md-size-100 md-small-size-100"
        v-if="showDetails && meterDetailService.meter.deviceId"
      >
        <!-- Keyed on the owner so its capabilities reload after the owner changes. -->
        <manufacturer-control
          :key="meterDetailService.meter.owner?.id"
          :device-id="meterDetailService.meter.deviceId"
          :serial-number="meterDetailService.meter.serialNumber"
          :manufacturer-name="meterDetailService.meter.manufacturer?.name"
          :status="meterDetailService.meter.manufacturerMappingStatus"
          :checked-at="meterDetailService.meter.manufacturerMappingCheckedAt"
          @token-generated="reloadTransactions"
        />
      </div>
      <div
        class="md-layout-item md-size-100 md-small-size-100"
        v-if="transactions"
      >
        <device-transactions :transactions="transactions" />
      </div>
      <div class="md-layout-item md-size-100 md-small-size-100">
        <meter-readings
          v-if="showMeterReadings"
          :meter="meterDetailService.meter"
        />
      </div>
    </div>
  </div>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import ManufacturerControl from "@/modules/Device/ManufacturerControl.vue"
import DeviceTransactions from "@/modules/Device/Transactions.vue"
import MeterBasic from "@/modules/Meter/Basic.vue"
import MeterDetails from "@/modules/Meter/Details.vue"
import MeterReadings from "@/modules/Meter/Readings.vue"
import { MeterDetailService } from "@/services/MeterDetailService.js"
import { Transactions } from "@/services/TransactionService.js"
import { EventBus } from "@/shared/eventbus.js"

export default {
  name: "Meter",
  mixins: [notify],
  components: {
    MeterBasic,
    MeterDetails,
    DeviceTransactions,
    MeterReadings,
    ManufacturerControl,
  },
  data() {
    return {
      serialNumber: this.$route.params.id,
      meterDetailService: new MeterDetailService(),
      transactions: null,
    }
  },
  watch: {
    // The list is keyed on the device, which is only known once the meter has loaded.
    "meterDetailService.meter.deviceId"(deviceId) {
      this.transactions =
        deviceId && this.$can("transactions")
          ? new Transactions(deviceId)
          : null
    },
  },
  created() {
    this.getMeterDetails()
  },
  methods: {
    async getMeterDetails() {
      try {
        await this.meterDetailService.getDetail(this.serialNumber)
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    async updateMeterDetails(meterDetail) {
      try {
        await this.meterDetailService.updateMeterDetails(meterDetail)
        this.alertNotify("success", this.$t("phrases.successfullyUpdated"))
        await this.getMeterDetails()
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    reloadTransactions() {
      EventBus.$emit("loadPage", this.transactions.paginator)
    },
  },
  computed: {
    showMeterReadings() {
      if (!this.meterDetailService.meter.meterType) {
        return false
      } else return this.meterDetailService.meter.meterType.online === 1
    },
    showDetails() {
      return this.meterDetailService.meter.loaded === true
    },
  },
}
</script>

<style scoped lang="scss">
.asd__inner-wrapper {
  margin-left: 0 !important;
}

.asd__wrapper--datepicker-open {
  right: 20px !important;
}

.mt-15 {
  margin-top: 15px;
}

.list-container {
  max-height: 200px;
  overflow: hidden;
  overflow-y: scroll;
}

.list-item {
  padding: 20px;
  margin: 0.5rem 0;
  cursor: pointer;
  border-bottom: 1px dotted;
}

.list-item-info {
  padding: 5px;
  color: #514e50;
  font-size: 0.8rem;
}

.list-item:hover {
  color: white;
  background-color: rgba(15, 15, 15, 0.8);
}

.md-autocomplete-item {
  z-index: 110;
}

.meter-overview-detail {
  margin-top: 1vh;
}

.meter-overview-card {
  min-height: 195px;
}
</style>
