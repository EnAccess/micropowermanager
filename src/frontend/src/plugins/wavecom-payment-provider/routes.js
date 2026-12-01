import WavecomTransactionUpload from "./modules/Component.vue"

export default [
  {
    path: "/wavecom/transactions",
    component: WavecomTransactionUpload,
    meta: {
      layout: "default",
      sidebar: {
        enabled_by_mpm_plugin: "wavecom_payment_provider",
        name: "Wavecom Payment Provider",
        icon: "upload_file",
      },
    },
  },
]
