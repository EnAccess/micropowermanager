<template>
  <form class="md-layout">
    <md-card class="md-layout-item md-size-100">
      <md-card-content>
        <div class="md-layout md-gutter">
          <div class="md-layout-item md-size-100">
            <md-field
              :class="{
                'md-invalid': !!fieldError($tc('words.name'), 'username'),
              }"
            >
              <label>{{ $tc("words.name") }}</label>
              <md-input
                v-model="ticketUserService.newUser.name"
                :name="$tc('words.name')"
                id="name"
                v-validate="'required|min:3'"
              ></md-input>
              <span class="md-error">
                {{ fieldError($tc("words.name"), "username") }}
              </span>
            </md-field>
            <phone-input
              v-model="ticketUserService.newUser.phone"
              data-vv-name="phone"
              v-validate="'required'"
              :error="fieldError('phone')"
              @input="clearServerError('phone')"
            />
          </div>
        </div>
        <md-progress-bar md-mode="indeterminate" v-if="saving" />
      </md-card-content>

      <md-card-actions>
        <md-button
          type="button"
          @click="saveUser"
          :disabled="saving"
          class="md-primary md-raised md-dense"
        >
          {{ $tc("words.save") }}
        </md-button>
        <md-button
          type="button"
          @click="$emit('cancel')"
          class="md-accent md-raised md-dense"
        >
          {{ $tc("words.close") }}
        </md-button>
      </md-card-actions>
    </md-card>
  </form>
</template>

<script>
import { fieldErrors } from "@/mixins/fieldErrors.js"
import { TicketUserService } from "@/services/TicketUserService.js"
import { EventBus } from "@/shared/eventbus.js"
import PhoneInput from "@/shared/PhoneInput.vue"

// Request fields this form shows an error for; see `showRequestError`.
const FORM_FIELDS = ["username", "phone"]

export default {
  name: "AddExternalTicketingUser",
  mixins: [fieldErrors],
  components: { PhoneInput },
  data() {
    return {
      ticketUserService: new TicketUserService(),
      saving: false,
    }
  },
  methods: {
    async saveUser() {
      this.serverErrors = {}
      const valid = await this.$validator.validateAll()
      if (!valid) return

      this.saving = true
      try {
        await this.ticketUserService.createExternalUser(
          this.ticketUserService.newUser.name,
          this.ticketUserService.newUser.phone,
        )
        this.$emit("created")
        this.alertNotify(
          "success",
          "External ticketing user created successfully",
        )
        EventBus.$emit("ticket.add.user", false)
        this.ticketUserService.resetNewUser()
        this.$validator.reset()
        this.$emit("cancel")
      } catch (error) {
        this.showRequestError(error, FORM_FIELDS)
      } finally {
        this.saving = false
      }
    },
  },
}
</script>

<style scoped lang="scss"></style>
