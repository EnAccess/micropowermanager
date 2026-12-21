import SwiftaOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/swifta-payment",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "swifta_payment_provider",
        name: "Swifta",
        icon: "money",
      },
    },
    children: [
      {
        path: "swifta-payment-overview",
        component: SwiftaOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
    ],
  },
]
