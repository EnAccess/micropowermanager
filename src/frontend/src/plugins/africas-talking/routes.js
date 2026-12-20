import AfricasTalkingOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/africas-talking",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "africas_talking",
        name: "Africas Talking",
        icon: "message",
      },
    },
    children: [
      {
        path: "africas-talking-overview",
        component: AfricasTalkingOverview,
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
