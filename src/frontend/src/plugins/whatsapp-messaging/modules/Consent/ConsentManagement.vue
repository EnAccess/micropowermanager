<template>
  <div>
    <div class="md-layout md-gutter consent-summary">
      <div
        v-for="tile in summaryTiles"
        :key="tile.label"
        class="md-layout-item md-size-25 md-small-size-50 md-xsmall-size-100"
      >
        <box
          :box-color="tile.color"
          :box-icon="tile.icon"
          :header-text="tile.label"
          :sub-text="tile.value"
        />
      </div>
    </div>

    <widget
      :title="$t('phrases.whatsappConsentManagement')"
      color="primary"
      :show-refresh-button="true"
      @refreshButtonClicked="refresh"
    >
      <p class="md-caption hint">
        {{ $t("phrases.whatsappConsentManagementHint") }}
      </p>

      <div class="filter-bar md-layout md-gutter">
        <div class="md-layout-item md-size-60 md-small-size-100">
          <md-field md-clearable>
            <md-icon>search</md-icon>
            <label>{{ $t("phrases.whatsappSearchCustomers") }}</label>
            <md-input
              v-model="searchTerm"
              @input="onSearchInput"
              @keydown.enter="applyFilters"
            />
          </md-field>
        </div>

        <div class="md-layout-item md-size-40 md-small-size-100">
          <md-field>
            <label>{{ $t("phrases.whatsappFilterByStatus") }}</label>
            <md-select v-model="statusFilter" @md-selected="applyFilters">
              <md-option value="all">
                {{ $t("phrases.whatsappStatusAll") }}
              </md-option>
              <md-option value="opted_in">
                {{ $t("phrases.whatsappOptedIn") }}
              </md-option>
              <md-option value="opted_out">
                {{ $t("phrases.whatsappOptedOut") }}
              </md-option>
              <md-option value="pending">
                {{ $t("phrases.whatsappNotOptedIn") }}
              </md-option>
            </md-select>
          </md-field>
        </div>
      </div>

      <div v-if="selectedPersonIds.length > 0" class="selected-banner">
        <div class="selected-banner__info">
          <md-icon class="selected-banner__icon">check_circle</md-icon>
          <span>
            {{
              $t("phrases.whatsappSelectedCount", {
                count: selectedPersonIds.length,
              })
            }}
          </span>
        </div>
        <div class="selected-banner__actions">
          <md-button
            class="md-raised md-primary"
            :disabled="saving"
            @click="openBatchDialog('opt_in')"
          >
            <md-icon>how_to_reg</md-icon>
            {{ $t("phrases.whatsappOptIn") }}
          </md-button>
          <md-button
            class="md-raised md-accent"
            :disabled="saving"
            @click="openBatchDialog('opt_out')"
          >
            <md-icon>unsubscribe</md-icon>
            {{ $t("phrases.whatsappOptOut") }}
          </md-button>
          <md-button class="md-simple" @click="clearSelection">
            {{ $t("phrases.whatsappDeselectAll") }}
          </md-button>
        </div>
      </div>

      <md-progress-bar md-mode="indeterminate" v-if="loading" />

      <md-table>
        <md-table-row>
          <md-table-head class="checkbox-col">
            <input
              type="checkbox"
              :checked="isAllPageSelected"
              :disabled="selectableContacts.length === 0"
              @change="toggleSelectAllPage"
            />
          </md-table-head>
          <md-table-head>{{ $tc("words.name") }}</md-table-head>
          <md-table-head>{{ $tc("words.phone") }}</md-table-head>
          <md-table-head>{{ $tc("words.status") }}</md-table-head>
          <md-table-head>
            {{ $t("phrases.whatsappLatestConsentEvent") }}
          </md-table-head>
          <md-table-head class="actions-col">
            {{ $tc("words.actions") }}
          </md-table-head>
        </md-table-row>

        <md-table-row v-for="customer in contacts" :key="customer.person_id">
          <md-table-cell class="checkbox-col">
            <input
              type="checkbox"
              :checked="isSelected(customer.person_id)"
              :disabled="!customer.phone"
              @change="toggleSelection(customer.person_id)"
            />
          </md-table-cell>
          <md-table-cell>
            <router-link :to="`/people/${customer.person_id}`">
              {{ customer.name }}
            </router-link>
          </md-table-cell>
          <md-table-cell>
            <code v-if="customer.phone">{{ customer.phone }}</code>
            <span v-else class="muted">
              {{ $t("phrases.whatsappNoPhone") }}
            </span>
          </md-table-cell>
          <md-table-cell>
            <span
              class="status-pill"
              :class="`status-pill--${statusClass(customer.opt_in_status)}`"
            >
              {{ statusLabel(customer.opt_in_status) }}
            </span>
          </md-table-cell>
          <md-table-cell>
            <div v-if="customer.latest_consent_log" class="consent-log">
              <div class="consent-log__meta">
                {{ sourceLabel(customer.latest_consent_log.source) }}
                <span v-if="customer.latest_consent_log.user_name">
                  · {{ customer.latest_consent_log.user_name }}
                </span>
                · {{ timeForTimeZone(customer.latest_consent_log.created_at) }}
              </div>
              <div
                v-if="customer.latest_consent_log.raw_message"
                class="consent-log__note"
              >
                {{ customer.latest_consent_log.raw_message }}
              </div>
            </div>
            <span v-else class="muted">—</span>
          </md-table-cell>
          <md-table-cell class="actions-col">
            <md-button
              class="md-icon-button md-dense"
              :title="$t('phrases.whatsappViewConsentHistory')"
              @click="openHistoryDialog(customer)"
            >
              <md-icon>history</md-icon>
            </md-button>
            <md-button
              v-if="customer.opt_in_status !== 'opted_in'"
              class="md-dense md-raised md-primary"
              :disabled="!customer.phone || saving"
              @click="openSingleDialog(customer, 'opt_in')"
            >
              {{ $t("phrases.whatsappOptIn") }}
            </md-button>
            <md-button
              v-else
              class="md-dense md-raised md-accent"
              :disabled="saving"
              @click="openSingleDialog(customer, 'opt_out')"
            >
              {{ $t("phrases.whatsappOptOut") }}
            </md-button>
          </md-table-cell>
        </md-table-row>

        <md-table-row v-if="!loading && contacts.length === 0">
          <md-table-cell colspan="6" class="empty-cell">
            {{ $tc("phrases.noData", 2) }}
          </md-table-cell>
        </md-table-row>
      </md-table>

      <div class="pagination-footer">
        <div class="pagination-info">
          {{
            $t("phrases.whatsappPaginationSummary", {
              page: pagination.current_page,
              lastPage: pagination.last_page,
              total: pagination.total,
            })
          }}
        </div>
        <div class="pagination-controls">
          <md-button
            class="md-dense md-raised"
            :disabled="pagination.current_page <= 1 || loading"
            @click="changePage(pagination.current_page - 1)"
          >
            {{ $tc("words.previous") }}
          </md-button>
          <md-button
            class="md-dense md-raised"
            :disabled="
              pagination.current_page >= pagination.last_page || loading
            "
            @click="changePage(pagination.current_page + 1)"
          >
            {{ $tc("words.next") }}
          </md-button>
        </div>
      </div>
    </widget>

    <md-dialog :md-active.sync="dialog.active">
      <md-dialog-title>{{ dialogTitle }}</md-dialog-title>
      <md-dialog-content>
        <p v-if="dialog.action === 'opt_out'">
          {{ $t("phrases.whatsappOptOutExplanation") }}
        </p>
        <md-field>
          <label>
            {{
              dialog.action === "opt_out"
                ? $t("phrases.whatsappOptionalNote")
                : $t("phrases.whatsappConsentNote")
            }}
          </label>
          <md-textarea v-model="dialog.note" maxlength="500" md-counter="500" />
        </md-field>
      </md-dialog-content>
      <md-dialog-actions>
        <md-button @click="dialog.active = false">
          {{ $tc("words.cancel") }}
        </md-button>
        <md-button
          class="md-raised"
          :class="dialog.action === 'opt_out' ? 'md-accent' : 'md-primary'"
          :disabled="
            saving || (dialog.action === 'opt_in' && !dialog.note.trim())
          "
          @click="confirmDialog"
        >
          {{
            dialog.action === "opt_out"
              ? $t("phrases.whatsappOptOut")
              : $t("phrases.whatsappOptIn")
          }}
        </md-button>
      </md-dialog-actions>
    </md-dialog>

    <md-dialog :md-active.sync="historyDialog.active" class="history-dialog">
      <md-dialog-title>
        {{
          $t("phrases.whatsappConsentHistoryFor", {
            name: historyDialog.customerName,
          })
        }}
      </md-dialog-title>
      <md-dialog-content>
        <md-progress-bar v-if="historyDialog.loading" md-mode="indeterminate" />
        <p
          v-else-if="historyDialog.logs.length === 0"
          class="muted empty-history"
        >
          {{ $t("phrases.whatsappNoConsentHistory") }}
        </p>
        <md-table v-else>
          <md-table-row>
            <md-table-head>{{ $tc("words.date") }}</md-table-head>
            <md-table-head>{{ $tc("words.actions") }}</md-table-head>
            <md-table-head>{{ $tc("words.source") }}</md-table-head>
            <md-table-head>{{ $tc("words.user") }}</md-table-head>
            <md-table-head>
              {{ $t("phrases.whatsappNoteOrMessage") }}
            </md-table-head>
          </md-table-row>
          <md-table-row v-for="log in historyDialog.logs" :key="log.id">
            <md-table-cell>
              {{ timeForTimeZone(log.created_at) }}
            </md-table-cell>
            <md-table-cell>
              <span
                class="status-pill"
                :class="
                  log.action === 'opt_in'
                    ? 'status-pill--opted-in'
                    : 'status-pill--opted-out'
                "
              >
                {{
                  log.action === "opt_in"
                    ? $t("phrases.whatsappOptedIn")
                    : $t("phrases.whatsappOptedOut")
                }}
              </span>
            </md-table-cell>
            <md-table-cell>{{ sourceLabel(log.source) }}</md-table-cell>
            <md-table-cell>{{ log.user?.name || "—" }}</md-table-cell>
            <md-table-cell>{{ log.raw_message || "—" }}</md-table-cell>
          </md-table-row>
        </md-table>
      </md-dialog-content>
      <md-dialog-actions>
        <md-button @click="historyDialog.active = false">
          {{ $tc("words.close") }}
        </md-button>
      </md-dialog-actions>
    </md-dialog>
  </div>
</template>

<script>
import { WhatsappContactService } from "../../services/WhatsappContactService.js"

import { notify } from "@/mixins/notify.js"
import { timing } from "@/mixins/timing.js"
import Box from "@/shared/Box.vue"
import Widget from "@/shared/Widget.vue"

export default {
  name: "ConsentManagement",
  components: { Box, Widget },
  mixins: [notify, timing],
  data() {
    return {
      contactService: new WhatsappContactService(),
      loading: false,
      saving: false,
      contacts: [],
      stats: {
        total_customers: 0,
        opted_in: 0,
        opted_out: 0,
        pending: 0,
      },
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 15,
        total: 0,
      },
      searchTerm: "",
      statusFilter: "all",
      searchTimer: null,
      selectedPersonIds: [],
      dialog: {
        active: false,
        mode: "single",
        action: "opt_in",
        customer: null,
        note: "",
      },
      historyDialog: {
        active: false,
        loading: false,
        customerName: "",
        logs: [],
      },
    }
  },
  computed: {
    summaryTiles() {
      return [
        {
          label: this.$t("phrases.whatsappTotalCustomers"),
          value: String(this.stats.total_customers),
          color: "blue",
          icon: "people",
        },
        {
          label: this.$t("phrases.whatsappOptedIn"),
          value: String(this.stats.opted_in),
          color: "green",
          icon: "check_circle",
        },
        {
          label: this.$t("phrases.whatsappOptedOut"),
          value: String(this.stats.opted_out),
          color: "red",
          icon: "block",
        },
        {
          label: this.$t("phrases.whatsappNotOptedIn"),
          value: String(this.stats.pending),
          color: "orange",
          icon: "schedule",
        },
      ]
    },
    selectableContacts() {
      return this.contacts.filter((customer) => Boolean(customer.phone))
    },
    isAllPageSelected() {
      return (
        this.selectableContacts.length > 0 &&
        this.selectableContacts.every((customer) =>
          this.selectedPersonIds.includes(customer.person_id),
        )
      )
    },
    dialogTitle() {
      if (this.dialog.mode === "bulk") {
        return this.dialog.action === "opt_in"
          ? this.$t("phrases.whatsappBulkOptInTitle", {
              count: this.selectedPersonIds.length,
            })
          : this.$t("phrases.whatsappBulkOptOutTitle", {
              count: this.selectedPersonIds.length,
            })
      }
      const name = this.dialog.customer?.name ?? ""
      return this.dialog.action === "opt_out"
        ? this.$t("phrases.whatsappOptOutQuestion", { name })
        : this.$t("phrases.whatsappOptInCustomer")
    },
  },
  async mounted() {
    await this.refresh()
  },
  beforeDestroy() {
    if (this.searchTimer) {
      clearTimeout(this.searchTimer)
    }
  },
  methods: {
    async refresh() {
      await Promise.all([
        this.loadStats(),
        this.loadContacts(this.pagination.current_page),
      ])
    },
    async loadStats() {
      try {
        this.stats = await this.contactService.getStats()
      } catch (error) {
        this.alertNotify(
          "error",
          error.response?.data?.message || error.message,
        )
      }
    },
    async loadContacts(page = 1) {
      this.loading = true
      try {
        const response = await this.contactService.listContacts({
          page,
          per_page: this.pagination.per_page,
          search: this.searchTerm.trim() || undefined,
          status: this.statusFilter,
        })
        this.contacts = response.data ?? []
        this.pagination = response.meta ?? this.pagination
      } catch (error) {
        this.alertNotify(
          "error",
          error.response?.data?.message || error.message,
        )
      } finally {
        this.loading = false
      }
    },
    onSearchInput() {
      if (this.searchTimer) {
        clearTimeout(this.searchTimer)
      }
      this.searchTimer = setTimeout(() => {
        this.applyFilters()
      }, 300)
    },
    applyFilters() {
      this.loadContacts(1)
    },
    changePage(page) {
      if (page < 1 || page > this.pagination.last_page) return
      this.loadContacts(page)
    },
    isSelected(personId) {
      return this.selectedPersonIds.includes(personId)
    },
    toggleSelection(personId) {
      if (this.isSelected(personId)) {
        this.selectedPersonIds = this.selectedPersonIds.filter(
          (id) => id !== personId,
        )
      } else {
        this.selectedPersonIds = [...this.selectedPersonIds, personId]
      }
    },
    toggleSelectAllPage(event) {
      const pageIds = this.selectableContacts.map(
        (customer) => customer.person_id,
      )
      if (event.target.checked) {
        this.selectedPersonIds = Array.from(
          new Set([...this.selectedPersonIds, ...pageIds]),
        )
      } else {
        this.selectedPersonIds = this.selectedPersonIds.filter(
          (id) => !pageIds.includes(id),
        )
      }
    },
    clearSelection() {
      this.selectedPersonIds = []
    },
    openSingleDialog(customer, action) {
      this.dialog = {
        active: true,
        mode: "single",
        action,
        customer,
        note: "",
      }
    },
    openBatchDialog(action) {
      this.dialog = {
        active: true,
        mode: "bulk",
        action,
        customer: null,
        note: "",
      }
    },
    async confirmDialog() {
      const note = this.dialog.note.trim()
      this.saving = true
      try {
        if (this.dialog.mode === "bulk") {
          const result = await this.contactService.bulkConsent(
            this.dialog.action,
            this.selectedPersonIds,
            note,
          )
          this.alertNotify(
            "success",
            this.$t("phrases.whatsappBulkConsentSuccess", {
              updated: result.updated_count,
            }),
          )
          if (result.skipped_without_phone?.length > 0) {
            this.alertNotify(
              "warn",
              this.$t("phrases.whatsappBulkSkippedNoPhone", {
                count: result.skipped_without_phone.length,
              }),
            )
          }
          this.clearSelection()
        } else if (this.dialog.customer) {
          const personId = this.dialog.customer.person_id
          if (this.dialog.action === "opt_in") {
            await this.contactService.optIn(personId, note)
            this.alertNotify(
              "success",
              this.$t("phrases.whatsappCustomerOptedIn"),
            )
          } else {
            await this.contactService.optOut(personId, note)
            this.alertNotify(
              "success",
              this.$t("phrases.whatsappCustomerOptedOut"),
            )
          }
        }
        this.dialog.active = false
        await this.refresh()
      } catch (error) {
        this.alertNotify(
          "error",
          error.response?.data?.message || error.message,
        )
      } finally {
        this.saving = false
      }
    },
    statusClass(status) {
      if (status === "opted_in") return "opted-in"
      if (status === "opted_out") return "opted-out"
      return "pending"
    },
    statusLabel(status) {
      if (status === "opted_in") return this.$t("phrases.whatsappOptedIn")
      if (status === "opted_out") return this.$t("phrases.whatsappOptedOut")
      return this.$t("phrases.whatsappNotOptedIn")
    },
    sourceLabel(source) {
      return source === "keyword"
        ? this.$t("phrases.whatsappKeywordSource")
        : this.$t("phrases.whatsappOperatorSource")
    },
    async openHistoryDialog(customer) {
      this.historyDialog = {
        active: true,
        loading: true,
        customerName: customer.name,
        logs: [],
      }
      try {
        const contact = await this.contactService.getContact(customer.person_id)
        this.historyDialog.logs = contact?.consent_logs ?? []
      } catch (error) {
        this.alertNotify(
          "error",
          error.response?.data?.message || error.message,
        )
      } finally {
        this.historyDialog.loading = false
      }
    },
  },
}
</script>

<style lang="scss" scoped>
.consent-summary {
  margin-bottom: 1rem;
}

.hint {
  margin: 0.5rem 1rem 1rem;
}

.filter-bar {
  padding: 0 1rem;
}

.selected-banner {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin: 0.5rem 1rem 1rem;
  padding: 0.75rem 1rem;
  border-radius: 4px;
  background-color: #f1f8e9;
  border: 1px solid #c5e1a5;

  &__info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 500;
  }

  &__icon.md-icon {
    color: #2e7d32;
  }

  &__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }
}

.checkbox-col {
  width: 48px;
  text-align: center;
}

.actions-col {
  text-align: right;
  white-space: nowrap;
}

.status-pill {
  font-weight: 500;

  &--opted-in {
    color: #2e7d32;
  }

  &--opted-out {
    color: #c62828;
  }

  &--pending {
    color: #b26a00;
  }
}

.consent-log {
  &__meta {
    font-size: 0.8rem;
    color: rgba(0, 0, 0, 0.6);
  }

  &__note {
    font-size: 0.875rem;
  }
}

.muted {
  color: rgba(0, 0, 0, 0.45);
}

.empty-cell {
  text-align: center;
  padding: 2rem;
}

.pagination-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 1rem;
}

.pagination-controls {
  display: flex;
  gap: 0.5rem;
}

.history-dialog {
  max-width: 52rem;
  width: 90vw;
}

.empty-history {
  padding: 1.5rem 0;
  text-align: center;
}
</style>
