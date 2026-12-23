<template>
  <widget color="primary" title="BuYi Meter">
    <credential />
  </widget>
</template>

<script>
import Credential from "./Credential.vue"

import Widget from "@/shared/Widget.vue"

export default {
  name: "Overview",
  components: { Widget, Credential },
}
</script>
