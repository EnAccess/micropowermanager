<template>
  <public-layout>
    <div class="description" v-if="authError">
      {{ $tc("phrases.loginNotify", 2) }}
    </div>
    <form class="md-layout" @submit.prevent="validateUser">
      <widget
        class="md-layout-item"
        :title="$tc('phrases.signIn')"
        :title-icon="null"
        color="primary"
      >
        <md-card>
          <md-card-content>
            <md-field
              :class="{
                'md-invalid': errors.has($tc('words.email')),
              }"
            >
              <label for="email">{{ $tc("words.email") }}</label>
              <md-input
                type="email"
                :name="$tc('words.email')"
                id="email"
                autocomplete="email"
                v-model="form.email"
                :disabled="sending"
                v-validate="'required|email'"
              />
              <span class="md-error">
                {{ errors.first($tc("words.email")) }}
              </span>
            </md-field>

            <md-field
              :class="{
                'md-invalid': errors.has($tc('words.password')),
              }"
            >
              <label for="password">
                {{ $tc("words.password") }}
              </label>
              <md-input
                type="password"
                :name="$tc('words.password')"
                id="password"
                v-model="form.password"
                :disabled="sending"
                v-validate="'required|min:6|max:128'"
              />
              <span class="md-error">
                {{ errors.first($tc("words.password")) }}
              </span>
            </md-field>
          </md-card-content>

          <md-progress-bar md-mode="indeterminate" v-if="sending" />

          <md-card-actions>
            <md-button class="md-default md-raised" to="/forgot-password">
              <md-icon>lock</md-icon>
              {{ $tc("phrases.forgotPassword") }}
            </md-button>
            <md-button
              type="submit"
              class="md-primary md-raised"
              :disabled="sending"
            >
              <md-icon>login</md-icon>
              {{ $tc("phrases.signIn") }}
            </md-button>
          </md-card-actions>
        </md-card>
      </widget>
    </form>
  </public-layout>
</template>

<script>
import { config } from "@/config.js"
import PublicLayout from "@/layouts/PublicLayout.vue"
import { AuthenticationService } from "@/services/AuthenticationService.js"
import Widget from "@/shared/Widget.vue"

export default {
  name: "Login",
  components: { PublicLayout, Widget },
  data: () => ({
    authError: false,
    form: {
      email:
        config.mpmEnv !== "production"
          ? "demo_company_admin@example.com"
          : null,
      password: config.mpmEnv !== "production" ? "123123" : null,
    },

    userSaved: false,
    sending: false,
    service: new AuthenticationService(),
  }),
  mounted() {
    this.$store.dispatch("auth/logOut")
    this.$store.commit("registrationTail/SET_IS_WIZARD_SHOWN", false)
  },
  methods: {
    async authenticate() {
      this.sending = true
      try {
        let email = this.form.email
        let password = this.form.password
        await this.$store.dispatch("auth/authenticate", {
          email,
          password,
        })
        await this.$store.dispatch("registrationTail/getRegistrationTail")

        this.sending = false
        this.$router.push("/")
      } catch (e) {
        this.sending = false
        this.authError = true
      }
    },
    async validateUser() {
      let validator = await this.$validator.validateAll()

      if (validator) {
        await this.authenticate()
      }
    },
  },
}
</script>

<style lang="scss" scoped>
.description {
  text-align: center;
  background-color: #ac2925;
  padding: 15px;
  color: white;
}

.md-progress-bar {
  position: absolute;
  top: 0;
  right: 0;
  left: 0;
}
</style>
