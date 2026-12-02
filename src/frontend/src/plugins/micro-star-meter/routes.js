import MicroStarMeterOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/micro-star-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "micro_star_meter",
        name: "MicroStar Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "micro-star-overview",
        component: MicroStarMeterOverview,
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
