<template>
  <public-layout>
    <form
      class="md-layout"
      @submit.prevent="resetPassword"
      data-vv-scope="form-confirm"
    >
      <widget
        class="md-layout-item"
        :title="$tc('phrases.resetPassword')"
        :title-icon="null"
        color="primary"
      >
        <md-card>
          <md-card-header>
            <div class="md-subhead">{{ $tc("phrases.resetPassword", 2) }}</div>
            <div v-if="userEmail" class="md-subhead">
              {{ $t("phrases.resetPasswordFor", { email: userEmail }) }}
            </div>
          </md-card-header>
          <md-card-content>
            <md-field
              :class="{ 'md-invalid': errors.has('form-confirm.password') }"
            >
              <label>{{ $tc("words.newPassword") }}</label>
              <md-input
                type="password"
                name="password"
                id="password"
                v-model="password"
                v-validate="'required|min:6'"
                ref="password"
              />
              <span class="md-error">
                {{ errors.first("form-confirm.password") }}
              </span>
            </md-field>

            <md-field
              :class="{
                'md-invalid': errors.has('form-confirm.password_confirmation'),
              }"
            >
              <label>{{ $tc("words.confirmNewPassword") }}</label>
              <md-input
                type="password"
                name="password_confirmation"
                id="password_confirmation"
                v-model="passwordConfirmation"
                v-validate="'required|confirmed:password'"
              />
              <span class="md-error">
                {{ errors.first("form-confirm.password_confirmation") }}
              </span>
            </md-field>
          </md-card-content>

          <md-progress-bar md-mode="indeterminate" v-if="sending" />

          <md-card-actions>
            <md-button
              type="submit"
              class="md-primary md-raised"
              :disabled="sending || !isValid"
            >
              <md-icon>check</md-icon>
              {{ $tc("phrases.setNewPassword") }}
            </md-button>
          </md-card-actions>
        </md-card>
      </widget>
    </form>
  </public-layout>
</template>

<script>
import PublicLayout from "@/layouts/PublicLayout.vue"
import { notify } from "@/mixins/notify.js"
import { UserPasswordService } from "@/services/UserPasswordService.js"
import Widget from "@/shared/Widget.vue"

export default {
  name: "UserPasswordResetConfirm",
  components: { PublicLayout, Widget },
  mixins: [notify],
  data: () => ({
    password: null,
    passwordConfirmation: null,
    sending: false,
    userEmail: "",
    token: "",
    userPasswordService: new UserPasswordService(),
  }),
  computed: {
    isValid() {
      return (
        this.password &&
        this.password.length >= 6 &&
        this.passwordConfirmation === this.password &&
        this.token
      )
    },
  },
  async created() {
    this.token = this.$route.query.token
    this.userEmail = ""
    if (!this.token) {
      this.alertNotify("error", this.$tc("messages.invalidResetLink"))
      this.$router.push("/forgot-password")
      return
    }

    try {
      const response = await this.userPasswordService.validateToken(this.token)
      if (response.valid) {
        this.userEmail = response.email
      } else {
        this.alertNotify(
          "error",
          this.$tc("messages.invalidOrExpiredResetLink"),
        )
        this.$router.push("/forgot-password")
      }
    } catch (e) {
      this.alertNotify("error", e.message)
      this.$router.push("/forgot-password")
    }
  },
  methods: {
    async resetPassword() {
      let validation = await this.$validator.validateAll("form-confirm")
      if (!validation) {
        return
      }
      this.sending = true
      try {
        let response = await this.userPasswordService.confirmReset(
          this.token,
          this.password,
          this.passwordConfirmation,
        )
        if (response.status_code === 200) {
          this.alertNotify("success", this.$tc("messages.passwordResetSuccess"))
          setTimeout(() => {
            this.$router.push("/")
          }, 1500)
        } else {
          this.alertNotify("error", response.message)
        }
        this.sending = false
      } catch (error) {
        this.alertNotify("error", error.message)
        this.sending = false
      }
    },
  },
}
</script>
