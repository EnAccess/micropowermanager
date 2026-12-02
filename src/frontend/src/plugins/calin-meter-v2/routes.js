import CalinMeterV2Overview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/calin-meter-v2",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "calin_meter_v2",
        name: "Calin Meter API V2",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "overview",
        component: CalinMeterV2Overview,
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
