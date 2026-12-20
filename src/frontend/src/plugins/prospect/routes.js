import ProspectOverview from "./modules/Overview/Overview.vue"
import ProspectSettings from "./modules/Setting/Setting.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/prospect",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "prospect",
        name: "Prospect",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "prospect-overview",
        component: ProspectOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "prospect-setting",
        component: ProspectSettings,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Settings",
          },
        },
      },
    ],
  },
]
