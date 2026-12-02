import SunKingShsOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/sun-king-shs",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "sun_king_shs",
        name: "SunKing SHS",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "sun-king-overview",
        component: SunKingShsOverview,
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
