<template>
  <div>
    <form @submit.prevent="submitCredentialForm" :data-vv-scope="formScope">
      <div class="widget-line">
        <widget color="primary" title="TextBee API Credentials">
          <div class="section">
            <div>
              <p>
                Send SMS through Android phones registered on your TextBee
                account.
                <a
                  href="https://micropowermanager.io/integrations-guide/communication/textbee.html"
                  target="_blank"
                  rel="noopener noreferrer"
                >
                  Read the setup guide
                </a>
              </p>
              <div class="md-layout md-gutter">
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <div class="api-key">
                    <md-field
                      :class="{ 'md-invalid': fieldError('apiKey', 'api_key') }"
                    >
                      <label for="apiKey">
                        {{ $tc("phrases.apiKey") }}
                      </label>
                      <md-input
                        id="apiKey"
                        name="apiKey"
                        v-model="credentialService.credential.apiKey"
                        v-validate="'required|min:3'"
                        type="password"
                        @input="clearServerError('api_key')"
                      />
                      <span class="md-error">
                        {{ fieldError("apiKey", "api_key") }}
                      </span>
                    </md-field>
                    <md-button
                      class="md-raised md-accent"
                      type="button"
                      :disabled="!apiKeySaved"
                      @click="loadDevices"
                    >
                      Load devices
                    </md-button>
                  </div>
                </div>
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <md-field
                    :class="{
                      'md-invalid': fieldError('deviceId', 'device_id'),
                    }"
                  >
                    <label for="deviceId">Default device</label>
                    <md-select
                      id="deviceId"
                      name="deviceId"
                      v-model="credentialService.credential.deviceId"
                      :disabled="!apiKeySaved"
                      @md-selected="clearServerError('device_id')"
                    >
                      <md-option
                        v-for="device in deviceOptions(
                          credentialService.credential.deviceId,
                        )"
                        :key="device.id"
                        :value="device.id"
                      >
                        {{ device.label }}
                      </md-option>
                    </md-select>
                    <span class="md-helper-text">
                      {{ defaultDeviceHelp }}
                    </span>
                    <span class="md-error">
                      {{ fieldError("deviceId", "device_id") }}
                    </span>
                  </md-field>
                </div>
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <md-field>
                    <label for="webhookSecret">Webhook secret (optional)</label>
                    <md-input
                      id="webhookSecret"
                      name="webhookSecret"
                      v-model="credentialService.credential.webhookSecret"
                      type="password"
                    />
                    <span class="md-helper-text">
                      Verifies incoming SMS sent to the webhook below
                    </span>
                  </md-field>
                </div>
              </div>
            </div>
            <md-progress-bar md-mode="indeterminate" v-if="loading" />
            <div class="md-layout md-alignment-center-right">
              <md-button class="md-raised md-primary" type="submit">
                {{ $tc("words.save") }}
              </md-button>
            </div>
          </div>
        </widget>
      </div>

      <div class="widget-line">
        <widget color="primary" title="Incoming Messages Webhook">
          <div class="section">
            <div>
              <p>
                To receive SMS in MicroPowerManager, create a webhook
                subscription for
                <strong>MESSAGE_RECEIVED</strong>
                in your TextBee dashboard. Paste this URL, leave the device
                filter empty, and copy its secret into the webhook secret above.
              </p>
              <md-field>
                <label>Webhook URL</label>
                <md-input :value="incomingMessagesUrl" readonly />
              </md-field>
            </div>
            <div class="md-layout md-alignment-center-left">
              <md-button
                class="md-primary"
                @click="copyToClipboard(incomingMessagesUrl)"
              >
                <md-icon>content_copy</md-icon>
                Copy
              </md-button>
            </div>
          </div>
        </widget>
      </div>

      <div class="widget-line">
        <widget color="primary" title="Advanced: Routes per mobile network">
          <div class="section">
            <div>
              <p>
                Only needed where SMS between mobile networks are often lost, as
                in Mozambique. Leave this empty otherwise.
              </p>
              <div class="advanced-toggle" @click="showRoutes = !showRoutes">
                <md-icon>
                  {{
                    showRoutes ? "keyboard_arrow_down" : "keyboard_arrow_right"
                  }}
                </md-icon>
                <span>{{ showRoutes ? "Hide routes" : "Show routes" }}</span>
              </div>
              <template v-if="showRoutes">
                <p>
                  Send each network's numbers through a SIM on that network.
                  Numbers that match no route go out from the default device.
                </p>
                <div
                  v-for="(route, index) in credentialService.credential.routes"
                  :key="index"
                  class="md-layout md-gutter route"
                >
                  <div class="md-layout-item md-size-35 md-small-size-100">
                    <md-field
                      :class="{
                        'md-invalid': fieldError(`routes.${index}.prefix`),
                      }"
                    >
                      <label>Prefix</label>
                      <md-input
                        v-model="route.prefix"
                        :name="`routePrefix${index}`"
                        placeholder="+258 84"
                        @input="clearServerError(`routes.${index}.prefix`)"
                      />
                      <span class="md-error">
                        {{ fieldError(`routes.${index}.prefix`) }}
                      </span>
                    </md-field>
                  </div>
                  <div class="md-layout-item md-size-35 md-small-size-100">
                    <md-field
                      :class="{
                        'md-invalid': fieldError(`routes.${index}.device_id`),
                      }"
                    >
                      <label>Device</label>
                      <md-select
                        v-model="route.deviceId"
                        :disabled="!apiKeySaved"
                        :name="`routeDevice${index}`"
                        @md-selected="selectRouteDevice(route, index)"
                      >
                        <md-option
                          v-for="device in deviceOptions(route.deviceId)"
                          :key="device.id"
                          :value="device.id"
                        >
                          {{ device.label }}
                        </md-option>
                      </md-select>
                      <span class="md-error">
                        {{ fieldError(`routes.${index}.device_id`) }}
                      </span>
                    </md-field>
                  </div>
                  <div class="md-layout-item md-size-20 md-small-size-80">
                    <md-field v-if="simOptions(route).length === 0">
                      <label>SIM</label>
                      <md-input value="Phone default" disabled />
                      <span v-if="routeDevice(route)" class="md-helper-text">
                        Update the TextBee app on this phone to choose a SIM
                      </span>
                    </md-field>
                    <md-field
                      v-else
                      :class="{
                        'md-invalid': fieldError(
                          `routes.${index}.sim_slot_index`,
                        ),
                      }"
                    >
                      <label>SIM</label>
                      <md-select
                        v-model="route.simSlotIndex"
                        :name="`routeSim${index}`"
                        @md-selected="
                          clearServerError(`routes.${index}.sim_slot_index`)
                        "
                      >
                        <md-option
                          v-for="sim in simOptions(route)"
                          :key="sim.slotIndex"
                          :value="sim.slotIndex"
                        >
                          {{ sim.label }}
                        </md-option>
                      </md-select>
                      <span class="md-error">
                        {{ fieldError(`routes.${index}.sim_slot_index`) }}
                      </span>
                    </md-field>
                  </div>
                  <div class="md-layout-item md-size-10 md-small-size-20">
                    <md-button
                      class="md-icon-button"
                      type="button"
                      @click="removeRoute(index)"
                    >
                      <md-icon>delete</md-icon>
                    </md-button>
                  </div>
                </div>
                <md-button
                  class="md-raised"
                  type="button"
                  :disabled="!apiKeySaved"
                  @click="credentialService.addRoute()"
                >
                  <md-icon>add</md-icon>
                  Add route
                </md-button>
              </template>
            </div>
            <template v-if="showRoutes">
              <md-progress-bar md-mode="indeterminate" v-if="loading" />
              <div class="md-layout md-alignment-center-right">
                <md-button class="md-raised md-primary" type="submit">
                  {{ $tc("words.save") }}
                </md-button>
              </div>
            </template>
          </div>
        </widget>
      </div>
    </form>
  </div>
</template>

<script>
import { mapGetters } from "vuex"

import { CredentialService } from "../../services/CredentialService.js"

import { clipboard } from "@/mixins/clipboard.js"
import { fieldErrors } from "@/mixins/fieldErrors.js"
import { baseUrlExternal } from "@/repositories/Client/AxiosClient.js"
import { EventBus } from "@/shared/eventbus.js"
import Widget from "@/shared/Widget.vue"

const FORM_FIELDS = ["api_key", "device_id"]

export default {
  name: "Credential",
  mixins: [fieldErrors, clipboard],
  components: { Widget },
  data() {
    return {
      credentialService: new CredentialService(),
      formScope: "Credential-Form",
      loading: false,
      showRoutes: false,
    }
  },
  async mounted() {
    await this.credentialService.getCredential()
    this.showRoutes = this.credentialService.credential.routes.length > 0
    if (this.apiKeySaved) {
      await this.loadDevices()
    }
  },
  methods: {
    async loadDevices() {
      try {
        this.loading = true
        const devices = await this.credentialService.loadDevices()
        if (devices.length === 0) {
          this.alertNotify("warn", "This TextBee account has no devices yet")
        }
        this.credentialService.credential.routes.forEach(this.fitSimToDevice)
      } catch (e) {
        this.alertNotify("error", e.message)
      }
      this.loading = false
    },
    async submitCredentialForm() {
      const validation = await this.$validator.validateAll(this.formScope)
      if (!validation) {
        return
      }
      const previousApiKey = this.credentialService.savedApiKey
      try {
        this.loading = true
        await this.credentialService.updateCredential()
        this.serverErrors = {}
        this.alertNotify("success", "Credentials updated successfully")
        // The setup wizard step is done once messages can be sent, which needs a default device.
        if (this.credentialService.credential.deviceId) {
          EventBus.$emit("textbee_sms_gateway")
        }
      } catch (error) {
        const fields = Object.keys(error.errors)
        if (fields.some((field) => field.startsWith("routes."))) {
          this.showRoutes = true
        }
        this.showRequestError(
          error,
          fields.filter(
            (field) =>
              FORM_FIELDS.includes(field) || field.startsWith("routes."),
          ),
        )
      }
      this.loading = false
      if (this.credentialService.savedApiKey !== previousApiKey) {
        await this.loadDevices()
      }
    },
    // The backend reports route errors under `routes.<index>.<field>`, which
    // shift when a route is removed.
    removeRoute(index) {
      this.credentialService.removeRoute(index)
      this.serverErrors = {}
    },
    deviceOptions(selectedId) {
      const options = this.credentialService.devices.map((device) => ({
        id: device.id,
        label: [device.name, device.model].filter(Boolean).join(" · "),
      }))
      if (selectedId && !options.some((option) => option.id === selectedId)) {
        options.unshift({ id: selectedId, label: selectedId })
      }
      return options
    },
    routeDevice(route) {
      return this.credentialService.devices.find(
        (device) => device.id === route.deviceId,
      )
    },
    selectRouteDevice(route, index) {
      this.clearServerError(`routes.${index}.device_id`)
      this.fitSimToDevice(route)
    },
    // A phone that reports no SIMs runs a TextBee app that cannot choose one,
    // so its routes send from the app's Default SIM.
    fitSimToDevice(route) {
      const device = this.routeDevice(route)
      if (
        device &&
        !device.sims.some((sim) => sim.slotIndex === route.simSlotIndex)
      ) {
        route.simSlotIndex = device.sims[0]?.slotIndex ?? null
      }
    },
    simOptions(route) {
      const device = this.routeDevice(route)
      // Without the device list, the saved SIM is the only one known.
      const sims = device
        ? device.sims
        : route.simSlotIndex === null
          ? []
          : [{ slotIndex: route.simSlotIndex }]
      return sims.map((sim) => ({
        slotIndex: sim.slotIndex,
        label: [`SIM ${sim.slotIndex + 1}`, sim.carrierName]
          .filter(Boolean)
          .join(" · "),
      }))
    },
  },
  computed: {
    // Devices are listed with the saved key, so an edited key has to be saved first.
    apiKeySaved() {
      return (
        !!this.credentialService.savedApiKey &&
        this.credentialService.savedApiKey ===
          this.credentialService.credential.apiKey
      )
    },
    defaultDeviceHelp() {
      if (!this.apiKeySaved) {
        return "Save the API key to choose a device"
      }
      return this.credentialService.credential.routes.length > 0
        ? "Sends to numbers that match no route"
        : "Sends all messages"
    },
    ...mapGetters({
      authUser: "auth/getAuthenticateUser",
    }),
    incomingMessagesUrl() {
      return `${baseUrlExternal}/api/textbee-sms-gateway/callback/${this.authUser.companyId}/incoming-messages`
    },
  },
}
</script>

<style lang="scss" scoped>
.widget-line + .widget-line {
  margin-top: 1rem;
}

.section {
  padding: 16px;
}

.api-key {
  display: flex;
  align-items: center;
  gap: 1rem;

  .md-button {
    flex-shrink: 0;
  }
}

.advanced-toggle {
  display: flex;
  align-items: center;
  margin-bottom: 1rem;
  cursor: pointer;
  user-select: none;

  .md-icon {
    margin: 0;
  }
}

.route {
  align-items: center;
  // Leaves room for a field error that wraps onto a second line.
  margin-bottom: 1.5rem;
}
</style>
