import WaveMoneyOverview from "./modules/Overview/Overview.vue"
import WaveMoneyPayment from "./modules/Payment/Payment.vue"
import WaveMoneyResult from "./modules/Payment/Result.vue"

import LoginFooter from "@/modules/Login/LoginFooter.vue"
import LoginHeader from "@/modules/Login/LoginHeader.vue"
import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/wave-money",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "wave_money_payment_provider",
        name: "WaveMoney",
        icon: "money",
      },
    },
    children: [
      {
        path: "wave-money-overview",
        component: WaveMoneyOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      // FIXME: These are used as modules which seem broken.
      // https://github.com/EnAccess/micropowermanager/issues/142
      {
        path: "payment/:name/:id",
        modules: {
          default: WaveMoneyPayment,
          header: LoginHeader,
          footer: LoginFooter,
        },
        name: "/wave-money/payment",
      },
      {
        path: "result/:name/:id",
        name: "/wave-money/result",
        modules: {
          default: WaveMoneyResult,
          header: LoginHeader,
          footer: LoginFooter,
        },
      },
    ],
  },
]
