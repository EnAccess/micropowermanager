<template>
  <widget color="primary" title="{{Plugin-Name}} Overview">
    <setup />
  </widget>
</template>

<script>
import Setup from "./Setup.vue"

import Widget from "@/shared/Widget.vue"

export default {
  name: "Overview",
  components: { Setup, Widget },
}
</script>

<style scoped lang="scss"></style>
