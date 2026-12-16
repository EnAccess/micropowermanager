<template>
  <span class="delivery" v-if="descriptor">
    <md-icon
      class="delivery__icon"
      :class="`delivery__icon--${descriptor.tone}`"
    >
      {{ descriptor.icon }}
    </md-icon>
    <span class="delivery__label" v-if="descriptor.showLabel">
      {{ label }}
    </span>
    <md-tooltip md-direction="top">
      <span class="delivery__tooltip">
        <strong>{{ label }}</strong>
        <span class="delivery__reason" v-if="errorMessage">
          {{ errorMessage }}
        </span>
      </span>
    </md-tooltip>
  </span>
</template>

<script>
// Messages predating delivery tracking all sit at STORED, so that status is
// treated as "no evidence either way" and renders nothing at all.
const DESCRIPTORS = {
  "-1": {
    icon: "error_outline",
    tone: "warning",
    labelKey: "phrases.smsNotDelivered",
    showLabel: true,
  },
  1: {
    icon: "check",
    tone: "muted",
    labelKey: "phrases.smsSent",
    showLabel: false,
  },
  2: {
    icon: "done_all",
    tone: "muted",
    labelKey: "phrases.smsDelivered",
    showLabel: false,
  },
}

export function hasDeliveryStatus(status) {
  return Boolean(DESCRIPTORS[status])
}

export default {
  name: "MessageDeliveryStatus",
  props: {
    status: {
      type: Number,
      default: null,
    },
    errorMessage: {
      type: String,
      default: null,
    },
  },
  computed: {
    descriptor() {
      return DESCRIPTORS[this.status] ?? null
    },
    label() {
      return this.descriptor ? this.$tc(this.descriptor.labelKey) : ""
    },
  },
}
</script>

<style scoped lang="scss">
.delivery {
  display: inline-flex;
  align-items: center;
  gap: 0 0.4em;
  margin-left: 0.3em;
  font-size: 1em;
  vertical-align: middle;
  cursor: help;
}

.delivery--flush {
  margin-left: 0;
}

.delivery__icon {
  font-size: 1em;
  width: 1em;
  min-width: 1em;
  height: 1em;
  // Vue Material centres icons with auto margins, which swallows the flex gap.
  margin: 0;
}

.delivery__icon--muted {
  color: rgba(0, 0, 0, 0.38) !important;
}

.delivery__icon--warning {
  color: #b26a00 !important;
}

.delivery__label {
  color: #b26a00;
  line-height: 1.4;
  text-decoration: underline dotted;
  text-underline-offset: 2px;
}

.delivery__tooltip {
  display: block;
  max-width: 360px;
  white-space: normal;
  text-align: left;
}

.delivery__reason {
  display: block;
  margin-top: 4px;
  white-space: pre-line;
  overflow-wrap: anywhere;
}
</style>
