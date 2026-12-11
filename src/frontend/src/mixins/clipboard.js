import { notify } from "@/mixins/notify.js"

export const clipboard = {
  mixins: [notify],
  methods: {
    async copyToClipboard(text) {
      try {
        await navigator.clipboard.writeText(text)
      } catch (error) {
        // navigator.clipboard is only available on HTTPS and localhost.
        const textArea = document.createElement("textarea")
        textArea.value = text
        document.body.appendChild(textArea)
        textArea.select()
        document.execCommand("copy")
        document.body.removeChild(textArea)
      }
      this.alertNotify("success", "URL copied to clipboard")
    },
  },
}
