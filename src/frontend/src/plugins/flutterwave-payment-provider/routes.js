import FlutterwaveCredential from "./modules/Overview/Credential.vue"
import FlutterwaveOverview from "./modules/Overview/Overview.vue"
import FlutterwavePublicPayment from "./modules/Payment/PublicPaymentForm.vue"
import FlutterwavePublicResult from "./modules/Payment/PublicPaymentResult.vue"
import FlutterwaveTransaction from "./modules/Transaction/Transaction.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/flutterwave/public",
    component: ChildRouteWrapper,
    children: [
      {
        path: "payment/:companyHash",
        component: FlutterwavePublicPayment,
        name: "/flutterwave/public/payment",
      },
      {
        path: "result/:companyHash",
        name: "/flutterwave/public/result",
        component: FlutterwavePublicResult,
      },
    ],
  },
  {
    path: "/flutterwave",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "flutterwave_payment_provider",
        name: "Flutterwave",
        icon: "payment",
      },
    },
    children: [
      {
        path: "overview",
        component: FlutterwaveOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "credential",
        component: FlutterwaveCredential,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Credentials",
          },
        },
      },
      {
        path: "transactions",
        component: FlutterwaveTransaction,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Transactions",
          },
        },
      },
    ],
  },
]
