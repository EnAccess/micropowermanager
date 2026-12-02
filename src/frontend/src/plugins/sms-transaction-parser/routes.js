import SmsTransactionParserMessages from "./modules/Messages/Messages.vue"
import SmsTransactionParserOverview from "./modules/Overview/Overview.vue"

import ChildRouteWrapper from "@/shared/ChildRouteWrapper.vue"

export default [
  {
    path: "/sms-transaction-parser",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled_by_mpm_plugin: "sms_transaction_parser",
        name: "Sms Transaction Parser",
        icon: "sms",
      },
    },
    children: [
      {
        path: "overview",
        component: SmsTransactionParserOverview,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
      },
      {
        path: "messages",
        component: SmsTransactionParserMessages,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Messages",
          },
        },
      },
    ],
  },
]
