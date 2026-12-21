import TextbeeSmsGatewayOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/textbee-sms-gateway",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "textbee_sms_gateway",
        name: "TextBee SMS Gateway",
        icon: "sms",
      },
    },
    children: [
      {
        path: "textbee-sms-gateway-overview",
        component: TextbeeSmsGatewayOverview,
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
