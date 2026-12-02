import AirtelPaymentProviderOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/airtel-payment-provider",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "airtel_payment_provider",
        name: "Airtel Money",
        icon: "money",
      },
    },
    children: [
      {
        path: "overview",
        component: AirtelPaymentProviderOverview,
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
