import AirtelSmsGatewayOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/airtel-sms-gateway",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "airtel_sms_gateway",
        name: "Airtel SMS Gateway",
        icon: "sms",
      },
    },
    children: [
      {
        path: "overview",
        component: AirtelSmsGatewayOverview,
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
