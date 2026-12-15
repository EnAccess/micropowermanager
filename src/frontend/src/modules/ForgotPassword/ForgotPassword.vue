<template>
  <public-layout>
    <form
      class="md-layout"
      @submit.prevent="sendForgotPassword"
      data-vv-scope="form-forgot"
    >
      <widget
        class="md-layout-item"
        :title="$tc('phrases.forgotPassword')"
        :title-icon="null"
        color="primary"
      >
        <md-card>
          <md-card-header>
            <div class="md-subhead">{{ $tc("phrases.forgotPassword", 2) }}</div>
          </md-card-header>
          <md-card-content>
            <md-field
              :class="{
                'md-invalid': errors.has('form-forgot.email'),
              }"
            >
              <label>{{ $tc("words.email") }}</label>
              <md-input
                type="email"
                name="email"
                id="email"
                autocomplete="email"
                v-model="email"
                v-validate="'required|email'"
              />
              <span class="md-error">
                {{ errors.first("form-forgot.email") }}
              </span>
            </md-field>
          </md-card-content>

          <md-progress-bar md-mode="indeterminate" v-if="sending" />

          <md-card-actions>
            <md-button
              type="submit"
              class="md-primary md-raised"
              :disabled="sending"
            >
              <md-icon>send</md-icon>
              {{ $tc("phrases.sendResetLink") }}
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
  name: "ForgotPassword",
  components: { PublicLayout, Widget },
  mixins: [notify],
  data: () => ({
    email: null,
    sending: false,
    userPasswordService: new UserPasswordService(),
  }),
  methods: {
    async sendForgotPassword() {
      let validation = await this.$validator.validateAll("form-forgot")
      if (!validation) {
        return
      }
      try {
        let response = await this.userPasswordService.forgotPassword(this.email)
        if (response.status_code === 200) {
          this.alertNotify("success", this.$tc("messages.resetLinkSent"))
          setTimeout(() => {
            this.$router.push("/")
          }, 1500)
        } else {
          this.alertNotify("error", response.message.email)
        }
        this.sending = false
      } catch (error) {
        if (error.status_code === 404) {
          this.alertNotify("error", this.$tc("messages.emailNotRecognized"))
        } else {
          this.alertNotify("error", error)
        }
        this.sending = false
      }
    },
  },
}
</script>
