<template>
  <div>
    <widget v-if="showEditUser" :title="$tc('words.edit')" color="primary">
      <form :data-vv-scope="formScope">
        <div class="edit-container">
          <md-card>
            <md-card-content class="md-layout md-gutter">
              <div class="md-layout-item md-size-50 md-small-size-100">
                <md-field
                  :class="{
                    'md-invalid': errors.has('Edit-Form.' + $tc('words.name')),
                  }"
                >
                  <label>{{ $tc("words.name") }}</label>
                  <md-input
                    v-model="user.name"
                    v-validate="'required|min:2|max:20'"
                    :name="$tc('words.name')"
                    id="name"
                  />
                  <md-icon>create</md-icon>
                  <span class="md-error">
                    {{ errors.first("Edit-Form." + $tc("words.name")) }}
                  </span>
                </md-field>
              </div>
              <div class="md-layout-item md-size-50 md-small-size-100">
                <md-field>
                  <label>{{ $tc("words.email") }}</label>
                  <md-input readonly v-model="user.email" id="email" />
                  <md-icon>sms</md-icon>
                </md-field>
              </div>
              <div
                class="md-layout-item md-size-50 md-small-size-100"
                v-if="$store.getters['auth/getPermissions'].includes('roles')"
              >
                <md-field>
                  <label for="roles">
                    Roles
                    <span style="color: red">*</span>
                  </label>
                  <md-select id="roles" v-model="selectedRoles" multiple>
                    <md-option
                      v-for="r in roleService.roles"
                      :key="r.name"
                      :value="r.name"
                    >
                      {{ r.name }}
                    </md-option>
                  </md-select>
                  <span class="md-helper-text">
                    At least one role is required
                  </span>
                </md-field>
              </div>
            </md-card-content>
            <md-card-actions>
              <md-button
                class="md-raised md-primary"
                :disabled="sending"
                @click="updateUser()"
              >
                {{ $tc("words.save") }}
              </md-button>
              <md-button class="md-raised" @click="closeEditUser()">
                {{ $tc("words.close") }}
              </md-button>
            </md-card-actions>
          </md-card>
        </div>
      </form>
    </widget>
  </div>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import { RoleService } from "@/services/RoleService.js"
import Widget from "@/shared/Widget.vue"

export default {
  components: { Widget },
  name: "EditUser",
  mixins: [notify],
  props: {
    showEditUser: {
      type: Boolean,
      default: false,
    },
    userService: {
      type: Object,
      required: true,
    },
  },
  data() {
    return {
      formScope: "Edit-Form",
      sending: false,
      roleService: new RoleService(),
      selectedRoles: [],
    }
  },
  computed: {
    user() {
      return this.userService.user
    },
  },
  methods: {
    async loadRoles() {
      try {
        await this.roleService.fetchAll()
        if (this.user.id) {
          await this.roleService.fetchUserRoles(this.user.id)
          this.selectedRoles = [...this.roleService.userRoles]
        }
      } catch (e) {
        // silent
      }
    },
    async updateUser() {
      const validation = await this.$validator.validateAll(this.formScope)
      if (!validation) return

      // Prevent users from having no roles
      if (!this.selectedRoles || this.selectedRoles.length === 0) {
        this.$notify({
          group: "notify",
          type: "error",
          title: "Validation Error",
          text: "Users must have at least one role assigned.",
        })
        return
      }

      this.user.roles = this.selectedRoles
      this.sending = true
      try {
        await this.userService.update()
        this.alertNotify("success", this.$tc("words.profile", 2))
        this.$emit("userUpdated")
      } catch (error) {
        this.alertNotify("error", error.message)
      } finally {
        this.sending = false
      }
    },
    resetValidation() {
      this.$validator.reset(this.formScope)
    },
    closeEditUser() {
      this.$emit("editUserClosed")
    },
  },
  watch: {
    showEditUser() {
      this.loadRoles()
      this.resetValidation()
    },
    "user.id"() {
      // Reload roles and reset validation when switching between users
      this.loadRoles()
      this.resetValidation()
    },
  },
}
</script>
