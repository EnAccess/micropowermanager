<template>
  <div class="mpm-map"></div>
</template>

<script>
import { mapComponent } from "@/mixins/mapComponent.js"
import { notify } from "@/mixins/notify.js"
import { ICONS, MARKER_TYPE, markerTooltip } from "@/services/MappingService.js"

const BOUNDARY_COLOR = "#28aae1"

export default {
  name: "ClusterMap",
  mixins: [mapComponent, notify],
  props: {
    remove: {
      type: Boolean,
      default: false,
    },
  },
  mounted() {
    if (!this.edit) return
    this.engine.enableDraw({ trash: this.remove })
    this.engine.onDraw("create", ({ features: [outline] }) =>
      this.$emit("outlineDrawn", outline.geometry),
    )
    this.engine.onDraw("update", ({ features: [outline] }) =>
      this.$emit("outlineEdited", outline.geometry),
    )
    this.engine.onDraw("delete", () => this.$emit("outlineDeleted"))
    this.engine.onDraw("render", () =>
      this.$emit("drawChanged", {
        mode: this.engine.draw.getMode(),
        cornerCount: this.engine.drawnCornerCount(),
      }),
    )
  },
  methods: {
    drawCluster() {
      if (this.edit) {
        const { geometry } = this.mappingService.geoData[0]
        this.showBoundary(geometry)
        this.openOutline(geometry, { isBoundary: true })
      } else {
        this.drawClusterFeatures()
      }
    },
    showBoundary(geometry) {
      this.engine.renderPolygons(
        geometry ? [{ type: "Feature", properties: {}, geometry }] : [],
        {
          color: () => BOUNDARY_COLOR,
          label: () => "",
          onClick: () => this.$emit("boundaryClicked"),
        },
      )
    },
    showArea(bbox) {
      this.engine.showArea(bbox)
    },
    openOutline(geometry, options) {
      this.engine.openOutline(geometry, options)
    },
    closeOutline() {
      this.engine.closeOutline()
    },
    getOutline() {
      return this.engine.getOutline()
    },
    startDrawing() {
      this.engine.startDrawing()
    },
    finishDrawing() {
      this.engine.finishDrawing()
    },
    setMiniGridMarkers() {
      this.mappingService.markingInfos
        .filter(
          (markingInfo) => markingInfo.markerType === MARKER_TYPE.MINI_GRID,
        )
        .forEach((markingInfo) => {
          this.engine.addMarker({
            lat: markingInfo.lat,
            lon: markingInfo.lon,
            iconUrl: ICONS[markingInfo.markerType],
            tooltipHtml: markerTooltip(markingInfo),
            onClick: () =>
              this.routeToDetail("/dashboards/mini-grid", markingInfo.id),
          })
        })
    },
  },
}
</script>

<style scoped lang="scss">
.mpm-map {
  height: 100%;
  min-height: 500px;
  width: 100%;
}
</style>
