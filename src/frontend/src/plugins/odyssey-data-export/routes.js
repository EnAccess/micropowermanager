import OdysseyExportOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/odyssey-data-export",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "odyssey_data_export",
        name: "Odyssey Export",
        icon: "cloud_upload",
      },
    },
    children: [
      {
        path: "overview",
        component: OdysseyExportOverview,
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
