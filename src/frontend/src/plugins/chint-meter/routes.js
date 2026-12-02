import ChintMeterOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/chint-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "chint_meter",
        name: "Chint Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "chint-overview",
        component: ChintMeterOverview,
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
