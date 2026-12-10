<template>
  <div>
    <md-dialog
      :md-active.sync="wizardIsVisible"
      :md-click-outside-to-close="false"
    >
      <md-dialog-content>
        <md-steppers
          class="tail-stepper"
          md-linear
          :md-active-step.sync="activeStep"
        >
          <md-step
            class="stepper-step"
            v-for="(tailObj, index) in steps"
            :key="index"
            :id="tailObj.component"
            :md-label="stepLabel(tailObj.component)"
          >
            <div class="exclamation">
              <div class="md-layout-item md-size-100">
                <component :is="tailObj.component" />
              </div>
              <div class="md-layout-item md-size-100 exclamation-div">
                <md-button
                  class="md-primary md-block"
                  @click="nextStep(tailObj.component, steps[index + 1])"
                >
                  Do this later.
                </md-button>
              </div>
            </div>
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
    this.tail.forEach(this.addStep)
    this.activeStep = this.steps[0].component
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
      steps: [],
      tailListeners: [],
      registrationTailService: new RegistrationTailService(),
      mpmPluginService: new MpmPluginService(),
    }
  },
  methods: {
    addStep(step) {
      const handler = () => this.updateRegistrationTail(step.component)
      this.tailListeners.push({ component: step.component, handler })
      EventBus.$on(step.component, handler)
      this.steps.push(step)
    },
    // Finishing a step can add new ones, e.g. enabling a plugin in the
    // `Plugins` step adds that plugin's configuration step to the tail.
    async appendNewSteps() {
      await this.$store.dispatch("registrationTail/getRegistrationTail")
      const pendingSteps =
        this.$store.getters["registrationTail/getPendingSteps"]
      for (const step of pendingSteps) {
        if (!this.steps.some((known) => known.component === step.component)) {
          this.addStep(step)
        }
      }
    },
    stepLabel(component) {
      const plugin = this.mpmPluginService.list.find(
        (mpmPlugin) => mpmPlugin.slug === component,
      )
      return plugin ? plugin.label : component
    },
    // Dismisses the dialog without marking any step adjusted — for a step whose
    // component navigates the user away to finish configuring elsewhere, where
    // marking it "done" here would be premature (nothing's been saved yet).
    closeWizard() {
      this.activeStep = null
      this.wizardIsVisible = false
      this.$store.commit("registrationTail/SET_IS_WIZARD_SHOWN", true)
    },

    nextStep(step, nextStep) {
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
        const stepIndex = this.steps.findIndex(
          (step) => step.component === component,
        )
        const step = this.steps[stepIndex]
        if (step) {
          await this.registrationTailService.adjustStep(step.id)
        }
        await this.appendNewSteps()
        this.nextStep(component, this.steps[stepIndex + 1])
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
.tail-stepper {
  width: 940px;
  max-width: 100%;
}

.stepper-step {
  text-align: center !important;
}

.md-stepper-content .md-active {
  text-align: center !important;
}

.exclamation {
  margin: auto;
  align-items: center;
  display: inline-grid;
  text-align: center;
}

.md-dialog {
  z-index: 10;
}

@media (max-width: 768px) {
  .tail-stepper {
    width: 100%;
  }

  .md-dialog {
    max-width: 100%;
    margin: 0.5rem;
  }
}
</style>
