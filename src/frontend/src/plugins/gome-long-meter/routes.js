import GomeLongOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/gome-long-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "gome_long_meter",
        name: "GomeLong Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "gome-long-overview",
        component: GomeLongOverview,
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
