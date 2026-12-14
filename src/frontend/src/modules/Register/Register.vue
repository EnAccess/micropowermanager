<template>
  <div class="register">
    <div class="register-container">
      <div class="header">
        <h1 class="title">MicroPowerManager</h1>
        <div class="title-divider">&nbsp;</div>
      </div>
      <div class="content">
        <md-steppers
          class="register-stepper"
          :md-active-step.sync="activeStep"
          md-linear
        >
          <md-step
            class="stepper-step"
            id="Company-Form"
            :md-label="$tc('phrases.organisation')"
            :md-done.sync="firstStep"
          >
            <div class="exclamation">
              <div>
                <div class="md-layout-item md-size-100 exclamation-div">
                  <h2 class="stepper-title">
                    {{ $tc("phrases.registerOrganisationTitle") }}
                  </h2>
                </div>
                <div class="md-layout-item md-size-100">
                  <form
                    class="md-layout md-gutter"
                    :data-vv-scope="companyFormScope"
                  >
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': !!fieldError('organization', 'name'),
                        }"
                      >
                        <label for="organization">
                          {{ $tc("phrases.organisationName") }}
                        </label>
                        <md-input
                          type="text"
                          name="organization"
                          id="organization"
                          autocomplete="organization"
                          :data-vv-as="$tc('phrases.organisationName')"
                          v-model="companyForm.name"
                          v-validate="'required|min:3|max:50'"
                        />
                        <span class="md-error">
                          {{ fieldError("organization", "name") }}
                        </span>
                      </md-field>
                    </div>
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <phone-input
                        id="company-phone"
                        name="telephone"
                        autocomplete="work tel"
                        :placeholder="$tc('phrases.contactPhone')"
                        v-model="companyForm.phone"
                        data-vv-name="phone"
                        :data-vv-as="$tc('phrases.contactPhone')"
                        v-validate="'required'"
                        :error="fieldError('phone')"
                        @input="onPhoneInput"
                      />
                    </div>
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': !!fieldError('address'),
                        }"
                      >
                        <label for="address">
                          {{ $tc("phrases.organisationAddress") }}
                        </label>
                        <md-input
                          type="text"
                          name="address"
                          id="address"
                          autocomplete="street-address"
                          :data-vv-as="$tc('phrases.organisationAddress')"
                          v-validate="'required'"
                          v-model="companyForm.address"
                        />
                        <span class="md-error">
                          {{ fieldError("address") }}
                        </span>
                      </md-field>
                    </div>
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': !!fieldError('contact_email', 'email'),
                        }"
                      >
                        <label for="contact_email">
                          {{ $tc("phrases.contactEmail") }}
                        </label>
                        <md-input
                          type="email"
                          name="contact_email"
                          id="contact_email"
                          autocomplete="work email"
                          :data-vv-as="$tc('phrases.contactEmail')"
                          v-validate="'required|email'"
                          v-model="companyForm.email"
                        />
                        <md-icon class="contact-email-info">
                          info
                          <md-tooltip md-direction="top">
                            {{ $tc("phrases.registerContactEmailInfo") }}
                          </md-tooltip>
                        </md-icon>
                        <span class="md-error">
                          {{ fieldError("contact_email", "email") }}
                        </span>
                      </md-field>
                    </div>
                  </form>
                </div>
                <div class="md-layout-item md-size-100 exclamation-div">
                  <md-button
                    class="md-raised md-primary"
                    v-if="!loadingNextStep"
                    @click="nextStep('Company-Form', 'Create-Form')"
                  >
                    {{ $tc("words.continue") }}
                  </md-button>
                  <md-progress-bar md-mode="indeterminate" v-else />
                </div>
              </div>
            </div>
          </md-step>
          <md-step
            class="stepper-step"
            id="Create-Form"
            :md-label="$tc('phrases.registerUserAccount')"
            :md-done.sync="secondStep"
          >
            <div class="exclamation">
              <div>
                <div class="md-layout-item md-size-100 exclamation-div">
                  <h2 class="stepper-title">
                    {{ $tc("phrases.registerUserAccountTitle") }}
                    <small class="roles-link">
                      <a
                        href="https://micropowermanager.io/usage-guide/user-management-access-control.html#role-based-permissions-rbac"
                        target="_blank"
                        rel="noopener noreferrer"
                      >
                        {{ $tc("phrases.registerLearnMoreAboutRoles") }}
                      </a>
                    </small>
                  </h2>
                </div>
                <div class="md-layout-item md-size-100">
                  <form data-vv-scope="Create-Form" class="md-layout md-gutter">
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': errors.has(
                            'Create-Form.' + $tc('words.name'),
                          ),
                        }"
                      >
                        <label>
                          {{ $tc("words.name") }}
                        </label>
                        <md-input
                          v-model="companyForm.user.name"
                          v-validate="'required|min:2|max:20'"
                          :name="$tc('words.name')"
                          id="name"
                          autocomplete="name"
                        />
                        <md-icon>create</md-icon>
                        <span class="md-error">
                          {{ errors.first("Create-Form." + $tc("words.name")) }}
                        </span>
                      </md-field>
                    </div>
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': errors.has(
                            'Create-Form.' + $tc('words.email'),
                          ),
                        }"
                      >
                        <label>
                          {{ $tc("words.email") }}
                        </label>
                        <md-input
                          type="email"
                          :name="$tc('words.email')"
                          id="email"
                          autocomplete="email"
                          v-model="companyForm.user.email"
                          v-validate="{
                            required: true,
                            email: true,
                            is_not: companyForm.email,
                          }"
                        />
                        <md-icon>email</md-icon>
                        <span class="md-error">
                          {{ userEmailError }}
                        </span>
                      </md-field>
                    </div>
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': errors.has(
                            'Create-Form.' + $tc('words.password'),
                          ),
                        }"
                      >
                        <label for="password">
                          {{ $tc("words.password") }}
                        </label>
                        <md-input
                          type="password"
                          :name="$tc('words.password')"
                          id="password"
                          autocomplete="new-password"
                          v-validate="'required|min:3|max:128'"
                          v-model="companyForm.user.password"
                          ref="passwordRef"
                        />

                        <span class="md-error">
                          {{
                            errors.first("Create-Form." + $tc("words.password"))
                          }}
                        </span>
                      </md-field>
                    </div>
                    <div class="md-layout-item md-size-50 md-small-size-100">
                      <md-field
                        :class="{
                          'md-invalid': errors.has(
                            'Create-Form.' + $tc('phrases.confirmPassword'),
                          ),
                        }"
                      >
                        <label for="confirmPassword">
                          {{ $tc("phrases.confirmPassword") }}
                        </label>
                        <md-input
                          type="password"
                          :name="$tc('phrases.confirmPassword')"
                          id="confirmPassword"
                          autocomplete="new-password"
                          v-model="companyForm.user.confirmPassword"
                          v-validate="
                            'required|confirmed:passwordRef|min:3|max:128'
                          "
                        />
                        <span class="md-error">
                          {{
                            errors.first(
                              "Create-Form." + $tc("phrases.confirmPassword"),
                            )
                          }}
                        </span>
                      </md-field>
                    </div>
                  </form>
                </div>
                <div class="md-layout-item md-size-100 exclamation-div">
                  <md-button
                    class="md-raised md-primary"
                    v-if="!loadingNextStep"
                    @click="nextStep('Create-Form', 'Complete')"
                  >
                    {{ $tc("words.continue") }}
                  </md-button>
                  <md-progress-bar md-mode="indeterminate" v-else />
                </div>
              </div>
            </div>
          </md-step>
          <md-step
            class="stepper-step"
            id="Complete"
            md-label="Complete"
            :md-done.sync="thirdStep"
          >
            <div class="exclamation">
              <div>
                <div
                  class="md-layout-item md-size-100"
                  id="logger-done-success"
                  v-if="succeed"
                >
                  <span class="success-span">
                    {{ $tc("words.successful") }}
                    <md-icon style="color: green">check</md-icon>
                  </span>

                  <div class="md-layout-item md-size-100 exclamation-div">
                    <span>
                      {{ $tc("phrases.registerSucceeded") }}
                    </span>
                  </div>
                </div>
                <div
                  class="md-layout-item md-size-100"
                  id="logger-done-fail"
                  v-if="!succeed"
                >
                  <span class="failure-span">
                    {{ errorMessage }}
                    <md-icon style="color: red">priority_high</md-icon>
                  </span>

                  <div class="md-layout-item md-size-100 exclamation-div">
                    <span>
                      {{ $tc("phrases.registerFailed") }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </md-step>
        </md-steppers>
      </div>
    </div>
  </div>
</template>

<script>
import { fieldErrors } from "@/mixins/fieldErrors.js"
import { CompanyService } from "@/services/CompanyService.js"
import PhoneInput from "@/shared/PhoneInput.vue"

const COMPANY_FORM_SCOPE = "Company-Form"
// Request fields entered on the organisation step; see `showRequestError`.
const COMPANY_FORM_FIELDS = ["name", "address", "phone", "email"]

export default {
  name: "Register",
  mixins: [fieldErrors],
  components: { PhoneInput },
  data() {
    return {
      companyService: new CompanyService(),
      loadingNextStep: false,
      activeStep: COMPANY_FORM_SCOPE,
      companyFormScope: COMPANY_FORM_SCOPE,
      formScope: COMPANY_FORM_SCOPE,
      companyPhoneE164: null,
      firstStep: false,
      secondStep: false,
      thirdStep: false,
      companyForm: {
        name: "",
        address: "",
        phone: "",
        email: "",
        user: {
          name: "",
          email: "",
          password: "",
          confirmPassword: "",
        },
      },
      successMessage: "",
      succeed: true,
      errorMessage: this.$tc("phrases.somethingWentWrong"),
    }
  },
  computed: {
    userEmailError() {
      const field = "Create-Form." + this.$tc("words.email")
      if (this.errors.firstByRule(field, "is_not")) {
        return this.$tc("phrases.registerUserEmailSameAsContact")
      }
      return this.errors.first(field)
    },
  },
  methods: {
    async nextStep(id, index) {
      this.loadingNextStep = true
      const validation = await this.$validator.validateAll(id)
      if (!validation) {
        this.loadingNextStep = false
        return
      }
      if (index === "Complete") {
        await this.register()
      } else {
        this.activeStep = index
      }
      this.loadingNextStep = false
    },

    onPhoneInput(_, phone) {
      this.companyPhoneE164 = phone?.number ?? null
      this.clearServerError("phone")
    },
    async register() {
      this.serverErrors = {}
      try {
        await this.companyService.register({
          ...this.companyForm,
          phone: this.companyPhoneE164 ?? this.companyForm.phone,
        })
        this.activeStep = "Complete"

        const email = this.companyForm.user.email
        const password = this.companyForm.user.password

        await this.$store.dispatch("auth/authenticate", {
          email,
          password,
        })

        await this.$store.dispatch("settings/fetchPlugins")

        await this.$store.dispatch("registrationTail/getRegistrationTail")
        setTimeout(() => {
          this.$router.push("/")
        }, 2000)
      } catch (e) {
        // The organisation details were entered on the first step, so send the
        // user back there to see what the backend rejected.
        if (COMPANY_FORM_FIELDS.some((field) => e.errors[field])) {
          this.showRequestError(e, COMPANY_FORM_FIELDS)
          this.activeStep = COMPANY_FORM_SCOPE
          return
        }

        this.succeed = false
        this.activeStep = "Complete"
        if (e?.message === "Owner account email already exists") {
          this.errorMessage = this.$tc("errors.alreadyUserAdminEmail")
        } else if (e?.message === "Company already exists") {
          this.errorMessage = this.$tc("errors.alreadyUsedCompanyEmail")
        } else {
          this.errorMessage = this.$tc("phrases.somethingWentWrong")
        }

        this.alertNotify("error", e.message)
      }
    },
  },
}
</script>
<style scoped lang="scss">
.register {
  background: linear-gradient(
    to right,
    $brand-background-dark,
    $brand-background
  );
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;

  width: 100vw;
  min-height: 100vh;
}

.register-container {
  max-width: 1000px;
  width: 100%;
  padding: 0 1rem;
}

.title {
  text-align: center;
  font-size: x-large;
  padding: 1rem 1rem 0 1rem;
  margin-bottom: 0;
  font-weight: bold;
}

.subtitle {
  text-align: center;
  color: #8c8c8c;
  margin-top: 5px;
  margin-bottom: 0;
}

.title-divider {
  border-bottom: solid 2px #f9b839;
  line-height: 2px;
  margin: 0.5rem 0 2rem 0;
}

.content {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 100%;
  text-align: center;
}

.register-stepper {
  width: 100%;
}

.success-span {
  font-size: large;
  font-weight: 700;
  color: green;
}

.failure-span {
  font-size: large;
  font-weight: 700;
  color: darkred;
}

.exclamation {
  margin: auto;
  align-items: center;
  display: inline-grid;
  text-align: center;
}

.exclamation-div {
  margin-top: 2% !important;
}

.phone-input {
  margin-top: 1rem;
}

.contact-email-info {
  cursor: help;
}

.roles-link {
  display: block;
  margin-top: 0.5rem;
  font-size: small;
  font-weight: normal;
}

.header {
  width: 100%;
}

.stepper-title {
  text-align: center !important;
  font-size: large !important;
  padding: 1rem 1rem 0 1rem;
  margin-bottom: 3rem !important;
  font-weight: bolder !important;
}

.md-steppers-navigation {
  box-shadow: none;
  display: flex;
  border-bottom: 1px solid #bbb;
}

@media (max-width: 768px) {
  .stepper-title {
    font-size: medium !important;
    margin-bottom: 1.5rem !important;
  }
}
</style>
