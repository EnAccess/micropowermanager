import StsMeterList from "./modules/Meters/List.vue"
import StsMeterOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/sts-meter-vend",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "sts_meter_vend",
        name: "STS Meter Vending",
        icon: "electric_meter",
      },
    },
    children: [
      {
        path: "overview",
        component: StsMeterOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "meters",
        component: StsMeterList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Meters",
          },
        },
      },
    ],
  },
]
