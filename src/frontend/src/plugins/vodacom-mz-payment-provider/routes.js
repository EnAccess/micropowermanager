import VodacomMzOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/vodacom-mz",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "vodacom_mz_payment_provider",
        name: "Vodacom MZ",
        icon: "payments",
      },
    },
    children: [
      {
        path: "overview",
        component: VodacomMzOverview,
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
