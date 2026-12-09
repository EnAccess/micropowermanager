import MeterDetail from "./modules/Meter/MeterDetail.vue"
import MiniGridOverviewPage from "./modules/MiniGrid/MiniGridOverviewPage.vue"
import UserPasswordResetConfirm from "./modules/UserPasswordReset/UserPasswordResetConfirm.vue"
import ChildRouteWrapper from "./shared/ChildRouteWrapper.vue"

import AgentDetail from "@/modules/Agent/Agent.vue"
import AgentCommissionTypeList from "@/modules/Agent/Commission/AgentCommissionList.vue"
import ApplianceList from "@/modules/Appliances/Appliances.vue"
import SoldApplianceDetail from "@/modules/Client/Appliances/SoldApplianceDetail.vue"
import CustomerDetail from "@/modules/Client/Client.vue"
import CustomerList from "@/modules/Client/Clients.vue"
import AddCluster from "@/modules/Cluster/AddCluster.vue"
import ClusterDetailPage from "@/modules/Cluster/ClusterDetail.vue"
import ConnectionGroupList from "@/modules/ConnectionGroups/ConnectionGroupsList.vue"
import ConnectionTypeDetail from "@/modules/ConnectionTypes/ConnectionTypeDetail.vue"
import ConnectionTypeList from "@/modules/ConnectionTypes/ConnectionTypesList.vue"
import ConnectionTypeNew from "@/modules/ConnectionTypes/NewConnectionType.vue"
import AgentDashboardPage from "@/modules/Dashboard/AgentDashboard.vue"
import AgentPerformanceDashboardPage from "@/modules/Dashboard/AgentPerformanceDashboard.vue"
import ClusterOverviewPage from "@/modules/Dashboard/ClustersOverview.vue"
import EBikeList from "@/modules/EBikes/EBikes.vue"
import Reports from "@/modules/ExportedReports/Reports.vue"
import ForgotPassword from "@/modules/ForgotPassword/ForgotPassword.vue"
import Login from "@/modules/Login/Login.vue"
import LoginFooter from "@/modules/Login/LoginFooter.vue"
import LoginHeader from "@/modules/Login/LoginHeader.vue"
import Maintenance from "@/modules/Maintenance/Maintenance.vue"
import MessageList from "@/modules/Messages/List.vue"
import MessageNew from "@/modules/Messages/NewMessage.vue"
import MeterList from "@/modules/Meter/Meters.vue"
import MeterTypeList from "@/modules/MeterType/MeterTypes.vue"
import AddMiniGrid from "@/modules/MiniGrid/AddMiniGrid.vue"
import MiniGridDetailPage from "@/modules/MiniGrid/Dashboard.vue"
import ProfilePage from "@/modules/Profile/Profile.vue"
import Register from "@/modules/Register/Register.vue"
import SettingsPage from "@/modules/Settings/Configuration/Configuration.vue"
import ImportPage from "@/modules/Settings/Configuration/ImportSettings.vue"
import UserManagementPage from "@/modules/Settings/UserManagement/UserManagement.vue"
import SolarHomeSystemDetail from "@/modules/SolarHomeSystem/SolarHomeSystemDetail.vue"
import SolarHomeSystem from "@/modules/SolarHomeSystem/SolarHomeSystems.vue"
import TargetNew from "@/modules/Target/NewTarget.vue"
import TargetList from "@/modules/Target/TargetList.vue"
import TariffDetail from "@/modules/Tariff/Tariff.vue"
import TariffList from "@/modules/Tariff/Tariffs.vue"
import TicketSettingsCategories from "@/modules/Ticket/CategoryManagement.vue"
import TicketList from "@/modules/Ticket/Tickets.vue"
import TicketSettingsUserManagement from "@/modules/Ticket/UserManagement.vue"
import TransactionDetail from "@/modules/Transactions/Transaction.vue"
import TransactionList from "@/modules/Transactions/Transactions.vue"
import UnauthorizedPage from "@/modules/Unauthorized/index.vue"
import AddVillage from "@/modules/Village/AddVillage.vue"
import VillageList from "@/modules/Village/VillageList.vue"
import Welcome from "@/modules/Welcome/index.vue"

// Each plugin declares its own routes in `plugins/<plugin>/routes.js`
// Plugins are listed in the sidebar in folder order.
// FIXME: mesomb_payment_provider has no frontend route.
const pluginRoutesContext = require.context(
  "./plugins",
  true,
  /^\.\/[^/]+\/routes\.js$/,
)
const pluginRoutes = pluginRoutesContext
  .keys()
  .flatMap((key) => pluginRoutesContext(key).default)

export const exportedRoutes = [
  // Welcome and login routes
  {
    path: "/welcome",
    name: "welcome",
    components: {
      default: Welcome,
      header: LoginHeader,
      footer: LoginFooter,
    },
  },
  {
    path: "/login",
    name: "login",
    components: {
      default: Login,
      header: LoginHeader,
      footer: LoginFooter,
    },
  },
  {
    path: "/register",
    name: "register",
    components: {
      default: Register,
      header: LoginHeader,
      footer: LoginFooter,
    },
  },
  {
    path: "/forgot-password",
    name: "forgot-password",
    components: {
      default: ForgotPassword,
      header: LoginHeader,
      footer: LoginFooter,
    },
  },
  {
    path: "/reset-password",
    name: "reset-password",
    components: {
      default: UserPasswordResetConfirm,
      header: LoginHeader,
      footer: LoginFooter,
    },
  },
  // Top bar routes
  {
    // TBD: root route currently shows nothing
    // Should we add a redirect here?
    path: "/locations",
    component: ChildRouteWrapper,
    children: [
      {
        path: "add-cluster",
        component: AddCluster,
        name: "cluster-new",
        meta: {
          layout: "default",
        },
      },
      {
        path: "add-village",
        component: AddVillage,
        name: "add-village",
        meta: {
          layout: "default",
        },
      },
      {
        path: "villages",
        component: VillageList,
        name: "villages",
        meta: {
          layout: "default",
        },
      },
      {
        path: "add-mini-grid",
        component: AddMiniGrid,
        name: "add-mini-grid",
        meta: {
          layout: "default",
        },
      },
    ],
  },
  {
    path: "/settings",
    redirect: "/settings/configuration",
    component: ChildRouteWrapper,
    children: [
      {
        path: "configuration",
        component: SettingsPage,
        meta: {
          layout: "default",
        },
      },
      {
        path: "import",
        component: ImportPage,
        meta: {
          layout: "default",
        },
      },
      {
        path: "user-management",
        component: UserManagementPage,
        meta: {
          layout: "default",
        },
      },
      {
        path: "connection-groups",
        component: ConnectionGroupList,
        name: "connection-groups",
        meta: {
          layout: "default",
        },
      },
      {
        path: "connection-types",
        component: ChildRouteWrapper,
        children: [
          {
            path: "",
            component: ChildRouteWrapper,
            children: [
              {
                path: "",
                component: ConnectionTypeList,
                name: "connection-types",
                meta: {
                  layout: "default",
                  breadcrumb: {
                    level: "base",
                    name: "Connection Types",
                    link: "/settings/connection-types",
                  },
                },
              },
              {
                path: ":id",
                component: ConnectionTypeDetail,
                name: "connection-type-detail",
                meta: {
                  layout: "default",
                  breadcrumb: {
                    level: "detail",
                    name: "Connection Types",
                    link: "/settings/connection-types",
                    target: "id",
                  },
                },
              },
            ],
          },
          {
            path: "new",
            component: ConnectionTypeNew,
            name: "new-connection-types",
            meta: {
              layout: "default",
            },
          },
        ],
      },
    ],
  },
  {
    path: "/profile",
    component: ProfilePage,
    meta: {
      layout: "default",
    },
  },
  {
    path: "/unauthorized",
    component: UnauthorizedPage,
    meta: {
      layout: "default",
    },
  },
  // Sidebar routes
  {
    path: "/",
    redirect: "/clusters",
    name: "cluster-list-dashboard",
    meta: {
      layout: "default",
      breadcrumb: {
        level: "base",
        name: "Clusters",
        link: "/",
      },
    },
  },
  {
    path: "",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Dashboards",
        icon: "home",
      },
    },
    children: [
      {
        path: "clusters",
        component: ChildRouteWrapper,
        meta: {
          sidebar: {
            enabled: true,
            name: "Clusters",
          },
        },
        children: [
          {
            path: "",
            component: ClusterOverviewPage,
            name: "cluster-list",
            meta: {
              layout: "default",
              breadcrumb: {
                level: "base",
                name: "Clusters",
                link: "/clusters",
              },
            },
          },
          {
            path: ":id",
            component: ClusterDetailPage,
            name: "cluster-detail",
            meta: {
              layout: "default",
              breadcrumb: {
                level: "detail",
                name: "Clusters",
                link: "/clusters",
                target: "id",
              },
            },
          },
        ],
      },
      {
        path: "dashboards/mini-grid",
        component: ChildRouteWrapper,
        meta: {
          sidebar: {
            enabled: true,
            name: "Site",
          },
        },
        children: [
          {
            path: "",
            // MiniGridOverviewPage just redirects to MiniGridDetailPage for first Mini-Grid
            component: MiniGridOverviewPage,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "base",
                name: "Sites",
                link: "/dashboards/mini-grid",
              },
              sidebar: {
                enabled: true,
                name: "Site",
              },
            },
          },
          {
            path: ":id",
            component: MiniGridDetailPage,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "detail",
                name: "Site",
                link: "/dashboards/mini-grid",
                target: "id",
              },
            },
          },
        ],
      },

      {
        path: "dashboards/agent-performance",
        component: ChildRouteWrapper,
        meta: {
          sidebar: {
            enabled: true,
            name: "Agent Performance",
          },
        },
        children: [
          {
            path: "",
            component: AgentPerformanceDashboardPage,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "base",
                name: "Agent Performance",
                link: "/dashboards/agent-performance",
              },
              sidebar: {
                enabled: true,
                name: "Agent Performance",
              },
            },
          },
        ],
      },
    ],
  },
  {
    path: "/reports",
    component: Reports,
    meta: {
      layout: "default",
      sidebar: {
        enabled: true,
        name: "Reports",
        icon: "text_snippet",
      },
    },
  },
  {
    path: "/people",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Customers",
        icon: "supervisor_account",
      },
    },
    children: [
      {
        path: "",
        component: CustomerList,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "base",
            name: "Customers",
            link: "/people",
          },
        },
      },
      {
        path: ":id",
        component: CustomerDetail,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "detail",
            name: "Customers",
            link: "/people",
            target: "id",
          },
        },
      },
    ],
  },
  {
    path: "/transactions",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Transactions",
        icon: "account_balance",
      },
    },
    children: [
      {
        path: "",
        component: TransactionList,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "base",
            name: "Transactions",
            link: "/transactions",
          },
        },
      },
      {
        path: ":id",
        component: TransactionDetail,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "detail",
            name: "Transactions",
            link: "/transactions",
            target: "id",
          },
        },
      },
    ],
  },
  {
    path: "",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Tickets",
        icon: "confirmation_number",
      },
    },
    children: [
      {
        path: "tickets",
        component: TicketList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "List",
          },
        },
      },
      {
        path: "tickets-settings/categories",
        component: TicketSettingsCategories,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Categories",
          },
        },
      },
      {
        path: "tickets-settings/user-management",
        component: TicketSettingsUserManagement,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "userManagement",
          },
        },
      },
    ],
  },
  {
    path: "/tariffs",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Tariffs",
        icon: "widgets",
      },
    },
    children: [
      {
        path: "",
        component: TariffList,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "base",
            name: "Tariffs",
            link: "/tariffs",
          },
        },
      },
      {
        path: ":id",
        component: TariffDetail,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "detail",
            name: "Tariffs",
            link: "/tariffs",
            target: "id",
          },
        },
      },
    ],
  },
  {
    path: "",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Meters",
        icon: "bolt",
      },
    },
    children: [
      {
        path: "meters",
        component: ChildRouteWrapper,
        meta: {
          sidebar: {
            enabled: true,
            name: "List",
          },
        },
        children: [
          {
            path: "",
            component: MeterList,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "base",
                name: "Meters",
                link: "/meters",
              },
            },
          },
          {
            path: ":id",
            component: MeterDetail,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "detail",
                name: "Meters",
                link: "/meters",
                target: "id",
              },
            },
          },
        ],
      },
      {
        path: "meters-types",
        component: MeterTypeList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Types",
          },
        },
      },
    ],
  },
  {
    path: "/solar-home-systems",
    component: SolarHomeSystem,
    meta: {
      layout: "default",
      sidebar: {
        enabled: true,
        name: "Solar Home Systems",
        icon: "solar_power",
      },
    },
  },
  {
    path: "/solar-home-systems/:id",
    component: SolarHomeSystemDetail,
    meta: {
      layout: "default",
      breadcrumb: {
        level: "detail",
        name: "Solar Home Systems",
        link: "/solar-home-systems",
        target: "id",
      },
    },
  },
  {
    path: "/targets",
    component: ChildRouteWrapper,
    meta: {
      layout: "default",
      sidebar: {
        enabled: true,
        name: "Targets",
        icon: "gps_fixed",
      },
    },
    children: [
      {
        path: "",
        component: TargetList,
        name: "target-list",
        meta: {
          layout: "default",
        },
      },
      {
        path: "new",
        component: TargetNew,
        name: "new-target",
        meta: {
          layout: "default",
        },
      },
    ],
  },
  {
    // TBD: root route currently shows nothing
    // Should we add a redirect here?
    path: "/messages",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Messages",
        icon: "sms",
      },
    },
    children: [
      //
      {
        path: "list",
        component: MessageList,
        name: "message-list",
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Message List",
          },
        },
      },
      {
        path: "new",
        component: MessageNew,
        name: "new-message",
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "New Message",
          },
        },
      },
    ],
  },
  {
    path: "/maintenance",
    component: Maintenance,
    name: "maintenance",
    meta: {
      layout: "default",
      sidebar: {
        enabled: true,
        name: "Maintenance",
        icon: "home_repair_service",
      },
    },
  },
  {
    path: "/appliances",
    component: ApplianceList,
    name: "appliance",
    meta: {
      layout: "default",
      sidebar: {
        enabled: true,
        name: "Appliances",
        icon: "devices_other",
      },
    },
  },
  {
    path: "",
    component: ChildRouteWrapper,
    meta: {
      sidebar: {
        enabled: true,
        name: "Agents",
        icon: "support_agent",
      },
    },
    children: [
      {
        path: "agents",
        component: ChildRouteWrapper,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Overview",
          },
        },
        children: [
          {
            path: "",
            component: AgentDashboardPage,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "base",
                name: "Agents",
                link: "/agents",
              },
              sidebar: {
                enabled: true,
                name: "Overview",
              },
            },
          },
          {
            path: ":id",
            component: AgentDetail,
            meta: {
              layout: "default",
              breadcrumb: {
                level: "base",
                name: "Agents",
                link: "/agents",
                target: "id",
              },
            },
          },
        ],
      },
      {
        path: "commissions",
        component: AgentCommissionTypeList,
        meta: {
          layout: "default",
          sidebar: {
            enabled: true,
            name: "Commission Types",
          },
        },
      },
    ],
  },
  {
    // FIXME: Should this be part of the Customer route?
    path: "/sold-appliance-detail",
    component: ChildRouteWrapper,
    children: [
      {
        path: ":id",
        component: SoldApplianceDetail,
        meta: {
          layout: "default",
          breadcrumb: {
            level: "detail",
            name: "Sold Appliance Detail",
            link: "/sold-appliance-detail",
            target: "id",
          },
        },
      },
    ],
  },
  {
    path: "/e-bikes",
    component: EBikeList,
    meta: {
      layout: "default",
      sidebar: {
        enabled: true,
        name: "E-Bikes",
        icon: "electric_bike",
      },
    },
  },
  ...pluginRoutes,
]
