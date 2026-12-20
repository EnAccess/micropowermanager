import CalinSmartMeterOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/calin-smart-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "calin_smart_meter",
        name: "CalinSmart Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "calin-smart-overview",
        component: CalinSmartMeterOverview,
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
