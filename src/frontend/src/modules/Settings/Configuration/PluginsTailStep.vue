<template>
  <div class="plugins-step">
    <h2 class="stepper-title">{{ $tc("phrases.choosePlugins") }}</h2>
    <plugin-settings />
    <div class="step-actions">
      <md-button class="md-raised md-primary" @click="finish">
        {{ $tc("words.continue") }}
      </md-button>
    </div>
  </div>
</template>

<script>
import PluginSettings from "@/modules/Settings/Configuration/PluginSettings.vue"
import { EventBus } from "@/shared/eventbus.js"

// Plugin switches save on toggle, so the step needs an explicit "done" to be
// marked adjusted in the registration tail.
export default {
  name: "PluginsTailStep",
  components: { PluginSettings },
  methods: {
    finish() {
      EventBus.$emit("Plugins")
    },
  },
}
</script>

<style scoped lang="scss">
.plugins-step {
  padding: 16px;
}

.stepper-title,
.step-actions {
  text-align: center;
}

.stepper-title {
  font-size: large;
  font-weight: bolder;
  margin-bottom: 1.5rem;
}
</style>
