<template>
  <div class="overview-line">
    <div class="md-layout md-gutter">
      <div class="md-layout-item md-size-100">
        <widget color="primary" title="Airtel SMS Gateway Overview">
          <credential />
        </widget>
      </div>
    </div>
  </div>
</template>

<script>
import Credential from "./Credential.vue"

import Widget from "@/shared/Widget.vue"

export default {
  name: "Overview",
  components: { Credential, Widget },
}
</script>

<style scoped lang="scss">
.overview-line {
  margin-top: 1rem;
}
</style>
