<template>
  <div class="public-layout">
    <div class="public-content" :style="{ maxWidth }">
      <div class="public-header">
        <h1 class="public-title">MicroPowerManager</h1>
        <h5 class="public-subtitle">{{ $tc("phrases.loginNotify", 1) }}</h5>
        <div class="public-title-divider">&nbsp;</div>
      </div>
      <slot />
    </div>
    <language-selector
      class="public-language"
      id="public-language"
      :label="$tc('words.language')"
      :value="$i18n.locale"
      @input="setLanguage"
    />
  </div>
</template>

<script>
import { setLanguage } from "@/i18n.js"
import LanguageSelector from "@/shared/LanguageSelector.vue"

export default {
  name: "PublicLayout",
  components: { LanguageSelector },
  props: {
    maxWidth: {
      type: String,
      default: "490px",
    },
  },
  methods: {
    setLanguage,
  },
}
</script>

<style scoped lang="scss">
.public-layout {
  background: linear-gradient(
    to right,
    $brand-background-dark,
    $brand-background
  );
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  width: 100vw;
  min-height: 100vh;
  padding: 1rem 0;
}

.public-content {
  width: 100%;
  padding: 0 1rem;
}

.public-title {
  text-align: center;
  font-size: x-large;
  padding: 1rem 1rem 0 1rem;
  margin-bottom: 0;
  font-weight: bold;
}

.public-subtitle {
  text-align: center;
  color: #8c8c8c;
  margin-top: 5px;
  margin-bottom: 0;
}

.public-title-divider {
  border-bottom: solid 2px #f9b839;
  line-height: 2px;
  margin: 0.5rem 0 2rem 0;
}

.public-language {
  width: 12rem;
  margin-top: 1rem;
}
</style>
