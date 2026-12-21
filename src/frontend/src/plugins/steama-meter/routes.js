import SteamaCoAgentList from "./modules/Agent/AgentList.vue"
import SteamaCoCustomerList from "./modules/Customer/CustomerList.vue"
import SteamaCoCustomerDetail from "./modules/Customer/CustomerMovements.vue"
import SteamaCoMeterList from "./modules/Meter/MeterList.vue"
import SteamaCoOverview from "./modules/Overview/Overview.vue"
import SteamaCoSettings from "./modules/Setting/Setting.vue"
import SteamaCoSiteList from "./modules/Site/SiteList.vue"
import SteamaCoTransactionList from "./modules/Transaction/TransactionList.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/steama-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "steama_meter",
        name: "SteamaCo Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "steama-overview",
        component: SteamaCoOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "steama-site",
        component: SteamaCoSiteList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Sites",
          },
        },
      },
      {
        path: "steama-customer",
        component: SteamaCoCustomerList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Customers",
          },
        },
      },
      {
        path: "steama-transaction/:customer_id",
        component: SteamaCoCustomerDetail,
        meta: {
          layout: "default",
        },
      },
      {
        path: "steama-meter",
        component: SteamaCoMeterList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Meters",
          },
        },
      },
      {
        path: "steama-agent",
        component: SteamaCoAgentList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Agents",
          },
        },
      },
      {
        path: "steama-transactions",
        component: SteamaCoTransactionList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Transactions",
          },
        },
      },
      {
        path: "steama-setting",
        component: SteamaCoSettings,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Settings",
          },
        },
      },
    ],
  },
]
