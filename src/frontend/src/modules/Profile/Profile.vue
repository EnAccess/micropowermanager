<template>
  <div class="row">
    <widget :title="$tc('words.profile')">
      <form class="md-layout" :data-vv-scope="formScope">
        <md-card class="md-layout-item md-size-100">
          <md-card-content>
            <div class="md-layout md-gutter">
              <div class="md-layout-item md-size-50 md-small-size-100">
                <md-field
                  :class="{
                    'md-invalid': errors.has('address.' + $tc('words.name')),
                  }"
                >
                  <label>{{ $tc("words.name") }}</label>
                  <md-input
                    v-model="userService.user.name"
                    v-validate="'required|min:2|max:20'"
                    :name="$tc('words.name')"
                    id="name"
                  />
                  <md-icon>create</md-icon>
                  <span class="md-error">
                    {{ errors.first("address." + $tc("words.name")) }}
                  </span>
                </md-field>
              </div>

              <div class="md-layout-item md-size-50 md-small-size-100">
                <md-field>
                  <label>{{ $tc("words.email") }}</label>
                  <md-input
                    readonly
                    v-model="userService.user.email"
                    name="email"
                    id="email"
                  />
                  <md-icon>sms</md-icon>
                </md-field>
              </div>
              <div class="md-layout-item md-size-50 md-small-size-100">
                <phone-input
                  v-model="userService.user.phone"
                  data-vv-name="phone"
                  v-validate="'required'"
                  :error="fieldError('phone')"
                  @input="clearServerError('phone')"
                />
              </div>
              <div class="md-layout-item md-size-50 md-small-size-100">
                <md-field>
                  <label>{{ $tc("words.street") }}</label>
                  <md-input v-model="userService.user.street" />
                  <md-icon>contacts</md-icon>
                </md-field>
              </div>

              <div class="md-layout-item md-size-50 md-small-size-100">
                <city-autocomplete
                  v-model="selectedCity"
                  :name="$tc('words.city')"
                  v-validate="'required'"
                  :error="fieldError($tc('words.city'), 'city_id')"
                />
              </div>
              <div class="md-layout-item md-size-100">
                <md-button
                  class="md-primary save-button"
                  @click="updateDetails()"
                >
                  {{ $tc("words.save") }}
                </md-button>
                <md-button
                  class="md-primary change-button"
                  @click="modalVisibility = true"
                >
                  {{ $tc("phrases.changePassword") }}
                </md-button>
              </div>
            </div>
          </md-card-content>
        </md-card>
        <md-progress-bar md-mode="indeterminate" v-if="sending" />
      </form>
    </widget>

    <md-dialog :md-active.sync="modalVisibility">
      <md-dialog-title>
        {{ $tc("phrases.changePassword") }}
      </md-dialog-title>
      <md-dialog-content>
        <div class="password-edit-container">
          <form class="md-layout">
            <md-field
              :class="{
                'md-invalid': errors.has('changePassword'),
              }"
            >
              <label for="changePassword">
                {{ $tc("words.password") }}
              </label>
              <md-input
                type="password"
                name="changePassword"
                id="changePassword"
                v-validate="'required|min:3|max:128'"
                v-model="passwordService.user.password"
                ref="changePasswordRef"
              />
              <span class="md-error">
                {{ errors.first("changePassword") }}
              </span>
            </md-field>

            <md-field
              :class="{
                'md-invalid': errors.has('confirmChangePassword'),
              }"
            >
              <label for="confirmChangePassword">
                {{ $tc("phrases.confirmPassword") }}
              </label>
              <md-input
                type="password"
                name="confirmChangePassword"
                id="confirmChangePassword"
                v-model="passwordService.user.confirmPassword"
                v-validate="
                  'required|confirmed:changePasswordRef|min:3|max:128'
                "
              />
              <span class="md-error">
                {{ errors.first("confirmChangePassword") }}
              </span>
            </md-field>

            <md-progress-bar md-mode="indeterminate" v-if="sending" />
          </form>
        </div>
      </md-dialog-content>

      <md-dialog-actions>
        <md-button class="md-raised md-primary" @click="changePassword">
          {{ $tc("words.save") }}
        </md-button>
        <md-button @click="modalVisibility = false">
          {{ $tc("words.close") }}
        </md-button>
      </md-dialog-actions>
    </md-dialog>
  </div>
</template>

<script>
import { fieldErrors } from "@/mixins/fieldErrors.js"
import { UserPasswordService } from "@/services/UserPasswordService.js"
import { UserService } from "@/services/UserService.js"
import CityAutocomplete from "@/shared/CityAutocomplete.vue"
import PhoneInput from "@/shared/PhoneInput.vue"
import Widget from "@/shared/Widget.vue"

// Request fields this form shows an error for; see `showRequestError`.
const FORM_FIELDS = ["phone", "city_id"]

export default {
  name: "Profile",
  mixins: [fieldErrors],
  components: { CityAutocomplete, PhoneInput, Widget },
  data() {
    return {
      formScope: "address",
      sending: false,
      modalVisibility: false,
      selectedCity: null,
      userService: new UserService(),
      passwordService: new UserPasswordService(),
    }
  },
  async mounted() {
    await this.getUser()
  },
  methods: {
    async getUser() {
      try {
        await this.userService.get(
          this.$store.getters["auth/authenticationService"].authenticateUser.id,
        )
        if (
          !this.userService.user.phone ||
          typeof this.userService.user.phone !== "string"
        ) {
          this.userService.user.phone = ""
        }
        this.selectedCity = this.userService.user.cityId ?? null
        // Filling the fields counts as input to vee-validate; errors should
        // only appear once the user edits or saves.
        await this.$nextTick()
        this.$validator.reset(this.formScope)
      } catch (error) {
        this.alertNotify("error", error.message)
      }
    },
    async updateDetails() {
      this.serverErrors = {}
      const validation = await this.$validator.validateAll(this.formScope)
      if (!validation) return

      this.sending = true
      if (this.selectedCity !== undefined) {
        this.userService.user.cityId = this.selectedCity
      }
      try {
        await this.userService.update()
        this.alertNotify("success", this.$tc("words.profile", 2))
        // Refresh user data after successful update
        await this.getUser()
      } catch (error) {
        this.showRequestError(error, FORM_FIELDS)
      } finally {
        this.sending = false
      }
    },
    async changePassword() {
      this.sending = true
      let validation = await this.$validator.validateAll()
      if (!validation) {
        this.sending = false
        return
      }
      try {
        await this.passwordService.update(this.userService.user.id)
        this.alertNotify("success", this.$tc("words.profile", 2))
        this.closeModal()
      } catch (error) {
        this.alertNotify("error", error)
        this.closeModal()
      }
      this.sending = false
    },
    closeModal() {
      this.modalVisibility = false
      // Clear validation errors when closing modal
      this.$validator.reset()
    },
  },
}
</script>

<style scoped lang="scss">
.save-button {
  background-color: #325932 !important;
  color: #fefefe !important;
  float: right;
}
.change-button {
  background-color: #4f4e94 !important;
  color: #fefefe !important;
  float: right;
}
.password-edit-container {
  padding: 1rem;
}
</style>
