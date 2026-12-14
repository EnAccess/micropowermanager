<template>
  <main-settings class="settings-step" />
</template>

<script>
import MainSettings from "@/modules/Settings/Configuration/MainSettings.vue"

// On the Configuration page the tab insets `MainSettings`; in the
// registration tail this step does.
export default {
  name: "SettingsTailStep",
  components: { MainSettings },
}
</script>

<style scoped lang="scss">
.settings-step {
  padding: 16px;
}
</style>
