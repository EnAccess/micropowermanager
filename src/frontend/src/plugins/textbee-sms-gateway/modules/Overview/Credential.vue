<template>
  <div>
    <form
      @submit.prevent="submitCredentialForm"
      data-vv-scope="Credential-Form"
      class="Credential-Form"
    >
      <md-card>
        <md-card-header>
          <div class="md-title">TextBee SMS Gateway Configuration</div>
          <div class="md-subhead">
            Configure your TextBee API credentials to send SMS through your
            Android devices.
            <a
              href="https://textbee.dev/"
              target="_blank"
              rel="noopener noreferrer"
            >
              Learn more about TextBee
            </a>
          </div>
        </md-card-header>
        <md-card-content>
          <div class="md-layout md-gutter">
            <div
              class="md-layout-item md-small-size-100 md-xsmall-size-100 md-medium-size-100 md-size-50"
            >
              <div class="md-layout md-gutter">
                <div
                  class="md-layout-item md-xlarge-size-100 md-large-size-100 md-medium-size-100 md-small-size-100"
                >
                  <md-field
                    :class="{
                      'md-invalid': errors.has('Credential-Form.apiKey'),
                    }"
                  >
                    <label for="apiKey">
                      {{ $tc("phrases.apiKey") }}
                    </label>
                    <md-input
                      id="apiKey"
                      name="apiKey"
                      v-model="credentialService.credential.apiKey"
                      v-validate="'required|min:3'"
                      placeholder="Your TextBee API Key"
                      type="password"
                    />
                    <span class="md-error">
                      {{ errors.first("Credential-Form.apiKey") }}
                    </span>
                  </md-field>
                  <md-button
                    class="md-raised md-accent load-devices"
                    type="button"
                    :disabled="!credentialService.credential.apiKey"
                    @click="loadDevices"
                  >
                    Load devices
                  </md-button>
                </div>

                <div
                  class="md-layout-item md-xlarge-size-100 md-large-size-100 md-medium-size-100 md-small-size-100"
                >
                  <md-field
                    :class="{
                      'md-invalid': errors.has('Credential-Form.deviceId'),
                    }"
                  >
                    <label for="deviceId">Default device</label>
                    <md-select
                      id="deviceId"
                      name="deviceId"
                      v-model="credentialService.credential.deviceId"
                      v-validate="'required'"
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
                      Sends to numbers that match no route
                    </span>
                    <span class="md-error">
                      {{ errors.first("Credential-Form.deviceId") }}
                    </span>
                  </md-field>
                </div>

                <div
                  class="md-layout-item md-xlarge-size-100 md-large-size-100 md-medium-size-100 md-small-size-100"
                >
                  <md-field>
                    <label for="webhookSecret">Webhook Secret (Optional)</label>
                    <md-input
                      id="webhookSecret"
                      name="webhookSecret"
                      v-model="credentialService.credential.webhookSecret"
                      placeholder="HMAC secret for incoming SMS verification"
                      type="password"
                    />
                    <span class="md-helper-text">
                      Required for receiving incoming SMS via webhooks
                    </span>
                  </md-field>
                </div>
              </div>
            </div>

            <div
              class="md-layout-item md-small-size-100 md-xsmall-size-100 md-medium-size-100 md-size-50"
            >
              <div class="info-box">
                <h3>How to get your credentials:</h3>
                <ol>
                  <li>
                    Visit
                    <a
                      href="https://textbee.dev/"
                      target="_blank"
                      rel="noopener noreferrer"
                    >
                      TextBee.dev
                    </a>
                    and create an account
                  </li>
                  <li>
                    Download and install the TextBee Android app on each phone
                  </li>
                  <li>Login to your TextBee account in the app</li>
                  <li>Generate an API key from the TextBee dashboard</li>
                  <li>
                    Paste the API key, click Load devices and choose the default
                    device
                  </li>
                  <li>
                    (Optional) Set up a webhook subscription in TextBee for
                    incoming SMS, leave its device filter empty, and copy the
                    webhook secret
                  </li>
                </ol>

                <div class="pricing-info">
                  <p>
                    <strong>Pricing:</strong>
                    The free plan includes 1 device and up to 300
                    messages/month. Paid plans allow more devices.
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="routes">
            <div class="md-subheading">Routes</div>
            <p class="md-caption">
              Messages between mobile networks often fail. Send each network's
              numbers through a SIM on that network. Numbers that match no
              prefix go out from the default device.
            </p>
            <div
              v-for="(route, index) in credentialService.credential.routes"
              :key="index"
              class="md-layout md-gutter route"
            >
              <div class="md-layout-item md-size-40 md-small-size-100">
                <md-chips
                  v-model="route.prefixes"
                  :class="{ 'md-invalid': prefixError(index) }"
                  md-placeholder="e.g. +25884"
                  md-check-duplicated
                  @input="clearPrefixErrors(index)"
                >
                  <label>Prefixes</label>
                  <span class="md-error">{{ prefixError(index) }}</span>
                </md-chips>
              </div>
              <div class="md-layout-item md-size-30 md-small-size-100">
                <md-field
                  :class="{
                    'md-invalid': errors.has(
                      `Credential-Form.routeDevice${index}`,
                    ),
                  }"
                >
                  <label>Device</label>
                  <md-select
                    v-model="route.deviceId"
                    :name="`routeDevice${index}`"
                    v-validate="'required'"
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
                    {{ errors.first(`Credential-Form.routeDevice${index}`) }}
                  </span>
                </md-field>
              </div>
              <div class="md-layout-item md-size-20 md-small-size-80">
                <md-field>
                  <label>SIM</label>
                  <md-select
                    v-model="route.simSlotIndex"
                    :name="`routeSim${index}`"
                  >
                    <md-option
                      v-for="sim in simOptions(route)"
                      :key="String(sim.value)"
                      :value="sim.value"
                    >
                      {{ sim.label }}
                    </md-option>
                  </md-select>
                </md-field>
              </div>
              <div
                class="md-layout-item md-size-10 md-small-size-20 route-remove"
              >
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
              @click="credentialService.addRoute()"
            >
              <md-icon>add</md-icon>
              Add route
            </md-button>
          </div>

          <div class="md-layout md-gutter" style="padding: 2.5rem">
            <div
              class="md-layout-item md-xlarge-size-100 md-large-size-100 md-medium-size-100 md-small-size-100 md-layout-item--right"
            >
              <span style="font-weight: bold">
                Incoming Messages Webhook URL:
                <p class="token-value">{{ incomingMessagesUrl }}</p>
              </span>
            </div>
          </div>
        </md-card-content>
        <md-progress-bar md-mode="indeterminate" v-if="loading" />
        <md-card-actions>
          <md-button class="md-raised md-primary" type="submit">
            {{ $tc("words.save") }}
          </md-button>
        </md-card-actions>
      </md-card>
    </form>
  </div>
</template>

<script>
import { mapGetters } from "vuex"

import { CredentialService } from "../../services/CredentialService.js"

import { fieldErrors } from "@/mixins/fieldErrors.js"
import { baseUrlExternal } from "@/repositories/Client/AxiosClient.js"
import { EventBus } from "@/shared/eventbus.js"

export default {
  name: "Credential",
  mixins: [fieldErrors],
  data() {
    return {
      credentialService: new CredentialService(),
      loading: false,
    }
  },
  async mounted() {
    await this.credentialService.getCredential()
    if (this.credentialService.credential.apiKey) {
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
      } catch (e) {
        this.alertNotify("error", e.message)
      }
      this.loading = false
    },
    async submitCredentialForm() {
      let validator = await this.$validator.validateAll("Credential-Form")
      if (!validator) {
        return
      }
      try {
        this.loading = true
        await this.credentialService.updateCredential()
        this.alertNotify("success", "Credentials updated successfully")
        EventBus.$emit("textbee_sms_gateway")
      } catch (error) {
        this.showRequestError(
          error,
          Object.keys(error.errors).filter((field) =>
            /^routes\.\d+\.prefixes/.test(field),
          ),
        )
      }
      this.loading = false
    },
    prefixError(index) {
      const field = Object.keys(this.serverErrors).find((key) =>
        key.startsWith(`routes.${index}.prefixes`),
      )
      return field ? this.serverErrors[field][0] : null
    },
    clearPrefixErrors(index) {
      Object.keys(this.serverErrors)
        .filter((key) => key.startsWith(`routes.${index}.prefixes`))
        .forEach((key) => this.clearServerError(key))
    },
    // Server errors are keyed by route position, which shifts when a route is removed.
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
    simOptions(route) {
      const device = this.credentialService.devices.find(
        (candidate) => candidate.id === route.deviceId,
      )
      // A phone that has not reported its SIMs to TextBee yet still has slots to choose from.
      const sims = device?.sims.length
        ? [...device.sims]
        : [{ slotIndex: 0 }, { slotIndex: 1 }]
      if (
        route.simSlotIndex !== null &&
        !sims.some((sim) => sim.slotIndex === route.simSlotIndex)
      ) {
        sims.push({ slotIndex: route.simSlotIndex })
      }
      return [
        { value: null, label: "Phone default" },
        ...sims.map((sim) => ({
          value: sim.slotIndex,
          label: [`SIM ${sim.slotIndex + 1}`, sim.carrierName]
            .filter(Boolean)
            .join(" · "),
        })),
      ]
    },
  },
  computed: {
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
.md-card {
  height: 100% !important;
}

.Credential-Form {
  height: 100% !important;
}

.load-devices {
  margin: 0 0 1rem;
}

.routes {
  margin-top: 2rem;

  .md-caption {
    margin: 0.25rem 0 1rem;
  }
}

.route {
  align-items: center;
}

.route-remove {
  text-align: right;
}

.info-box {
  padding: 1.5rem;
  background-color: #f8f9fa;
  border-radius: 4px;
  border-left: 4px solid #4caf50;

  h3 {
    margin-top: 0;
    color: #333;
    font-size: 1.1rem;
    margin-bottom: 1rem;
  }

  ol {
    padding-left: 1.5rem;
    margin-bottom: 1rem;

    li {
      margin-bottom: 0.5rem;
      line-height: 1.5;
    }
  }

  a {
    color: #4caf50;
    text-decoration: none;
    font-weight: 500;

    &:hover {
      text-decoration: underline;
    }
  }

  .pricing-info {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #ddd;

    p {
      margin: 0;
      color: #666;
    }
  }
}

.token-value {
  font-size: 16px;
  color: #333;
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 4px;
  background-color: #f9f9f9;
  font-weight: normal;
}

.md-subhead {
  margin-top: 0.5rem;
  font-size: 0.9rem;

  a {
    color: #4caf50;
    text-decoration: none;
    font-weight: 500;

    &:hover {
      text-decoration: underline;
    }
  }
}
</style>
