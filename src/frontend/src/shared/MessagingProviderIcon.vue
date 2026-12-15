<template>
  <span class="provider" v-if="provider">
    <img
      v-if="logos[provider.slug]"
      class="provider__logo"
      :src="logos[provider.slug]"
      :alt="provider.display_name"
    />
    <md-icon
      v-else
      class="provider__icon provider__icon--font"
      :data-glyph="provider.channel === 'sms' ? 'sms' : 'chat'"
    />
    <md-tooltip v-if="tooltip" md-direction="top">{{ tooltip }}</md-tooltip>
  </span>
</template>

<script>
import africasTalkingLogo from "@/assets/icons/africas-talking.png"
import airtelLogo from "@/assets/icons/airtel.svg"
import egoSmsLogo from "@/assets/icons/ego-sms.png"
import textbeeLogo from "@/assets/icons/textbee.png"
import viberLogo from "@/assets/icons/viber.svg"

const INCOMING = 0
const OUTGOING = 1

export default {
  name: "MessagingProviderIcon",
  props: {
    provider: {
      type: Object,
      default: null,
    },
    direction: {
      type: Number,
      default: null,
    },
  },
  data() {
    return {
      logos: {
        africas_talking: africasTalkingLogo,
        airtel_sms_gateway: airtelLogo,
        ego_sms_gateway: egoSmsLogo,
        textbee_sms_gateway: textbeeLogo,
        viber_messaging: viberLogo,
      },
    }
  },
  computed: {
    tooltip() {
      const values = { name: this.provider.display_name }
      if (this.direction === OUTGOING) {
        return this.$t("phrases.sentVia", values)
      }
      if (this.direction === INCOMING) {
        return this.$t("phrases.receivedVia", values)
      }
      return null
    },
  },
}
</script>

<style scoped lang="scss">
.provider {
  display: inline-flex;
  align-items: center;
  width: auto;
  margin-left: 0.3em;
  font-size: 1em;
  vertical-align: middle;
  color: rgba(0, 0, 0, 0.38);
}

.provider--flush {
  margin-left: 0;
}

.provider__logo {
  height: 1.2em;
  width: auto;
}

.provider .provider__icon.md-icon {
  font-size: 1em;
  width: 1em;
  min-width: 1em;
  height: 1em;
  // Vue Material centres icons with auto margins, which swallows the flex gap.
  margin: 0;
  color: inherit;
}

// md-select copies an option's textContent into its input. A ligature drawn by
// a pseudo-element stays out of textContent, so the input shows only the name.
.provider__icon--font::before {
  content: attr(data-glyph);
}
</style>
