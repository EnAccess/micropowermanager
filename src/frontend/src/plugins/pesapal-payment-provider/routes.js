import PesapalCredential from "./modules/Overview/Credential.vue"
import PesapalOverview from "./modules/Overview/Overview.vue"
import PesapalPublicPayment from "./modules/Payment/PublicPaymentForm.vue"
import PesapalPublicResult from "./modules/Payment/PublicPaymentResult.vue"
import PesapalTransaction from "./modules/Transaction/Transaction.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/pesapal/public",
    component: ChildRouteWrapper,
    children: [
      {
        path: "payment/:companyHash",
        component: PesapalPublicPayment,
        name: "/pesapal/public/payment",
      },
      {
        path: "result/:companyHash",
        name: "/pesapal/public/result",
        component: PesapalPublicResult,
      },
    ],
  },
  {
    path: "/pesapal",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "pesapal_payment_provider",
        name: "Pesapal",
        icon: "payment",
      },
    },
    children: [
      {
        path: "overview",
        component: PesapalOverview,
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
        component: PesapalCredential,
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
        component: PesapalTransaction,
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
