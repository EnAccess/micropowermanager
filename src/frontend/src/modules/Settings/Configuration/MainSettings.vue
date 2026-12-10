<template>
  <div>
    <div class="md-layout md-gutter">
      <div class="md-layout-item md-size-50 md-small-size-100">
        <md-field :class="{ 'md-invalid': errors.has($tc('words.title')) }">
          <label>{{ $tc("words.title") }}</label>
          <md-input
            :name="$tc('words.title')"
            v-model="mainSettingsService.mainSettings.siteTitle"
            :id="$tc('words.title')"
            v-validate="'required|min:5'"
          ></md-input>
          <span class="md-error">
            {{ errors.first($tc("words.title")) }}
          </span>
        </md-field>
      </div>
      <div class="md-layout-item md-size-50 md-small-size-100">
        <md-field :class="{ 'md-invalid': errors.has('Company Name') }">
          <label>Company Name</label>
          <md-input
            name="Company Name"
            id="Company Name"
            v-model="mainSettingsService.mainSettings.companyName"
            v-validate="'required|min:5'"
          ></md-input>
          <span class="md-error">
            {{ errors.first("Company Name") }}
          </span>
        </md-field>
      </div>
    </div>
    <div class="md-layout md-gutter">
      <div class="md-layout-item md-size-30 md-small-size-100">
        <md-field>
          <label for="currency">{{ $tc("words.currency") }}</label>
          <md-select name="currency" id="currency" v-model="currency">
            <md-option disabled>Select Currency</md-option>
            <md-option
              v-for="(cur, index) in currencyListService.currencyList"
              :key="index"
              :value="cur.name"
            >
              {{ cur.name }} - {{ cur.symbol }}
            </md-option>
          </md-select>
        </md-field>
      </div>
      <div class="md-layout-item md-size-40 md-small-size-100">
        <country-select
          v-model="mainSettingsService.mainSettings.country"
          value-key="country_name"
          @select="onCountrySelected"
        />
      </div>
      <div class="md-layout-item md-size-30 md-small-size-100">
        <md-field>
          <label for="language">Language</label>
          <md-select
            name="language"
            id="language"
            v-model="mainSettingsService.mainSettings.language"
            md-dense
          >
            <md-option disabled>Select Language</md-option>
            <md-option
              v-for="(language, index) in languagesList"
              :key="index"
              :value="language"
            >
              {{ language }}
            </md-option>
          </md-select>
        </md-field>
      </div>
    </div>
    <div class="md-layout md-gutter">
      <div class="md-layout-item md-size-50 md-small-size-100">
        <md-field :class="{ 'md-invalid': errors.has('vat_energy') }">
          <label for="vat_energy">VAT Energy</label>
          <md-input
            name="vat_energy"
            id="vat_energy"
            v-model="mainSettingsService.mainSettings.vatEnergy"
            type="number"
            maxlength="9"
            v-validate="'required|decimal:2|max:4'"
          ></md-input>
        </md-field>
        <span class="md-error">{{ errors.first("vat_energy") }}</span>
      </div>
      <div class="md-layout-item md-size-50 md-small-size-100">
        <md-field :class="{ 'md-invalid': errors.has('vat_appliance') }">
          <label for="vat_appliance">VAT Appliance</label>
          <md-input
            name="vat_appliance"
            id="vat_appliance"
            v-model="mainSettingsService.mainSettings.vatAppliance"
            type="number"
            maxlength="9"
            v-validate="'required|decimal:2|max:4'"
          ></md-input>
        </md-field>
        <span class="md-error">
          {{ errors.first("vat_appliance") }}
        </span>
      </div>
      <div class="md-layout-item md-size-50 md-small-size-100">
        <md-field :class="{ 'md-invalid': errors.has('usage_type') }">
          <label for="usage_type">Usage Type</label>
          <md-select
            name="usage_type"
            id="usage_type"
            v-model="mainSettingsService.mainSettings.usageType"
          >
            <md-option disabled>Select Usage Types</md-option>
            <md-option
              v-for="ut in usageTypeListService.list"
              :key="ut.id"
              :value="ut.value"
            >
              {{ ut.name }}
            </md-option>
          </md-select>
        </md-field>
        <span class="md-error">{{ errors.first("usage_type") }}</span>
      </div>
      <div
        class="md-layout-item md-size-50 md-small-size-100 setting-with-help"
      >
        <md-field>
          <label for="down_payment_max_token_days">
            {{ $tc("phrases.downPaymentMaxTokenDays") }}
          </label>
          <md-input
            name="down_payment_max_token_days"
            id="down_payment_max_token_days"
            v-model="mainSettingsService.mainSettings.downPaymentMaxTokenDays"
            type="number"
            min="1"
          ></md-input>
        </md-field>
        <md-icon class="setting-help">
          help_outline
          <md-tooltip md-direction="top">
            {{ $tc("phrases.downPaymentMaxTokenDaysHelp") }}
          </md-tooltip>
        </md-icon>
      </div>
      <div
        class="md-layout-item md-size-50 md-small-size-100 setting-with-help"
      >
        <div class="setting-field">
          <md-field>
            <label for="messaging_provider_primary">
              {{ $tc("phrases.defaultMessagingProvider") }}
            </label>
            <md-select
              name="messaging_provider_primary"
              id="messaging_provider_primary"
              v-model="
                mainSettingsService.mainSettings.messagingPluginSlugPrimary
              "
            >
              <md-option disabled :value="null">
                {{ $tc("phrases.selectMessagingProvider") }}
              </md-option>
              <md-option
                v-for="provider in messagingProviderService.providers"
                :key="provider.slug"
                :value="provider.slug"
                :disabled="!provider.isActive"
                class="provider-option"
              >
                {{ providerLabel(provider) }}
                <messaging-provider-icon
                  class="provider--flush"
                  :provider="{
                    display_name: provider.displayName,
                    channel: provider.channel,
                  }"
                />
              </md-option>
            </md-select>
          </md-field>
          <p class="setting-warning" v-if="primaryProviderWarning">
            <md-icon>error_outline</md-icon>
            <span>{{ primaryProviderWarning }}</span>
          </p>
        </div>
        <md-icon class="setting-help">
          help_outline
          <md-tooltip md-direction="top">
            {{ $tc("phrases.defaultMessagingProviderHelp") }}
          </md-tooltip>
        </md-icon>
      </div>
      <div
        class="md-layout-item md-size-50 md-small-size-100 setting-with-help"
      >
        <div class="setting-field">
          <md-field>
            <label for="messaging_provider_secondary">
              {{ $tc("phrases.fallbackMessagingProvider") }}
            </label>
            <md-select
              name="messaging_provider_secondary"
              id="messaging_provider_secondary"
              v-model="secondaryProviderSlug"
              :disabled="!primaryProvider"
            >
              <md-option value="">{{ $tc("words.none") }}</md-option>
              <md-option
                v-for="provider in fallbackProviders"
                :key="provider.slug"
                :value="provider.slug"
                :disabled="!provider.isActive"
                class="provider-option"
              >
                {{ providerLabel(provider) }}
                <messaging-provider-icon
                  class="provider--flush"
                  :provider="{
                    display_name: provider.displayName,
                    channel: provider.channel,
                  }"
                />
              </md-option>
            </md-select>
          </md-field>
          <p class="setting-warning" v-if="secondaryProviderWarning">
            <md-icon>error_outline</md-icon>
            <span>{{ secondaryProviderWarning }}</span>
          </p>
        </div>
        <md-icon class="setting-help">
          help_outline
          <md-tooltip md-direction="top">
            {{ $tc("phrases.fallbackMessagingProviderHelp") }}
          </md-tooltip>
        </md-icon>
      </div>
      <div class="md-layout md-alignment-bottom-right">
        <md-button
          class="md-primary md-dense md-raised"
          @click="updateMainSettings"
        >
          Save
        </md-button>
      </div>
    </div>
    <md-progress-bar v-if="progress" md-mode="indeterminate"></md-progress-bar>
  </div>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import { CurrencyListService } from "@/services/CurrencyListService.js"
import { MainSettingsService } from "@/services/MainSettingsService.js"
import { MessagingProviderService } from "@/services/MessagingProviderService.js"
import { UsageTypeListService } from "@/services/UsageTypeListService.js"
import CountrySelect from "@/shared/CountrySelect.vue"
import { EventBus } from "@/shared/eventbus.js"
import MessagingProviderIcon from "@/shared/MessagingProviderIcon.vue"

export default {
  name: "MainSettings",
  components: { CountrySelect, MessagingProviderIcon },
  mixins: [notify],
  props: {
    mainSettings: {
      default: null,
    },
  },
  computed: {
    currency: {
      get() {
        return this.mainSettingsService.mainSettings.currency
      },
      set(currency) {
        if (currency === this.mainSettingsService.mainSettings.currency) return

        this.currencyChosenByUser = true
        this.mainSettingsService.mainSettings.currency = currency
      },
    },
    primaryProvider() {
      return this.findProvider(
        this.mainSettingsService.mainSettings.messagingPluginSlugPrimary,
      )
    },
    // md-select throws when an option's value is null, so "None" is "" in the select and null in the settings.
    secondaryProviderSlug: {
      get() {
        return (
          this.mainSettingsService.mainSettings.messagingPluginSlugSecondary ??
          ""
        )
      },
      set(slug) {
        this.mainSettingsService.mainSettings.messagingPluginSlugSecondary =
          slug || null
      },
    },
    secondaryProvider() {
      return this.findProvider(
        this.mainSettingsService.mainSettings.messagingPluginSlugSecondary,
      )
    },
    fallbackProviders() {
      return this.messagingProviderService.providers.filter(
        (provider) => provider.slug !== this.primaryProvider?.slug,
      )
    },
    primaryProviderWarning() {
      if (!this.primaryProvider || this.primaryProvider.isActive) return null

      const consequence = this.secondaryProvider?.isActive
        ? "phrases.messagesGoThroughFallbackProvider"
        : "phrases.messagesCannotBeSent"
      return `${this.inactiveProviderNotice(this.primaryProvider)} ${this.$tc(consequence)}`
    },
    secondaryProviderWarning() {
      if (!this.secondaryProvider || this.secondaryProvider.isActive) {
        return null
      }

      return this.inactiveProviderNotice(this.secondaryProvider)
    },
  },
  watch: {
    "mainSettingsService.mainSettings.messagingPluginSlugPrimary"(slug) {
      if (
        slug ===
        this.mainSettingsService.mainSettings.messagingPluginSlugSecondary
      ) {
        this.mainSettingsService.mainSettings.messagingPluginSlugSecondary =
          null
      }
    },
    "$store.state.settings.plugins"() {
      this.getMessagingProviders()
    },
  },
  data() {
    return {
      mainSettingsService: new MainSettingsService(),
      currencyListService: new CurrencyListService(),
      usageTypeListService: new UsageTypeListService(),
      messagingProviderService: new MessagingProviderService(),
      languagesList: ["ar", "bu", "en", "fr", "pt"],
      currencyChosenByUser: false,
      progress: false,
    }
  },
  mounted() {
    if (!this.mainSettings) {
      this.mainSettingsService.mainSettings =
        this.$store.getters["settings/getMainSettings"]
    } else {
      this.fetchMainSettings()
    }

    this.getCurrencyList()
    this.getUsageTypeList()
    this.getMessagingProviders()
  },
  methods: {
    fetchMainSettings() {
      this.mainSettingsService.mainSettings = this.mainSettings
    },
    async getCurrencyList() {
      try {
        await this.currencyListService.list()
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    onCountrySelected(country) {
      if (!country || this.currencyChosenByUser) return

      const currencyCode = this.currencyListService.listedCurrencyCode(
        country.currency_code,
      )
      if (currencyCode) {
        this.mainSettingsService.mainSettings.currency = currencyCode
      }
    },
    async getUsageTypeList() {
      try {
        await this.usageTypeListService.getUsageTypes()
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    async getMessagingProviders() {
      try {
        await this.messagingProviderService.list()
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    findProvider(slug) {
      return (
        this.messagingProviderService.providers.find(
          (provider) => provider.slug === slug,
        ) ?? null
      )
    },
    providerLabel(provider) {
      if (provider.isActive) return provider.displayName

      return `${provider.displayName} (${this.$tc("words.inactive")})`
    },
    inactiveProviderNotice(provider) {
      return this.$t("phrases.messagingProviderInactive", {
        name: provider.displayName,
      })
    },
    async updateMainSettings() {
      let validator = await this.$validator.validateAll()
      if (!validator) {
        return
      }
      try {
        this.progress = true
        const currentStoreSettings =
          this.$store.getters["settings/getMainSettings"]
        this.mainSettingsService.mainSettings.transactionSmsEnabled =
          currentStoreSettings.transactionSmsEnabled
        await this.mainSettingsService.update()
        this.$store
          .dispatch(
            "settings/setMainSettings",
            this.mainSettingsService.mainSettings,
          )
          .then(() => {
            this.updateStoreStates(this.mainSettingsService.mainSettings)
          })
          .catch((err) => {
            console.log(err)
          })
        this.alertNotify("success", "Updated Successfully")
        EventBus.$emit("Settings")
      } catch (e) {
        this.alertNotify("error", e.message)
      }
      this.progress = false
    },
    updateStoreStates(mainSettings) {
      document.title = mainSettings.siteTitle
      this.$i18n.locale = mainSettings.language
    },
  },
}
</script>

<style scoped lang="scss">
.setting-with-help {
  display: flex;
  align-items: flex-start;
}

.setting-with-help > .md-field,
.setting-field {
  flex: 1;
  min-width: 0;
}

.setting-warning {
  display: flex;
  align-items: flex-start;
  gap: 6px;
  margin: -14px 0 12px;
  font-size: 12px;
  line-height: 1.4;
  color: #b26a00;

  .md-icon.md-icon-font {
    width: 16px;
    min-width: 16px;
    height: 16px;
    margin: 1px 0 0;
    font-size: 16px;
    color: inherit;
  }
}

.provider-option ::v-deep .md-list-item-text {
  flex-direction: row;
  align-items: center;
  gap: 10px;

  .provider {
    order: -1;
    font-size: 18px;
    color: inherit;
    opacity: 0.7;
  }
}

.setting-help.md-icon {
  margin-top: 20px;
  margin-left: 4px;
  cursor: help;
  color: #999;
  font-size: 18px;
}
</style>
