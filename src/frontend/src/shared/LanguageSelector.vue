<template>
  <md-field class="language-selector">
    <!-- An icon rather than text, so it is recognisable whatever the current language. -->
    <md-icon>translate</md-icon>
    <label v-if="label" :for="id">{{ label }}</label>
    <md-select :id="id" :name="id" :value="value" md-dense @input="onInput">
      <md-option disabled>{{ $tc("phrases.selectLanguage") }}</md-option>
      <md-option
        v-for="language in languages"
        :key="language.code"
        :value="language.code"
      >
        {{ language.name }}
      </md-option>
    </md-select>
  </md-field>
</template>

<script>
import { languages } from "@/i18n.js"

export default {
  name: "LanguageSelector",
  props: {
    value: {
      type: String,
      default: "en",
    },
    label: {
      type: String,
      default: "",
    },
    id: {
      type: String,
      default: "language",
    },
  },
  data() {
    return { languages }
  },
  methods: {
    onInput(code) {
      // md-select also emits when the value prop is set, not only on user choice.
      if (code !== this.value) {
        this.$emit("input", code)
      }
    },
  },
}
</script>

<style scoped lang="scss">
// The icon is 24px wide; 12px more lines the select up with the label, which
// vue-material already shifts. vue-material spaces an icon from an md-input
// but not from an md-select. Nested under the root class to outrank its
// `.md-field > .md-icon` rule.
$icon-offset: 36px;

.language-selector > .md-icon {
  margin-right: 12px;

  // vue-material hides the underline under the icon with a patch painted in
  // its page colour (#fafafa), which shows on any other background.
  &::after {
    display: none;
  }
}

// Start the underline after the icon instead, so no patch is needed.
.language-selector::before,
.language-selector::after {
  left: $icon-offset;
}
</style>
