<template>
  <div class="phone-input">
    <vue-tel-input
      mode="international"
      :validCharactersOnly="true"
      :preferredCountries="['TZ', 'CM', 'KE', 'NG', 'UG']"
      :inputOptions="{ id, name, autocomplete, placeholder, type: 'tel' }"
      :value="value"
      @input="onInput"
    />
    <span v-if="error" class="phone-input-error">{{ error }}</span>
  </div>
</template>

<script>
// The backend decides whether a number is valid: the browser's phone library
// uses different metadata and would accept numbers the backend rejects.
export default {
  name: "PhoneInput",
  props: {
    value: {
      type: String,
      default: "",
    },
    error: {
      type: String,
      default: null,
    },
    id: {
      type: String,
      default: "phone",
    },
    name: {
      type: String,
      default: "phone",
    },
    autocomplete: {
      type: String,
      default: "off",
    },
    placeholder: {
      type: String,
      default: "Enter a phone number",
    },
  },
  methods: {
    onInput(number, phoneObject) {
      this.$emit("input", number, phoneObject)
    },
  },
}
</script>

<style scoped lang="scss">
.phone-input-error {
  display: block;
  margin-top: 4px;
  font-size: 12px;
  // vue-material's colour for `.md-invalid .md-error`, which this input cannot
  // use because vue-tel-input does not sit inside an md-field.
  color: #ff1744;
}
</style>
