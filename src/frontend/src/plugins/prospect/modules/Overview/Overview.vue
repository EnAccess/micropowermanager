<template>
  <widget color="primary" title="Prospect Overview">
    <Credential />
  </widget>
</template>

<script>
import Credential from "./Credential.vue"

import Widget from "@/shared/Widget.vue"

export default {
  name: "Overview",
  components: { Widget, Credential },
  data() {
    return {
      // Add any data properties needed for overview content
    }
  },
  mounted() {
    // Add any initialization logic for overview content
  },
  methods: {
    // Add any methods needed for overview functionality
  },
}
</script>

<style scoped lang="scss"></style>
