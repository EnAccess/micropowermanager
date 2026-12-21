<template>
  <public-layout max-width="720px">
    <div class="content">
      <p class="cloud-description">
        {{ $tc("phrases.welcomeDescription") }}
      </p>
      <div class="md-layout md-gutter">
        <div class="md-layout-item">
          <md-button class="md-accent md-raised" to="/register">
            <md-icon>person_add</md-icon>
            {{ $tc("words.register") }}
          </md-button>
        </div>
        <div class="md-layout-item">
          <md-button class="md-primary md-raised" to="/login">
            <md-icon>login</md-icon>
            {{ $tc("phrases.signIn") }}
          </md-button>
        </div>
      </div>

      <p class="cloud-description">
        {{ $tc("phrases.welcomeFieldAppDescription") }}
      </p>
      <div class="router-box">
        {{ $tc("phrases.downloadFieldApp") }}
        <div class="app-links">
          <a
            href="https://play.google.com/store/apps/details?id=io.micropowermanager.fieldapp"
            target="_blank"
            rel="noopener noreferrer"
          >
            <img
              class="store-badge"
              alt="Get it on Google Play"
              :src="googlePlayBadge"
            />
          </a>
          <a
            href="https://apps.apple.com/app/mpm-field-app/id6809758728"
            target="_blank"
            rel="noopener noreferrer"
          >
            <img
              class="store-badge"
              alt="Download on the App Store"
              :src="appStoreBadge"
            />
          </a>
        </div>
      </div>
    </div>
  </public-layout>
</template>

<script>
import appStoreBadge from "@/assets/icons/app-store.svg"
import googlePlayBadge from "@/assets/icons/google-store.svg"
import { config } from "@/config.js"
import PublicLayout from "@/layouts/PublicLayout.vue"

export default {
  name: "WelcomePage",
  components: { PublicLayout },
  data() {
    return {
      appStoreBadge: appStoreBadge,
      googlePlayBadge: googlePlayBadge,
    }
  },
  created() {
    // In the Demo environment the company registration page is hidden
    if (config.mpmEnv === "demo") {
      this.$router.push("/login")
    }
  },
}
</script>

<style lang="scss" scoped>
.content {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.cloud-description {
  text-align: center;
  padding: 15px;
  font-size: 16px;
  font-weight: 500;
}

.router-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  margin-top: 1rem;
}

.app-links {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 12px;
}

.store-badge {
  display: block;
  height: 32px;
  width: auto;
}
</style>
