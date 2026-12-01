import EgoSmsGatewayOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/ego-sms-gateway",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "ego_sms_gateway",
        name: "EgoSMS Gateway",
        icon: "sms",
      },
    },
    children: [
      {
        path: "overview",
        component: EgoSmsGatewayOverview,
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
