import PaystackCredential from "./modules/Overview/Credential.vue"
import PaystackOverview from "./modules/Overview/Overview.vue"
import PaystackPublicPayment from "./modules/Payment/PublicPaymentForm.vue"
import PaystackPublicResult from "./modules/Payment/PublicPaymentResult.vue"
import PaystackTransaction from "./modules/Transaction/Transaction.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/paystack/public",
    component: ChildRouteWrapper,
    children: [
      {
        path: "payment/:companyHash",
        component: PaystackPublicPayment,
        name: "/paystack/public/payment",
      },
      {
        path: "result/:companyHash",
        name: "/paystack/public/result",
        component: PaystackPublicResult,
      },
    ],
  },
  {
    path: "/paystack",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "paystack_payment_provider",
        name: "Paystack",
        icon: "payment",
      },
    },
    children: [
      {
        path: "overview",
        component: PaystackOverview,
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
        component: PaystackCredential,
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
        component: PaystackTransaction,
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
