<template>
  <div class="overview-line">
    <widget color="primary" title="Africa's Talking Overview">
      <credential />
    </widget>
  </div>
</template>

<script>
import Credential from "./Credential.vue"

import Widget from "@/shared/Widget.vue"

export default {
  name: "Overview",
  components: { Credential, Widget },
  data() {
    return {}
  },
  mounted() {},
  methods: {},
}
</script>

<style scoped lang="scss">
.overview-line {
  margin-top: 1rem;
}
</style>
