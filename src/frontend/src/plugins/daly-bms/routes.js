import DalyBmsOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/daly-bms",
    component: ChildRouteWrapper,
    meta: {
      layout: "default",
      sidebar: {
        enabled_by_mpm_plugin: "daly_bms",
        name: "Daly BMS",
        icon: "charging_station",
      },
    },
    children: [
      {
        path: "daly-bms-overview",
        component: DalyBmsOverview,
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
