import Registration from "./modules/Registration/Registration.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/openpaygo-manufacturer",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "openpaygo_manufacturer",
        name: "OpenPAYGO",
        icon: "solar_power",
      },
    },
    children: [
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
