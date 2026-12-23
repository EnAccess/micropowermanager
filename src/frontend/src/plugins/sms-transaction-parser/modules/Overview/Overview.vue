<template>
  <widget color="primary" title="SMS Transaction Parser">
    <parsing-rules />
  </widget>
</template>

<script>
import ParsingRules from "./ParsingRules.vue"

import Widget from "@/shared/Widget.vue"

export default {
  name: "Overview",
  components: { Widget, ParsingRules },
}
</script>
