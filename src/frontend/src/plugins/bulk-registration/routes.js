import BulkRegistrationCsv from "./modules/Csv.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/bulk-registration/bulk-registration",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "bulk_registration",
        name: "Bulk Registration",
        icon: "upload_file",
      },
    },
    children: [
      {
        path: "",
        component: BulkRegistrationCsv,
        meta: {
          layout: "default",
        },
      },
    ],
  },
]
