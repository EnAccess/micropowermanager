import SparkMeterCustomerList from "./modules/Customer/CustomerList.vue"
import SparkMeterModelList from "./modules/MeterModel/MeterModelList.vue"
import SparkMeterOverview from "./modules/Overview/Overview.vue"
import SparkMeterSalesAccountList from "./modules/SalesAccount/SalesAccountList.vue"
import SparkMeterSettings from "./modules/Setting/Setting.vue"
import SparkMeterSiteList from "./modules/Site/SiteList.vue"
import SparkMeterTariffDetail from "./modules/Tariff/TariffDetail.vue"
import SparkMeterTariffList from "./modules/Tariff/TariffList.vue"
import SparkMeterTransactionList from "./modules/Transaction/TransactionList.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/spark-meters",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "spark_meter",
        name: "Spark Meter",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "sm-overview",
        component: SparkMeterOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "sm-site",
        component: SparkMeterSiteList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Sites",
          },
        },
      },
      {
        path: "sm-meter-model",
        component: SparkMeterModelList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Meter Models",
          },
        },
      },
      {
        path: "sm-customer",
        component: SparkMeterCustomerList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Customers",
          },
        },
      },
      {
        path: "sm-tariff",
        component: ChildRouteWrapper,
        meta: {
          sidebar: {
            enabled: true,
            name: "Tariffs",
          },
        },
        children: [
          {
            path: "",
            component: SparkMeterTariffList,
            meta: {
              layout: "default",
            },
          },
          {
            path: ":id",
            component: SparkMeterTariffDetail,
            meta: {
              layout: "default",
            },
          },
        ],
      },
      {
        path: "sm-sales-account",
        component: SparkMeterSalesAccountList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Sales Accounts",
          },
        },
      },
      {
        path: "sm-transaction",
        component: SparkMeterTransactionList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Transactions",
          },
        },
      },
      {
        path: "sm-setting",
        component: SparkMeterSettings,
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
