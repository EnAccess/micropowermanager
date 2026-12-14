<template>
  <div>
    <md-dialog
      :md-active.sync="wizardIsVisible"
      :md-click-outside-to-close="false"
    >
      <div class="tail-header">
        <h2 class="md-title">{{ $tc("phrases.finishSetup") }}</h2>
        <div class="tail-header-buttons">
          <md-button class="md-dense md-raised skip-step" @click="skipStep">
            {{ $tc("phrases.skipStep") }}
          </md-button>
          <md-button class="md-dense md-raised md-accent" @click="closeWizard">
            {{ $tc("phrases.finishLater") }}
          </md-button>
        </div>
      </div>
      <md-dialog-content>
        <md-steppers class="tail-stepper" :md-active-step.sync="activeStep">
          <md-step
            v-for="(tailObj, index) in tail"
            :key="index"
            :id="tailObj.component"
            :md-label="stepLabel(tailObj.component)"
          >
            <md-card>
              <component :is="tailObj.component" />
            </md-card>
          </md-step>
        </md-steppers>
      </md-dialog-content>
    </md-dialog>
  </div>
</template>

<script>
import { MpmPluginService } from "@/services/MpmPluginService.js"
import { RegistrationTailService } from "@/services/RegistrationTailService.js"
import { EventBus } from "@/shared/eventbus.js"

export default {
  name: "TailWizard",
  props: {
    showWizard: {
      type: Boolean,
      required: true,
    },
    tail: {
      type: Array,
      required: true,
    },
  },
  mounted() {
    this.wizardIsVisible = this.showWizard
    EventBus.$on("tail-wizard.close", this.closeWizard)
    this.mpmPluginService.getMpmPlugins()
    if (!this.tail || !this.tail.length) {
      return
    }
    for (const tailObj of this.tail) {
      if (!("component" in tailObj)) {
        continue
      }
      const handler = () => this.updateRegistrationTail(tailObj.component)
      this.tailListeners.push({ component: tailObj.component, handler })
      EventBus.$on(tailObj.component, handler)
    }
    this.activeStep = this.tail[0].component
  },
  beforeDestroy() {
    EventBus.$off("tail-wizard.close", this.closeWizard)
    for (const { component, handler } of this.tailListeners) {
      EventBus.$off(component, handler)
    }
  },
  data() {
    return {
      loadingNextStep: false,
      activeStep: "",
      wizardIsVisible: false,
      tailListeners: [],
      registrationTailService: new RegistrationTailService(),
      mpmPluginService: new MpmPluginService(),
    }
  },
  methods: {
    skipStep() {
      const stepIndex = this.tail.findIndex(
        (step) => step.component === this.activeStep,
      )
      this.nextStep(this.tail[stepIndex + 1])
    },
    stepLabel(component) {
      const plugin = this.mpmPluginService.list.find(
        (mpmPlugin) => mpmPlugin.slug === component,
      )
      return plugin ? plugin.label : component
    },
    // Dismisses the dialog without marking any step adjusted, so the remaining
    // steps show again at the next login. Also used by a step whose component
    // navigates the user away to finish configuring elsewhere.
    closeWizard() {
      this.activeStep = null
      this.wizardIsVisible = false
      this.$store.commit("registrationTail/SET_IS_WIZARD_SHOWN", true)
    },

    nextStep(nextStep) {
      if (nextStep) {
        this.activeStep = nextStep.component
      } else {
        this.activeStep = null
        this.wizardIsVisible = false
        this.$store.commit("registrationTail/SET_IS_WIZARD_SHOWN", true)
      }
    },

    async updateRegistrationTail(component) {
      this.loadingNextStep = true
      try {
        const stepIndex = this.tail.findIndex(
          (step) => step.component === component,
        )
        const step = this.tail[stepIndex]
        if (step) {
          await this.registrationTailService.adjustStep(step.id)
        }
        this.nextStep(this.tail[stepIndex + 1])
      } catch (e) {
        this.alertNotify("error", e.message)
      } finally {
        this.loadingNextStep = false
      }
    },
  },
}
</script>

<style scoped lang="scss">
// Cap the dialog at the viewport and scroll only the step content, so the
// header and the stepper stay visible on long steps such as `Plugins`.
.md-dialog ::v-deep .md-dialog-container {
  max-height: 90vh;
}

.md-dialog-content {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  padding-top: 1.5rem;
}

.tail-stepper {
  display: flex;
  flex-direction: column;
  min-height: 0;
  width: 940px;
  max-width: 100%;

  // Vue Material sets an inline height on the wrapper for its slide animation.
  ::v-deep .md-steppers-wrapper {
    height: auto !important;
    overflow-y: auto;
  }

  // The wrapper scrolls, which clips anything outside it, so the step card
  // keeps room for its shadow. The navigation card gets the same inset to
  // stay as wide as the step card.
  $shadow-room: 6px;

  ::v-deep .md-steppers-navigation {
    margin: 0 $shadow-room;
  }

  ::v-deep .md-stepper {
    padding: 16px $shadow-room $shadow-room;
  }
}

.tail-header {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  align-items: center;
  padding: 1rem 1.5rem;
  border-bottom: 1px solid #eee;

  .md-title {
    flex: 1;
    margin: 0;
  }

  .tail-header-buttons {
    display: flex;
    gap: 0.5rem;
  }

  // Flat fills read calmer than raised shadows in a header bar.
  .md-button:not([disabled]) {
    margin: 0;
    box-shadow: none;
  }

  .md-button.skip-step:not([disabled]) {
    background-color: #eeeeee;
  }
}
</style>
