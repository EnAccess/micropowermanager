<template>
  <div class="mpm-map"></div>
</template>

<script>
import { mapComponent } from "@/mixins/mapComponent.js"
import { notify } from "@/mixins/notify.js"
import { ICONS, MARKER_TYPE, markerTooltip } from "@/services/MappingService.js"

// Removing a corner of a triangle empties it, which the draw tool reports as an
// update right before it deletes the boundary.
const hasOnlyFilledPolygons = ({ type, coordinates }) =>
  (type === "MultiPolygon" ? coordinates : [coordinates]).every(
    (polygon) => polygon.length > 0,
  )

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
    this.engine.onDraw("create", ({ features: [boundary] }) => {
      this.engine.removeOtherBoundaries(boundary.id)
      this.$emit("boundaryDrawn", boundary.geometry)
      this.$emit("drawingChanged", false)
    })
    this.engine.onDraw("update", ({ features: [boundary] }) => {
      if (hasOnlyFilledPolygons(boundary.geometry)) {
        this.$emit("boundaryEdited", boundary.geometry)
      }
    })
    this.engine.onDraw("delete", () => this.$emit("boundaryDeleted"))
    this.engine.onDraw("modechange", ({ mode }) =>
      this.$emit("drawingChanged", mode === "draw_polygon"),
    )
    this.engine.onDraw("render", () =>
      this.$emit("cornersChanged", this.engine.drawnCornerCount()),
    )
  },
  methods: {
    drawCluster() {
      if (this.edit) {
        this.setBoundary(this.mappingService.geoData[0].geometry)
      } else {
        this.drawClusterFeatures()
      }
    },
    showPlace(place) {
      this.engine.showPlace(place)
    },
    setBoundary(geometry) {
      this.engine.setBoundary(geometry)
    },
    getBoundary() {
      return this.engine.getBoundary()
    },
    startDrawing() {
      this.engine.startDrawing()
      this.$emit("drawingChanged", true)
    },
    finishDrawing() {
      this.engine.finishDrawing()
    },
    cancelDrawing() {
      this.engine.cancelDrawing()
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
