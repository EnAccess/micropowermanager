import CalinMeterOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/calin-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "calin_meter",
        name: "Calin Meter (Legacy)",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "calin-overview",
        component: CalinMeterOverview,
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
