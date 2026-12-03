<template>
  <div>
    <widget
      :id="'client-addresses'"
      :title="$tc('words.address', 1)"
      :button="true"
      :button-text="$tc('phrases.newAddress')"
      color="primary"
      @widgetAction="addNewAddress"
      :paginator="addresses.paginator"
      :subscriber="subscriber"
    >
      <md-table
        style="width: 100%"
        v-model="addresses.list"
        md-card
        md-fixed-header
      >
        <md-table-row
          @click="editAddress(item)"
          slot="md-table-row"
          slot-scope="{ item }"
        >
          <md-table-cell :md-label="$tc('words.street')" md-sort-by="street">
            {{ item.street }}
          </md-table-cell>
          <md-table-cell :md-label="$tc('words.city')" md-sort-by="city">
            {{ item.city }}
          </md-table-cell>
          <md-table-cell :md-label="$tc('words.phone')" md-sort-by="phone">
            {{ item.phone }}
          </md-table-cell>
          <md-table-cell :md-label="$tc('words.primary')" md-sort-by="primary">
            <input
              type="checkbox"
              readonly
              :checked="item.primary"
              onclick="return false;"
            />
          </md-table-cell>
          <md-table-cell :md-label="$tc('words.actions')">
            <md-button
              v-if="!item.primary"
              class="md-icon-button md-dense md-accent"
              @click.stop="confirmDelete(item)"
            >
              <md-tooltip md-direction="top">
                {{ $tc("words.delete") }}
              </md-tooltip>
              <md-icon>delete_outline</md-icon>
            </md-button>
          </md-table-cell>
        </md-table-row>
      </md-table>
    </widget>
    <md-dialog class="address-dialog" :md-active.sync="modalVisibility">
      <md-dialog-title>
        {{ form.id ? $tc("phrases.updateAddress") : $tc("phrases.newAddress") }}
      </md-dialog-title>
      <md-dialog-content>
        <form
          class="md-layout md-gutter"
          :data-vv-scope="formScope"
          @submit.prevent="saveAddress"
        >
          <div class="md-layout-item md-size-50 md-small-size-100">
            <city-autocomplete
              v-model="form.city_id"
              data-vv-name="city"
              v-validate="'required'"
              :error="fieldError('city', 'city_id')"
            />
          </div>
          <div class="md-layout-item md-size-50 md-small-size-100">
            <md-field :class="{ 'md-invalid': !!fieldError('street') }">
              <label for="address-street">{{ $tc("words.street") }}</label>
              <md-input
                id="address-street"
                name="street"
                v-model="form.street"
              />
              <span class="md-error">{{ fieldError("street") }}</span>
            </md-field>
          </div>
          <div class="md-layout-item md-size-50 md-small-size-100">
            <md-field :class="{ 'md-invalid': !!fieldError('email') }">
              <label for="address-email">{{ $tc("words.email") }}</label>
              <md-input
                id="address-email"
                type="email"
                name="email"
                v-model="form.email"
                v-validate="'email'"
              />
              <span class="md-error">{{ fieldError("email") }}</span>
            </md-field>
          </div>
          <div class="md-layout-item md-size-50 md-small-size-100">
            <phone-input
              id="address-phone"
              v-model="form.phone"
              data-vv-name="phone"
              v-validate="'required'"
              :error="fieldError('phone')"
              @input="clearServerError('phone')"
            />
          </div>
          <div class="md-layout-item md-size-100">
            <md-checkbox v-model="form.primary">
              {{ $tc("words.primary") }}
            </md-checkbox>
          </div>
        </form>
      </md-dialog-content>
      <md-dialog-actions>
        <md-button :disabled="saving" @click="closeModal">
          {{ $tc("words.close") }}
        </md-button>
        <md-button
          class="md-raised md-primary"
          :disabled="saving"
          @click="saveAddress"
        >
          {{ form.id ? $tc("words.update") : $tc("words.save") }}
        </md-button>
      </md-dialog-actions>
      <md-progress-bar v-if="saving" md-mode="indeterminate" />
    </md-dialog>
  </div>
</template>

<script>
import { fieldErrors } from "@/mixins/fieldErrors.js"
import { Addresses } from "@/services/AddressService.js"
import CityAutocomplete from "@/shared/CityAutocomplete.vue"
import { EventBus } from "@/shared/eventbus.js"
import PhoneInput from "@/shared/PhoneInput.vue"
import Widget from "@/shared/Widget.vue"

const FORM_SCOPE = "address-form"
const FORM_FIELDS = ["city_id", "street", "email", "phone"]

function emptyForm() {
  return {
    id: null,
    city_id: null,
    street: "",
    email: "",
    phone: "",
    primary: false,
  }
}

export default {
  name: "Addresses",
  components: { CityAutocomplete, PhoneInput, Widget },
  mixins: [fieldErrors],
  props: {
    personId: Number,
  },
  data() {
    return {
      addresses: new Addresses(this.personId),
      subscriber: "personAddresses",
      modalVisibility: false,
      formScope: FORM_SCOPE,
      form: emptyForm(),
      saving: false,
    }
  },
  mounted() {
    EventBus.$on("pageLoaded", this.reloadList)
  },
  destroyed() {
    EventBus.$off("pageLoaded", this.reloadList)
  },
  methods: {
    reloadList(subscriber, data) {
      if (subscriber !== this.subscriber) return
      this.addresses.updateList(data)
      EventBus.$emit(
        "widgetContentLoaded",
        this.subscriber,
        this.addresses.list.length,
      )
    },
    addNewAddress() {
      this.openModal(emptyForm())
    },
    editAddress(address) {
      this.openModal({
        id: address.id,
        city_id: address.city_id,
        street: address.street,
        email: address.email,
        phone: address.phone,
        primary: address.primary,
      })
    },
    openModal(form) {
      this.form = form
      this.serverErrors = {}
      this.$validator.reset(FORM_SCOPE)
      this.modalVisibility = true
    },
    closeModal() {
      this.modalVisibility = false
    },
    async saveAddress() {
      this.serverErrors = {}
      const valid = await this.$validator.validateAll(FORM_SCOPE)
      if (!valid) return

      this.saving = true
      try {
        await this.addresses.saveAddress({
          id: this.form.id,
          city_id: this.form.city_id,
          street: this.form.street,
          email: this.form.email,
          phone: this.form.phone,
          is_primary: this.form.primary,
        })
        const message = this.form.id
          ? "messages.successfullyUpdated"
          : "messages.successfullyCreated"
        this.alertNotify(
          "success",
          this.$t(message, { item: this.$tc("words.address", 1) }),
        )
        this.closeModal()
      } catch (error) {
        this.showRequestError(error, FORM_FIELDS)
      } finally {
        this.saving = false
      }
    },
    confirmDelete(address) {
      this.$swal({
        type: "warning",
        title: this.$tc("phrases.deleteAddress"),
        text: address.street,
        showCancelButton: true,
        cancelButtonText: this.$tc("words.cancel"),
        confirmButtonText: this.$tc("words.delete"),
      }).then(async (result) => {
        if (!result.value) return
        try {
          await this.addresses.deleteAddress(address.id)
          this.alertNotify("success", this.$tc("phrases.addressDeleted"))
        } catch (error) {
          this.alertNotify("error", error.message)
        }
      })
    },
  },
}
</script>

<style scoped lang="scss">
.address-dialog {
  width: 640px;
  max-width: calc(100vw - 32px);
}
</style>
