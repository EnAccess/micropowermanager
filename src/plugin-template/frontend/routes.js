import {{Plugin-Name}}Overview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/{{plugin-name}}",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "{{plugin_slug}}",
        name: "{{Plugin Name}}",
        icon: "cloud_upload",
      },
    },
    children: [
      {
        path: "overview",
        component: {{Plugin-Name}}Overview,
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
