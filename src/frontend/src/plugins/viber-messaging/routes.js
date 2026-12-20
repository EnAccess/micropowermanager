import ViberMessagingOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/viber-messaging",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "viber_messaging",
        name: "Viber Messaging",
        icon: "message",
      },
    },
    children: [
      {
        path: "viber-overview",
        component: ViberMessagingOverview,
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
