/**
 * First we will load all of this project's JavaScript dependencies which
 * includes Vue and other libraries. It is a great starting point when
 * building robust, powerful web applications using Vue and Laravel.
 */

require("./bootstrap.js")

import App from "./App.vue"
import i18n from "./i18n.js"
import Default from "./layouts/Default.vue"
import router from "./routes.js"
import { MainSettingsService } from "./services/MainSettingsService.js"
import store from "./store/store.js"

import {
  getPermissionsForRoute,
  userHasPermissions,
} from "@/Helpers/PermissionGuard.js"
import AgentTransactionDetail from "@/modules/Agent/AgentTransactionDetail.vue"
import Settings from "@/modules/Settings/Configuration/MainSettings.vue"
import PluginsTailStep from "@/modules/Settings/Configuration/PluginsTailStep.vue"
import AirtelTransactionDetail from "@/modules/Transactions/AirtelTransactionDetail.vue"
import FlutterwaveTransactionDetail from "@/modules/Transactions/FlutterwaveTransactionDetail.vue"
import MesombTransactionDetail from "@/modules/Transactions/MesombTransactionDetail.vue"
import PaystackTransactionDetail from "@/modules/Transactions/PaystackTransactionDetail.vue"
import PesapalTransactionDetail from "@/modules/Transactions/PesapalTransactionDetail.vue"
import SafaricomTransactionDetail from "@/modules/Transactions/SafaricomTransactionDetail.vue"
import SmsTransactionDetail from "@/modules/Transactions/SmsTransactionDetail.vue"
import SwiftaTransactionDetail from "@/modules/Transactions/SwiftaTransactionDetail.vue"
import ThirdPartyTransactionDetail from "@/modules/Transactions/ThirdPartyTransactionDetail.vue"
import VodacomMzTransactionDetail from "@/modules/Transactions/VodacomMzTransactionDetail.vue"
import WaveComTransactionDetail from "@/modules/Transactions/WaveComTransactionDetail.vue"
import WaveMoneyTransactionDetail from "@/modules/Transactions/WaveMoneyTransactionDetail.vue"
import AfricasTalking from "@/plugins/africas-talking/modules/Overview/Credential.vue"
import AirtelPaymentProvider from "@/plugins/airtel-payment-provider/modules/Overview/Credential.vue"
import AirtelSmsGatewayOverview from "@/plugins/airtel-sms-gateway/modules/Overview/Overview.vue"
import Angaza from "@/plugins/angaza-shs/modules/Overview/Credential.vue"
import BuyiMeter from "@/plugins/buyi-meter/modules/Overview/Credential.vue"
import Calin from "@/plugins/calin-meter/modules/Overview/Credential.vue"
import CalinMeterV2 from "@/plugins/calin-meter-v2/modules/Overview/Credential.vue"
import CalinSmart from "@/plugins/calin-smart-meter/modules/Overview/Credential.vue"
import ChintMeter from "@/plugins/chint-meter/modules/Overview/Credential.vue"
import DalyBms from "@/plugins/daly-bms/modules/Overview/Credential.vue"
import EgoSmsGatewayOverview from "@/plugins/ego-sms-gateway/modules/Overview/Overview.vue"
import FlutterwavePaymentProvider from "@/plugins/flutterwave-payment-provider/Component.vue"
import GomeLong from "@/plugins/gome-long-meter/modules/Overview/Credential.vue"
import Kelin from "@/plugins/kelin-meter/modules/Overview/Credential.vue"
import MicroStar from "@/plugins/micro-star-meter/modules/Overview/Credential.vue"
import PaystackPaymentProvider from "@/plugins/paystack-payment-provider/Component.vue"
import PesapalPaymentProvider from "@/plugins/pesapal-payment-provider/Component.vue"
import Prospect from "@/plugins/prospect/modules/Overview/Credential.vue"
import SmsTransactionParserSetup from "@/plugins/sms-transaction-parser/modules/Overview/Setup.vue"
import Spark from "@/plugins/spark-meter/modules/Overview/Credential.vue"
import SparkShs from "@/plugins/spark-shs/modules/Overview/Credential.vue"
import Steamaco from "@/plugins/steama-meter/modules/Overview/Credential.vue"
import Stron from "@/plugins/stron-meter/modules/Overview/Credential.vue"
import SunKing from "@/plugins/sun-king-shs/modules/Overview/Credential.vue"
import TextbeeSmsGateway from "@/plugins/textbee-sms-gateway/modules/Overview/Credential.vue"
import Viber from "@/plugins/viber-messaging/modules/Overview/Credential.vue"
import VodacomMzPaymentProvider from "@/plugins/vodacom-mz-payment-provider/modules/Overview/Credential.vue"
import WaveMoney from "@/plugins/wave-money-payment-provider/modules/Overview/Credential.vue"
import WaveComTransaction from "@/plugins/wavecom-payment-provider/modules/Component.vue"
import { attachAuthStore } from "@/repositories/Client/AxiosClient.js"
import Snackbar from "@/shared/Snackbar.vue"

Vue.component("default", Default)
Vue.component("Snackbar", Snackbar)

Vue.component("AgentTransactionDetail", AgentTransactionDetail)
Vue.component("AirtelTransactionDetail", AirtelTransactionDetail)
Vue.component("FlutterwaveTransactionDetail", FlutterwaveTransactionDetail)
Vue.component("MesombTransactionDetail", MesombTransactionDetail)
Vue.component("PaystackTransactionDetail", PaystackTransactionDetail)
Vue.component("PesapalTransactionDetail", PesapalTransactionDetail)
Vue.component("SafaricomTransactionDetail", SafaricomTransactionDetail)
Vue.component("SmsTransactionDetail", SmsTransactionDetail)
Vue.component("SwiftaTransactionDetail", SwiftaTransactionDetail)
Vue.component("ThirdPartyTransactionDetail", ThirdPartyTransactionDetail)
Vue.component("VodacomMzTransactionDetail", VodacomMzTransactionDetail)
Vue.component("WaveComTransaction", WaveComTransaction)
Vue.component("WaveComTransactionDetail", WaveComTransactionDetail)
Vue.component("WaveMoneyTransactionDetail", WaveMoneyTransactionDetail)

// Registration tail components. The registration tail keys each step on the
// plugin's slug (MpmPlugin value), so these must be registered under that exact
// slug. A plugin without a registration step simply has no entry here.
Vue.component("Settings", Settings)
Vue.component("Plugins", PluginsTailStep)
Vue.component("africas_talking", AfricasTalking)
Vue.component("airtel_payment_provider", AirtelPaymentProvider)
Vue.component("airtel_sms_gateway", AirtelSmsGatewayOverview)
Vue.component("angaza_shs", Angaza)
Vue.component("buyi_meter", BuyiMeter)
Vue.component("calin_meter", Calin)
Vue.component("calin_meter_v2", CalinMeterV2)
Vue.component("calin_smart_meter", CalinSmart)
Vue.component("chint_meter", ChintMeter)
Vue.component("daly_bms", DalyBms)
Vue.component("ego_sms_gateway", EgoSmsGatewayOverview)
Vue.component("flutterwave_payment_provider", FlutterwavePaymentProvider)
Vue.component("gome_long_meter", GomeLong)
Vue.component("kelin_meter", Kelin)
Vue.component("micro_star_meter", MicroStar)
Vue.component("paystack_payment_provider", PaystackPaymentProvider)
Vue.component("pesapal_payment_provider", PesapalPaymentProvider)
Vue.component("prospect", Prospect)
Vue.component("sms_transaction_parser", SmsTransactionParserSetup)
Vue.component("spark_meter", Spark)
Vue.component("spark_shs", SparkShs)
Vue.component("steama_meter", Steamaco)
Vue.component("stron_meter", Stron)
Vue.component("sun_king_shs", SunKing)
Vue.component("textbee_sms_gateway", TextbeeSmsGateway)
Vue.component("viber_messaging", Viber)
Vue.component("vodacom_mz_payment_provider", VodacomMzPaymentProvider)
Vue.component("wave_money_payment_provider", WaveMoney)

const toArray = (value) => {
  if (!value) {
    return []
  }
  return Array.isArray(value) ? value : [value]
}

Vue.mixin({
  computed: {
    $permissions() {
      return store.getters["auth/getPermissions"] || []
    },
  },
  methods: {
    $can(required) {
      return userHasPermissions(this.$permissions, toArray(required))
    },
    $canAny(required) {
      const permissions = toArray(required)
      if (!permissions.length) {
        return true
      }
      return permissions.some((permission) =>
        this.$permissions.includes(permission),
      )
    },
  },
})

const publicRouteNames = new Set([
  "login",
  "forgot-password",
  "reset-password",
  "welcome",
  "register",
  "/wave-money/payment",
  "/wave-money/result",
  "/paystack/public/payment",
  "/paystack/public/result",
  "/pesapal/public/payment",
  "/pesapal/public/result",
  "/flutterwave/public/payment",
  "/flutterwave/public/result",
])

attachAuthStore(store)

router.beforeEach((to, from, next) => {
  if (publicRouteNames.has(to.name) || publicRouteNames.has(to.path)) {
    return next()
  }
  if (!store.getters["auth/getToken"]) {
    return next({ name: "welcome" })
  }
  const userPermissions = store.getters["auth/getPermissions"] || []
  const requiredPermissions = getPermissionsForRoute(to)
  if (!userHasPermissions(userPermissions, requiredPermissions)) {
    return next({ path: "/unauthorized" })
  }
  return next()
})

/*eslint-disable */
const app = new Vue({
  el: "#app",
  data() {
    return {
      mainSettingsService: new MainSettingsService(),
      resolution: {
        width: window.innerWidth,
        height: window.innerHeight,
        isMobile: false,
      },
    }
  },
  mounted() {
    this.handleResize()
    window.addEventListener("resize", this.handleResize)
    this.$el.addEventListener("click", this.onHtmlClick)
  },
  beforeDestroy() {
    window.removeEventListener("resize", this.handleResize)
  },
  methods: {
    handleResize() {
      this.resolution.width = window.innerWidth
      this.resolution.height = window.innerHeight
      if (this.resolution.width <= 960) {
        this.resolution.isMobile = true
      } else {
        this.resolution.isMobile = false
      }
      this.$store
        .dispatch("resolution/setResolution", this.resolution)
        .then(() => {})
        .catch((err) => {
          console.log(err)
        })
    },
  },
  router: router,
  store: store,
  i18n,
  render: (h) => h(App),
})
