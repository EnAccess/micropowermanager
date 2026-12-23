<template>
  <widget :title="$tc('phrases.openPaygoRegistration')" color="primary">
    <md-card>
      <md-card-content>
        <form class="md-layout md-gutter" @submit.prevent="register">
          <div class="md-layout-item md-size-100">
            <md-field :class="{ 'md-invalid': validationErrors.serialNumber }">
              <label for="openpaygo-serial-number">
                {{ $tc("phrases.serialNumber") }}
              </label>
              <md-input
                id="openpaygo-serial-number"
                v-model.trim="registration.serialNumber"
                autocomplete="off"
              />
              <span class="md-error">{{ validationErrors.serialNumber }}</span>
            </md-field>
          </div>

          <appliance-manufacturer-fields
            class="md-layout-item md-size-100"
            :appliance-id.sync="registration.applianceId"
            :manufacturer-id.sync="registration.manufacturerId"
            :validation-errors="validationErrors"
          />

          <div class="md-layout-item md-size-100">
            <md-field :class="{ 'md-invalid': validationErrors.secretKey }">
              <label for="openpaygo-secret-key">
                {{ $tc("phrases.openPaygoSecretKey") }}
              </label>
              <md-input
                id="openpaygo-secret-key"
                v-model.trim="registration.secretKey"
                type="password"
                autocomplete="off"
                spellcheck="false"
              />
              <span class="md-error">{{ validationErrors.secretKey }}</span>
            </md-field>
          </div>

          <div class="md-layout-item md-size-33 md-small-size-100">
            <md-field :class="{ 'md-invalid': validationErrors.startingCode }">
              <label for="openpaygo-starting-code">
                {{ $tc("phrases.openPaygoStartingCode") }}
              </label>
              <md-input
                id="openpaygo-starting-code"
                v-model="registration.startingCode"
                type="number"
                min="1"
                max="999999999"
                step="1"
              />
              <span class="md-error">{{ validationErrors.startingCode }}</span>
            </md-field>
          </div>

          <div class="md-layout-item md-size-33 md-small-size-100">
            <md-field :class="{ 'md-invalid': validationErrors.tokenCount }">
              <label for="openpaygo-token-count">
                {{ $tc("phrases.openPaygoNextCounter") }}
              </label>
              <md-input
                id="openpaygo-token-count"
                v-model="registration.tokenCount"
                type="number"
                min="0"
                max="65533"
                step="1"
              />
              <span class="md-error">{{ validationErrors.tokenCount }}</span>
            </md-field>
          </div>

          <div class="md-layout-item md-size-33 md-small-size-100">
            <md-field :class="{ 'md-invalid': validationErrors.timeDivider }">
              <label for="openpaygo-time-divider">
                {{ $tc("phrases.openPaygoTimeDivider") }}
              </label>
              <md-input
                id="openpaygo-time-divider"
                v-model="registration.timeDivider"
                type="number"
                min="1"
                max="255"
                step="1"
              />
              <span class="md-error">{{ validationErrors.timeDivider }}</span>
            </md-field>
          </div>
        </form>
        <md-progress-bar md-mode="indeterminate" v-if="loading" />
      </md-card-content>
      <md-card-actions>
        <md-button
          class="md-primary md-raised"
          :disabled="loading"
          @click="register"
        >
          {{ $tc("words.register") }}
        </md-button>
      </md-card-actions>
    </md-card>
  </widget>
</template>

<script>
import { OpenPaygoVendingService } from "../../services/OpenPaygoVendingService.js"
import ApplianceManufacturerFields from "../ApplianceManufacturerFields.vue"

import { notify } from "@/mixins/notify.js"
import Widget from "@/shared/Widget.vue"

export default {
  name: "OpenPaygoRegistration",
  components: { ApplianceManufacturerFields, Widget },
  mixins: [notify],
  data() {
    return {
      openPaygoVendingService: new OpenPaygoVendingService(),
      loading: false,
      validationErrors: {},
      registration: this.emptyRegistration(),
    }
  },
  beforeDestroy() {
    this.registration.secretKey = ""
  },
  methods: {
    emptyRegistration() {
      return {
        serialNumber: "",
        applianceId: null,
        manufacturerId: null,
        secretKey: "",
        startingCode: "",
        tokenCount: "",
        timeDivider: "",
      }
    },
    validateRegistration() {
      const validationErrors = {}
      const serialNumber = this.registration.serialNumber
      if (serialNumber.length < 8 || serialNumber.length > 15) {
        validationErrors.serialNumber = this.$tc(
          "phrases.shsSerialNumberLength",
        )
      }
      if (!this.registration.applianceId) {
        validationErrors.applianceId = this.$tc(
          "phrases.openPaygoApplianceRequired",
        )
      }
      if (!this.registration.manufacturerId) {
        validationErrors.manufacturerId = this.$tc(
          "phrases.openPaygoManufacturerRequired",
        )
      }
      if (!/^[0-9a-fA-F]{32}$/.test(this.registration.secretKey)) {
        validationErrors.secretKey = this.$tc("phrases.openPaygoSecretInvalid")
      }

      const boundedIntegers = [
        ["startingCode", "phrases.openPaygoStartingCode", 1, 999999999],
        ["tokenCount", "phrases.openPaygoNextCounter", 0, 65533],
        ["timeDivider", "phrases.openPaygoTimeDivider", 1, 255],
      ]
      for (const [field, labelKey, minimum, maximum] of boundedIntegers) {
        const value = Number(this.registration[field])
        if (
          String(this.registration[field] ?? "").trim() === "" ||
          !Number.isInteger(value) ||
          value < minimum ||
          value > maximum
        ) {
          validationErrors[field] = this.$tc(
            "phrases.openPaygoIntegerRange",
            1,
            {
              field: this.$tc(labelKey),
              minimum,
              maximum,
            },
          )
        }
      }

      this.validationErrors = validationErrors
      return Object.keys(validationErrors).length === 0
    },
    async register() {
      if (this.loading || !this.validateRegistration()) return

      this.loading = true
      try {
        await this.openPaygoVendingService.registerDevice({
          ...this.registration,
          startingCode: Number(this.registration.startingCode),
          tokenCount: Number(this.registration.tokenCount),
          timeDivider: Number(this.registration.timeDivider),
        })
        this.registration = this.emptyRegistration()
        this.alertNotify("success", this.$tc("phrases.openPaygoRegistered"))
      } catch (error) {
        this.alertNotify("error", error.message)
      } finally {
        this.loading = false
      }
    },
  },
}
</script>
