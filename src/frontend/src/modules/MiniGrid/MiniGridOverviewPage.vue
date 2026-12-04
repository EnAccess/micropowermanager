<template>
  <div>
    <Loader v-if="loading" />
    <redirection-modal
      redirection-url="/locations/add-mini-grid"
      :imperative-item="$tc('words.site')"
      :dialog-active="noMiniGrids"
    />
  </div>
</template>

<script>
import { notify } from "@/mixins/notify.js"
import { MiniGridService } from "@/services/MiniGridService.js"
import Loader from "@/shared/Loader.vue"
import RedirectionModal from "@/shared/RedirectionModal.vue"

export default {
  name: "MiniGridsPage",
  components: { Loader, RedirectionModal },
  mixins: [notify],
  created() {
    const miniGridId = this.$route.params.id
    if (miniGridId === undefined) {
      this.redirectToFirstMiniGrid()
    }
  },
  data() {
    return {
      miniGridService: new MiniGridService(),
      loading: true,
      noMiniGrids: false,
    }
  },
  methods: {
    async redirectToFirstMiniGrid() {
      try {
        const miniGrids = await this.miniGridService.getMiniGrids()
        if (miniGrids.length > 0) {
          await this.$router.replace("/dashboards/mini-grid/" + miniGrids[0].id)
          return
        }
        this.noMiniGrids = true
      } catch (e) {
        this.alertNotify("error", e.message)
      }
      this.loading = false
    },
  },
}
</script>

<style scoped lang="scss"></style>
