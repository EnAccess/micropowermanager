import SafaricomKeCredential from "./modules/Overview/Credential.vue"
import SafaricomKeOverview from "./modules/Overview/Overview.vue"
import SafaricomKeSTKPush from "./modules/STKPush/STKPush.vue"
import SafaricomKeTransaction from "./modules/Transaction/Transaction.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/safaricom-ke-overview",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "safaricom_ke_payment_provider",
        name: "Safaricom KE (M-Pesa)",
        icon: "money",
      },
    },
    children: [
      {
        path: "overview",
        component: SafaricomKeOverview,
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
        component: SafaricomKeCredential,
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
        component: SafaricomKeTransaction,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Transactions",
          },
        },
      },
      {
        path: "stk-push",
        component: SafaricomKeSTKPush,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Initiate Payment",
          },
        },
      },
    ],
  },
]
