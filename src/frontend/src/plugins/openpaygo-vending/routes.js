import OpenPaygoDeviceList from "./modules/Devices/List.vue"
import OpenPaygoOverview from "./modules/Overview/Overview.vue"
import Registration from "./modules/Registration/Registration.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/openpaygo-vending",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "openpaygo_vending",
        name: "OpenPAYGO Vending",
        icon: "solar_power",
      },
    },
    children: [
      {
        path: "overview",
        component: OpenPaygoOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "devices",
        component: OpenPaygoDeviceList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Devices",
          },
        },
      },
      {
        path: "register",
        component: Registration,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Register Device",
          },
        },
      },
    ],
  },
]
