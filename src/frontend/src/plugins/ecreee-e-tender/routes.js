import EcreeeETenderOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/ecreee-e-tender",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "ecreee_e_tender",
        name: "Ecreee E Tender",
        icon: "cloud_upload",
      },
    },
    children: [
      {
        path: "overview",
        component: EcreeeETenderOverview,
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
