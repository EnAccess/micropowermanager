import KelinMeterCustomerList from "./modules/Customer/List.vue"
import KelinMeterConsumptionDaily from "./modules/Meter/Consumption/Daily.vue"
import KelinMeterConsumptionMinutely from "./modules/Meter/Consumption/Minutely.vue"
import KelinMeterList from "./modules/Meter/List.vue"
import KelinMeterStatus from "./modules/Meter/Status.vue"
import KelinMeterOverview from "./modules/Overview/Overview.vue"
import KelinMeterSettings from "./modules/Setting/Setting.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/kelin-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "kelin_meter",
        name: "Kelin Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "kelin-overview",
        component: KelinMeterOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "kelin-customer",
        component: KelinMeterCustomerList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Customers",
          },
        },
      },
      {
        path: "kelin-setting",
        component: KelinMeterSettings,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Settings",
          },
        },
      },
      {
        path: "kelin-meter",
        component: ChildRouteWrapper,
        meta: {
          sidebar: {
            enabled: true,
            name: "Meters",
          },
        },
        children: [
          {
            path: "",
            component: KelinMeterList,
            meta: {
              layout: "default",
            },
          },
          {
            path: "status/:meter",
            component: KelinMeterStatus,
            meta: {
              layout: "default",
            },
          },
          {
            path: "daily-consumptions/:meter",
            component: KelinMeterConsumptionDaily,
            meta: {
              layout: "default",
            },
          },
          {
            path: "minutely-consumptions/:meter",
            component: KelinMeterConsumptionMinutely,
            meta: {
              layout: "default",
            },
          },
        ],
      },
    ],
  },
]
