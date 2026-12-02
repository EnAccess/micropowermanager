import AngazaShsOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/angaza-shs",
    component: ChildRouteWrapper,
    meta: {
      layout: "default",
      sidebar: {
        enabled_by_mpm_plugin: "angaza_shs",
        name: "Angaza SHS",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "angaza-overview",
        component: AngazaShsOverview,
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
