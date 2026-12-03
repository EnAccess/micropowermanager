import { notify } from "@/mixins/notify.js"

// Shows vee-validate's errors and the backend's 422 errors in the same place
// under each field. Components whose form has a vee-validate scope set
// `formScope` to it, and pass errors thrown as `toRequestError` to
// `showRequestError`.
export const fieldErrors = {
  mixins: [notify],
  data() {
    return {
      serverErrors: {},
    }
  },
  methods: {
    // The backend reports errors under the request field name, which may
    // differ from the input's vee-validate name (e.g. `city_id` vs `city`).
    fieldError(field, requestField = field) {
      const serverError = this.serverErrors[requestField]
      const validatorKey = this.formScope ? `${this.formScope}.${field}` : field
      return (
        this.errors.first(validatorKey) || (serverError ? serverError[0] : null)
      )
    },
    clearServerError(field) {
      this.$delete(this.serverErrors, field)
    },
    // Errors for fields the form does not show would otherwise go unseen.
    showRequestError(error, shownFields) {
      this.serverErrors = error.errors
      const shownInForm = shownFields.some((field) => error.errors[field])
      if (!shownInForm) this.alertNotify("error", error.message)
    },
  },
}
