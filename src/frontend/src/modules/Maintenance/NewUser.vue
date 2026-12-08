<template>
  <div>
    <widget
      v-if="newUser"
      :title="$tc('phrases.newMaintenanceUser')"
      color="secondary"
    >
      <div>
        <form @submit.prevent="submitNewUserForm">
          <md-card>
            <md-card-content>
              <div class="md-layout md-gutter">
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <md-field
                    :class="{
                      'md-invalid': errors.has($tc('words.name')),
                    }"
                  >
                    <label for="name">
                      {{ $tc("words.name") }}
                    </label>

                    <md-input
                      type="text"
                      :name="$tc('words.name')"
                      id="name"
                      v-model="maintenanceService.personData.name"
                      :placeholder="$tc('words.name')"
                      v-validate="'required|min:3'"
                    />
                    <span class="md-error">
                      {{ errors.first($tc("words.name")) }}
                    </span>
                  </md-field>
                </div>
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <md-field
                    :class="{
                      'md-invalid': errors.has($tc('words.surname')),
                    }"
                  >
                    <label for="surname">
                      {{ $tc("words.surname") }}
                    </label>

                    <md-input
                      type="text"
                      v-validate="'required'"
                      v-model="maintenanceService.personData.surname"
                      id="surname"
                      :name="$tc('words.surname')"
                      :placeholder="$tc('words.surname')"
                    />
                    <span class="md-error">
                      {{ errors.first($tc("words.surname")) }}
                    </span>
                  </md-field>
                </div>

                <div class="md-layout-item md-size-50 md-small-size-100">
                  <md-field
                    :class="{
                      'md-invalid': errors.has($tc('words.site')),
                    }"
                  >
                    <label for="mini-grids" class="control-label">
                      {{ $tc("words.site") }}
                    </label>

                    <md-select
                      v-validate="'required'"
                      id="mini-grids"
                      :name="$tc('words.site')"
                      v-model="maintenanceService.personData.mini_grid_id"
                    >
                      <md-option value selected disabled>
                        &#45;&#45;
                        {{ $tc("words.select") }}
                        &#45;&#45;
                      </md-option>
                      <md-option
                        v-for="(miniGrid, index) in miniGrids"
                        :value="miniGrid.id"
                        :key="index"
                      >
                        {{ miniGrid.name }}
                      </md-option>
                    </md-select>
                    <span class="md-error">
                      {{ errors.first($tc("words.site")) }}
                    </span>
                  </md-field>
                </div>
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <phone-input
                    v-model="maintenanceService.personData.phone"
                    data-vv-name="phone"
                    v-validate="'required'"
                    :error="fieldError('phone')"
                    @input="clearServerError('phone')"
                  />
                </div>
                <div class="md-layout-item md-size-50 md-small-size-100">
                  <city-autocomplete
                    v-model="maintenanceService.personData.city_id"
                    :name="$tc('words.city')"
                    :label="$tc('phrases.livingIn')"
                    v-validate="'required'"
                    :error="fieldError($tc('words.city'), 'city_id')"
                  />
                </div>
              </div>
              <md-progress-bar md-mode="indeterminate" v-if="loading" />
            </md-card-content>
            <md-card-actions>
              <md-button class="md-raised" @click="onClose()">
                {{ $tc("words.close") }}
              </md-button>
              <md-button
                class="md-raised md-primary"
                :disabled="loading"
                type="submit"
              >
                {{ $tc("words.save") }}
              </md-button>
            </md-card-actions>
          </md-card>
        </form>
      </div>
    </widget>
    <redirection-modal
      :redirection-url="redirectionUrl"
      :imperative-item="imperativeItem"
      :dialog-active="redirectDialogActive"
    />
  </div>
</template>

<script>
import { fieldErrors } from "@/mixins/fieldErrors.js"
import { MaintenanceService } from "@/services/MaintenanceService.js"
import { MiniGridService } from "@/services/MiniGridService.js"
import CityAutocomplete from "@/shared/CityAutocomplete.vue"
import { EventBus } from "@/shared/eventbus.js"
import PhoneInput from "@/shared/PhoneInput.vue"
import RedirectionModal from "@/shared/RedirectionModal.vue"
import Widget from "@/shared/Widget.vue"

// Request fields this form shows an error for; see `showRequestError`.
const FORM_FIELDS = ["phone", "city_id"]

export default {
  name: "NewUser",
  mixins: [fieldErrors],
  components: { CityAutocomplete, PhoneInput, RedirectionModal, Widget },
  props: {
    newUser: {
      type: Boolean,
      default: false,
    },
  },

  data() {
    return {
      miniGrids: [],
      miniGridService: new MiniGridService(),
      maintenanceService: new MaintenanceService(),
      loading: false,
      imperativeItem: "Site",
      redirectDialogActive: false,
      redirectionUrl: "/locations/add-mini-grid",
    }
  },

  mounted() {
    EventBus.$on("getLists", () => {
      this.getMiniGrids()
    })
  },
  methods: {
    async getMiniGrids() {
      try {
        this.miniGrids = await this.miniGridService.getMiniGrids()
        if (this.miniGrids.length === 0) {
          this.redirectDialogActive = true
        }
      } catch (e) {
        this.alertNotify("error", e.message)
      }
    },
    async submitNewUserForm() {
      this.serverErrors = {}
      const valid = await this.$validator.validateAll()
      if (!valid) return

      this.loading = true
      try {
        await this.maintenanceService.createMaintenance(
          this.maintenanceService.personData,
        )
        this.alertNotify("success", this.$tc("phrases.newMaintenanceUser", 2))
        this.maintenanceService.resetPersonData()
        this.onClose()
      } catch (error) {
        this.showRequestError(error, FORM_FIELDS)
      } finally {
        this.loading = false
      }
    },
    onClose() {
      EventBus.$emit("newUserClosed", false)
    },
  },
}
</script>

<style scoped lang="scss">
.full-width {
  width: 100% !important;
}
</style>
