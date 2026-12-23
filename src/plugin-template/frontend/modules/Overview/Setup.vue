<template>
  <md-empty-state
    md-label="{{Plugin-Name}} MicroPowerManager plugin "
    md-description="Your plugin was created successfully 🎉. Replace this page with your own implementation and extend the platform with custom functionality."
  >
    <md-button class="md-raised" type="button" @click="configurePlugin">
      <md-icon>done</md-icon>
      Mark plugin as configured
    </md-button>
    <md-button
      class="md-primary md-raised"
      href="https://micropowermanager.io/development/plugins.html"
      target="_blank"
      rel="noopener"
    >
      <md-icon>login</md-icon>
      View Plugin Development Guide
    </md-button>
  </md-empty-state>
</template>

<script>
import { EventBus } from "@/shared/eventbus.js"

export default {
  name: "Setup",
  methods: {
    configurePlugin() {
      EventBus.$emit("{{plugin_slug}}")
    },
  },
}
</script>

<style scoped lang="scss"></style>
