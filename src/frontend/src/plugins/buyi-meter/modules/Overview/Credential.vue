<template>
  <div>
    <form
      @submit.prevent="submitCredentialForm"
      data-vv-scope="Credential-Form"
      class="Credential-Form"
    >
      <md-card>
        <md-card-header>
          <div class="md-subhead">
            Sell electricity tokens for BuYi keypad meters. When a customer
            pays, a kWh token is created automatically. You'll need the address
            and secret key of the BuYi vending API, and the STS values of your
            meters.
          </div>
        </md-card-header>
        <md-card-content>
          <md-field
            :class="{
              'md-invalid': errors.has('Credential-Form.apiUrl'),
            }"
          >
            <label for="apiUrl">API URL</label>
            <md-input
              id="apiUrl"
              name="apiUrl"
              v-model="credentialService.credential.apiUrl"
              v-validate="'required|url'"
            />
            <md-icon class="field-help">
              help_outline
              <md-tooltip md-direction="left">
                The address of the BuYi vending API, as BuYi gave it to you. It
                ends in /api.
              </md-tooltip>
            </md-icon>
            <span class="md-error">
              {{ errors.first("Credential-Form.apiUrl") }}
            </span>
          </md-field>
          <md-field
            class="with-helper-text"
            :class="{
              'md-invalid': errors.has('Credential-Form.secretKey'),
            }"
          >
            <label for="secretKey">Secret key</label>
            <md-input
              id="secretKey"
              name="secretKey"
              type="password"
              v-model="credentialService.credential.secretKey"
              v-validate="{ required: true, regex: /^[0-9A-Fa-f]{32}$/ }"
            />
            <span class="md-helper-text">
              32 characters, digits and the letters A to F.
            </span>
            <span class="md-error">
              {{ errors.first("Credential-Form.secretKey") }}
            </span>
          </md-field>
          <md-field
            :class="{
              'md-invalid': errors.has('Credential-Form.sgc'),
            }"
          >
            <label for="sgc">Supply Group Code (SGC)</label>
            <md-input
              id="sgc"
              name="sgc"
              type="number"
              v-model="credentialService.credential.sgc"
              v-validate="'required|numeric|min_value:0'"
            />
            <span class="md-error">
              {{ errors.first("Credential-Form.sgc") }}
            </span>
          </md-field>
          <md-field
            :class="{
              'md-invalid': errors.has('Credential-Form.ti'),
            }"
          >
            <label for="ti">Tariff Index (TI)</label>
            <md-input
              id="ti"
              name="ti"
              type="number"
              v-model="credentialService.credential.ti"
              v-validate="'required|numeric|min_value:0'"
            />
            <span class="md-error">
              {{ errors.first("Credential-Form.ti") }}
            </span>
          </md-field>
          <md-field
            :class="{
              'md-invalid': errors.has('Credential-Form.krn'),
            }"
          >
            <label for="krn">Key Revision Number (KRN)</label>
            <md-input
              id="krn"
              name="krn"
              type="number"
              v-model="credentialService.credential.krn"
              v-validate="'required|numeric|min_value:0'"
            />
            <span class="md-error">
              {{ errors.first("Credential-Form.krn") }}
            </span>
          </md-field>
        </md-card-content>
        <md-progress-bar md-mode="indeterminate" v-if="loading" />
        <md-card-actions>
          <md-button
            class="md-raised md-primary"
            type="submit"
            :disabled="loading"
          >
            {{ $tc("words.save") }}
          </md-button>
        </md-card-actions>
      </md-card>
    </form>
  </div>
</template>

<script>
import { CredentialService } from "../../services/CredentialService.js"

import { notify } from "@/mixins/notify.js"
import { EventBus } from "@/shared/eventbus.js"

export default {
  name: "Credential",
  mixins: [notify],
  data() {
    return {
      credentialService: new CredentialService(),
      loading: false,
    }
  },
  async mounted() {
    await this.credentialService.getCredential()
  },
  methods: {
    async submitCredentialForm() {
      let validator = await this.$validator.validateAll("Credential-Form")
      if (!validator) {
        return
      }
      try {
        this.loading = true
        const result = await this.credentialService.updateCredential()
        if (result instanceof Error) {
          throw result
        }
        this.alertNotify("success", "Credentials saved")
        EventBus.$emit("buyi_meter")
      } catch (e) {
        this.alertNotify("error", e.message)
      } finally {
        this.loading = false
      }
    },
  },
}
</script>

<style lang="scss" scoped>
.Credential-Form {
  text-align: left;
}

.field-help {
  cursor: help;
}

.with-helper-text {
  margin-bottom: 36px;
}
</style>
